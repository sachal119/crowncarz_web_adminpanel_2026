<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use App\Services\Shift4PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class Shift4PaymentController extends Controller
{
    protected Shift4PaymentService $shift4;
    protected FirebaseService $firebase;

    public function __construct(Shift4PaymentService $shift4, FirebaseService $firebase)
    {
        $this->shift4 = $shift4;
        $this->firebase = $firebase;
    }

    /**
     * Public Customer Checkout Page for a Shift4 Payment Link
     * GET /pay/shift4/{token}
     */
    public function showCheckout(string $token)
    {
        $paymentLink = $this->shift4->getPaymentLink($token);

        if (!$paymentLink) {
            return response()->view('payments.shift4-checkout', [
                'notFound'     => true,
                'paymentLink'  => null,
                'booking'      => null,
                'publicKey'    => '',
                'shift4JsUrl'  => $this->shift4->getJsUrl(),
                'alreadyPaid'  => false,
            ], 404);
        }

        $booking = null;
        if (!empty($paymentLink['booking_id'])) {
            $booking = $this->firebase->getData('bookings/' . $paymentLink['booking_id']);
        }

        $alreadyPaid = (($paymentLink['status'] ?? '') === 'paid')
            || (is_array($booking) && ($booking['payment_status'] ?? '') === 'paid');

        return view('payments.shift4-checkout', [
            'notFound'     => false,
            'paymentLink'  => $paymentLink,
            'booking'      => is_array($booking) ? $booking : null,
            'publicKey'    => $this->shift4->getPublicKey(),
            'shift4JsUrl'  => $this->shift4->getJsUrl(),
            'alreadyPaid'  => $alreadyPaid,
        ]);
    }

    /**
     * Process tokenized card charge via Shift4 API
     * POST /pay/shift4/{token}/charge
     */
    public function processCharge(Request $request, string $token)
    {
        $paymentLink = $this->shift4->getPaymentLink($token);
        if (!$paymentLink) {
            return response()->json([
                'success' => false,
                'message' => 'This payment link is invalid or has expired.',
            ], 404);
        }

        if (($paymentLink['status'] ?? '') === 'paid') {
            return response()->json([
                'success'   => true,
                'already_paid' => true,
                'charge_id' => $paymentLink['charge_id'] ?? null,
                'message'   => 'This booking has already been paid.',
            ]);
        }

        $validated = $request->validate([
            'card_token'      => 'required|string|max:255',
            'cardholder_name' => 'nullable|string|max:120',
            'email'           => 'nullable|email|max:150',
        ]);

        $bookingId = (string) ($paymentLink['booking_id'] ?? '');
        $refNo = (string) ($paymentLink['ref_no'] ?? $bookingId);
        $amountMinor = (int) ($paymentLink['amount_minor'] ?? round(((float) ($paymentLink['amount'] ?? 0)) * 100));
        $currency = strtoupper((string) ($paymentLink['currency'] ?? $this->shift4->getCurrency()));

        if ($amountMinor < 50) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid payment amount.',
            ], 422);
        }

        $chargePayload = [
            'amount'      => $amountMinor,
            'currency'    => $currency,
            'card'        => $validated['card_token'],
            'captured'    => true,
            'description' => 'Crown Carz Booking Payment (REF: ' . $refNo . ')',
            'metadata'    => [
                'booking_id'      => $bookingId,
                'ref_no'          => $refNo,
                'payment_token'   => $token,
                'passenger_name'  => (string) ($validated['cardholder_name'] ?: ($paymentLink['passenger_name'] ?? 'Customer')),
                'passenger_email' => (string) ($validated['email'] ?: ($paymentLink['email'] ?? '')),
            ],
        ];

        try {
            $charge = $this->shift4->createCharge($chargePayload);
            $chargeStatus = strtolower((string) ($charge['status'] ?? ''));
            $chargeId = (string) ($charge['id'] ?? '');

            if ($chargeStatus === 'successful' || ($charge['captured'] ?? false) === true) {
                $this->shift4->markPaymentPaid($bookingId, $token, $charge, 'checkout');

                return response()->json([
                    'success'    => true,
                    'status'     => 'paid',
                    'charge_id'  => $chargeId,
                    'card_last4' => $charge['card']['last4'] ?? null,
                    'card_brand' => $charge['card']['brand'] ?? null,
                    'amount'     => round($amountMinor / 100, 2),
                    'currency'   => $currency,
                    'message'    => 'Payment completed successfully! Thank you for travelling with Crown Carz.',
                ]);
            }

            if ($chargeStatus === 'pending') {
                // Save pending charge ID so webhook (CHARGE_SUCCEEDED / CHARGE_FAILED) can finalize it
                $this->firebase->updateData("shift4_payment_links/{$token}", [
                    'status'    => 'processing',
                    'charge_id' => $chargeId ?: null,
                ]);
                if ($bookingId !== '') {
                    $this->firebase->updateData("bookings/{$bookingId}", [
                        'payment_status'   => 'processing',
                        'shift4_charge_id' => $chargeId ?: null,
                    ]);
                }

                return response()->json([
                    'success'   => true,
                    'status'    => 'processing',
                    'charge_id' => $chargeId,
                    'message'   => 'Your payment is being processed. Confirmation will update shortly.',
                ]);
            }

            $failureMsg = (string) ($charge['failureMessage'] ?? $charge['failureCode'] ?? 'Card was declined. Please try another card.');
            $this->shift4->markPaymentFailed($bookingId, $token, $charge, $failureMsg);

            return response()->json([
                'success' => false,
                'message' => $failureMsg,
            ], 402);
        } catch (\Throwable $e) {
            Log::error('Shift4 processCharge exception', [
                'token'      => $token,
                'booking_id' => $bookingId,
                'error'      => $e->getMessage(),
            ]);

            $this->shift4->markPaymentFailed($bookingId, $token, [], $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Unable to process your card payment. Please try again.',
            ], 402);
        }
    }

    /**
     * Shift4 Webhook Receiver
     * POST /webhooks/shift4
     *
     * Verifies incoming events directly against Shift4 API (GET /events/{id})
     * and updates booking + payment status in Firebase idempotently.
     */
    public function handleWebhook(Request $request)
    {
        // Optional shared-secret check if configured in .env (SHIFT4_WEBHOOK_SECRET)
        $configuredSecret = $this->shift4->getWebhookSecret();
        if ($configuredSecret !== '') {
            $providedSecret = (string) ($request->header('X-Shift4-Webhook-Secret') ?: $request->query('secret', ''));
            if (!hash_equals($configuredSecret, $providedSecret)) {
                Log::warning('Shift4 webhook rejected: invalid secret token.', [
                    'ip' => $request->ip(),
                ]);
                return response()->json(['received' => false, 'error' => 'Unauthorized webhook secret'], 401);
            }
        }

        $payload = $request->all();
        if (empty($payload)) {
            $decoded = json_decode($request->getContent(), true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        Log::info('Shift4 webhook received', [
            'event_id' => $payload['id'] ?? null,
            'type'     => $payload['type'] ?? ($payload['event']['type'] ?? null),
        ]);

        $eventId = (string) ($payload['id'] ?? '');
        $eventType = strtoupper((string) ($payload['type'] ?? ($payload['event']['type'] ?? '')));

        if ($eventType === '') {
            return response()->json(['received' => true, 'ignored' => 'missing_event_type'], 200);
        }

        // Idempotency check: skip already processed event IDs
        $safeEventKey = $eventId !== '' ? preg_replace('/[^A-Za-z0-9_-]/', '_', $eventId) : '';
        if ($safeEventKey !== '') {
            $alreadyProcessed = $this->firebase->getData("shift4_webhook_events/{$safeEventKey}");
            if (!empty($alreadyProcessed)) {
                return response()->json(['received' => true, 'duplicate' => true], 200);
            }
        }

        // Official Shift4 verification: fetch the event directly from Shift4 API using SHIFT4_SECRET_KEY
        $verifiedEvent = $payload;
        if ($eventId !== '' && str_starts_with($eventId, 'ev_') && $this->shift4->getSecretKey() !== '') {
            $remoteEvent = $this->shift4->retrieveEvent($eventId);
            if ($remoteEvent === null) {
                Log::warning('Shift4 webhook could not be verified via /events/{id}', ['event_id' => $eventId]);
                return response()->json(['received' => false, 'error' => 'Event verification failed'], 400);
            }
            $verifiedEvent = $remoteEvent;
            $eventType = strtoupper((string) ($verifiedEvent['type'] ?? $eventType));
        }

        $chargeData = $verifiedEvent['data'] ?? [];
        if (isset($chargeData['object']) && is_array($chargeData['object'])) {
            $chargeData = $chargeData['object'];
        }
        if (!is_array($chargeData)) {
            $chargeData = [];
        }

        // If charge ID is present and event wasn't verified via ev_..., verify charge directly via Shift4 API
        $chargeId = (string) ($chargeData['id'] ?? '');
        if ($chargeId !== '' && str_starts_with($chargeId, 'char_') && !str_starts_with($eventId, 'ev_') && $this->shift4->getSecretKey() !== '') {
            $remoteCharge = $this->shift4->retrieveCharge($chargeId);
            if ($remoteCharge === null) {
                Log::warning('Shift4 webhook charge could not be verified via /charges/{id}', ['charge_id' => $chargeId]);
                return response()->json(['received' => false, 'error' => 'Charge verification failed'], 400);
            }
            $chargeData = $remoteCharge;
        }

        $metadata = is_array($chargeData['metadata'] ?? null) ? $chargeData['metadata'] : [];
        $bookingId = isset($metadata['booking_id']) && $metadata['booking_id'] !== '' ? (string) $metadata['booking_id'] : null;
        $paymentToken = isset($metadata['payment_token']) && $metadata['payment_token'] !== '' ? (string) $metadata['payment_token'] : null;

        // Fallback lookup by shift4_charge_id if metadata wasn't attached
        if (!$bookingId && $chargeId !== '') {
            $matchedBookings = $this->firebase->findByField('bookings', 'shift4_charge_id', $chargeId);
            if (is_array($matchedBookings) && !empty($matchedBookings)) {
                $bookingId = (string) array_key_first($matchedBookings);
                $paymentToken = $paymentToken ?: ($matchedBookings[$bookingId]['shift4_payment_token'] ?? null);
            }
        }

        try {
            switch ($eventType) {
                case 'CHARGE_SUCCEEDED':
                case 'CHARGE_CAPTURED':
                case 'CHECKOUT_SESSION_COMPLETED':
                    $this->shift4->markPaymentPaid($bookingId, $paymentToken, $chargeData, 'webhook');
                    break;

                case 'CHARGE_FAILED':
                    $reason = (string) ($chargeData['failureMessage'] ?? $chargeData['failureCode'] ?? 'Charge failed');
                    $this->shift4->markPaymentFailed($bookingId, $paymentToken, $chargeData, $reason);
                    break;

                case 'CHARGE_REFUNDED':
                    $this->shift4->markPaymentRefunded($bookingId, $paymentToken, $chargeData);
                    break;

                default:
                    Log::info("Shift4 webhook event ignored: {$eventType}", ['event_id' => $eventId]);
                    break;
            }

            if ($safeEventKey !== '') {
                $this->firebase->setData("shift4_webhook_events/{$safeEventKey}", [
                    'event_id'     => $eventId,
                    'type'         => $eventType,
                    'charge_id'    => $chargeId ?: null,
                    'booking_id'   => $bookingId,
                    'processed_at' => now()->toDateTimeString(),
                ]);
            }

            return response()->json(['received' => true, 'event' => $eventType], 200);
        } catch (\Throwable $e) {
            Log::error('Shift4 webhook processing error', [
                'event_id' => $eventId,
                'type'     => $eventType,
                'error'    => $e->getMessage(),
            ]);

            return response()->json(['received' => false, 'error' => 'Processing error'], 500);
        }
    }

    /**
     * Admin endpoint to check & sync real-time payment status for a booking
     * GET /admin/booking/{booking}/payment-status
     */
    public function bookingStatus(string $bookingId)
    {
        if (!session('admin_logged_in')) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $status = $this->shift4->checkBookingPaymentStatus($bookingId);

        return response()->json([
            'success' => $status['found'] ?? false,
            'payment' => $status,
        ]);
    }
}
