<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class Shift4PaymentService
{
    protected FirebaseService $firebase;

    public function __construct(FirebaseService $firebase)
    {
        $this->firebase = $firebase;
    }

    public function getSecretKey(): string
    {
        return trim((string) (config('services.shift4.secret_key') ?: env('SHIFT4_SECRET_KEY', '')));
    }

    public function getPublicKey(): string
    {
        return trim((string) (config('services.shift4.public_key') ?: env('SHIFT4_PUBLIC_KEY', '')));
    }

    public function getApiUrl(): string
    {
        return rtrim((string) (config('services.shift4.api_url') ?: 'https://api.shift4.com'), '/');
    }

    public function getJsUrl(): string
    {
        return (string) (config('services.shift4.js_url') ?: 'https://js.dev.shift4.com/shift4.js');
    }

    public function getCurrency(): string
    {
        return strtoupper(trim((string) (config('services.shift4.currency') ?: 'GBP')));
    }

    public function getWebhookSecret(): string
    {
        return trim((string) (config('services.shift4.webhook_secret') ?: env('SHIFT4_WEBHOOK_SECRET', '')));
    }

    public function isConfigured(): bool
    {
        return $this->getSecretKey() !== '' && $this->getPublicKey() !== '';
    }

    /**
     * Get the currently selected payment link provider from Firebase system_settings.
     * Allowed values: 'shift4' or 'stripe' (default: 'stripe').
     */
    public function getActivePaymentProvider(): string
    {
        try {
            $provider = $this->firebase->getData('system_settings/payment_link_provider');
            $normalized = strtolower(trim((string) $provider));
            if (in_array($normalized, ['shift4', 'stripe'], true)) {
                return $normalized;
            }
        } catch (\Throwable $e) {
            Log::warning('Unable to read payment_link_provider from Firebase: ' . $e->getMessage());
        }

        return 'stripe';
    }

    /**
     * Create a branded, shareable Shift4 payment link for a booking.
     */
    public function createPaymentLink(string $bookingId, array $booking, float $amount, ?string $currency = null): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('Shift4 API keys are not configured. Please set SHIFT4_SECRET_KEY and SHIFT4_PUBLIC_KEY in your server .env file.');
        }

        $currency = strtoupper(trim((string) ($currency ?: $this->getCurrency())));
        $amountRounded = round($amount, 2);
        $amountMinor = (int) round($amountRounded * 100);
        $refNo = (string) ($booking['ref_no'] ?? $bookingId);
        $token = Str::random(32);

        $paymentUrl = route('shift4.checkout.show', ['token' => $token]);

        $linkData = [
            'token'          => $token,
            'booking_id'     => $bookingId,
            'ref_no'         => $refNo,
            'passenger_name' => (string) ($booking['passenger_name'] ?? $booking['customer_name'] ?? 'Customer'),
            'email'          => (string) ($booking['email'] ?? ''),
            'phone'          => (string) ($booking['phone_no'] ?? ''),
            'pickup_address' => (string) ($booking['pickup_address'] ?? ''),
            'dropoff_address'=> (string) ($booking['dropoff_address'] ?? ''),
            'pickup_time'    => (string) ($booking['pickup_time'] ?? ''),
            'amount'         => $amountRounded,
            'amount_minor'   => $amountMinor,
            'currency'       => $currency,
            'provider'       => 'shift4',
            'status'         => 'pending',
            'payment_url'    => $paymentUrl,
            'charge_id'      => null,
            'created_at'     => now()->toDateTimeString(),
        ];

        // Store the Shift4 payment link record in Firebase
        $this->firebase->setData("shift4_payment_links/{$token}", $linkData);

        // Save payment record in Firebase payments collection
        $paymentNode = $this->firebase->pushData('payments', [
            'booking_id'    => $bookingId,
            'ref_no'        => $refNo,
            'email'         => $linkData['email'],
            'phone'         => $linkData['phone'],
            'amount'        => $amountRounded,
            'currency'      => strtolower($currency),
            'provider'      => 'shift4',
            'payment_token' => $token,
            'payment_link'  => $paymentUrl,
            'status'        => 'pending',
            'created_at'    => now()->toDateTimeString(),
        ]);

        $paymentRecordKey = is_object($paymentNode) && method_exists($paymentNode, 'getKey')
            ? (string) $paymentNode->getKey()
            : (is_string($paymentNode) ? $paymentNode : '');

        if ($paymentRecordKey !== '') {
            $this->firebase->updateData("shift4_payment_links/{$token}", [
                'payment_record_key' => $paymentRecordKey,
            ]);
        }

        // Update booking with active payment link metadata
        $this->firebase->updateData("bookings/{$bookingId}", [
            'payment_link'         => $paymentUrl,
            'payment_provider'     => 'shift4',
            'payment_status'       => 'pending',
            'shift4_payment_token' => $token,
        ]);

        return [
            'token'        => $token,
            'url'          => $paymentUrl,
            'amount'       => $amountRounded,
            'amount_minor' => $amountMinor,
            'currency'     => $currency,
            'provider'     => 'shift4',
        ];
    }

    /**
     * Get a Shift4 payment link record from Firebase by token.
     */
    public function getPaymentLink(string $token): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{12,128}$/', $token)) {
            return null;
        }

        $data = $this->firebase->getData("shift4_payment_links/{$token}");
        return is_array($data) ? $data : null;
    }

    /**
     * Create a Charge on Shift4 Gateway API (POST https://api.shift4.com/charges).
     */
    public function createCharge(array $payload): array
    {
        $secretKey = $this->getSecretKey();
        if ($secretKey === '') {
            throw new \RuntimeException('SHIFT4_SECRET_KEY is not configured.');
        }

        $response = Http::withBasicAuth($secretKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(30)
            ->post($this->getApiUrl() . '/charges', $payload);

        $json = $response->json();

        if (!$response->successful()) {
            $errMsg = $json['error']['message']
                ?? $json['message']
                ?? ('Shift4 API error (HTTP ' . $response->status() . ')');

            Log::error('Shift4 createCharge failed', [
                'status'   => $response->status(),
                'response' => $json ?? $response->body(),
            ]);

            throw new \RuntimeException($errMsg);
        }

        return is_array($json) ? $json : [];
    }

    /**
     * Retrieve a Charge from Shift4 Gateway API (GET https://api.shift4.com/charges/{id}).
     */
    public function retrieveCharge(string $chargeId): ?array
    {
        $secretKey = $this->getSecretKey();
        if ($secretKey === '' || $chargeId === '') {
            return null;
        }

        try {
            $response = Http::withBasicAuth($secretKey, '')
                ->acceptJson()
                ->timeout(20)
                ->get($this->getApiUrl() . '/charges/' . urlencode($chargeId));

            if ($response->successful()) {
                $json = $response->json();
                return is_array($json) ? $json : null;
            }
        } catch (\Throwable $e) {
            Log::warning("Shift4 retrieveCharge({$chargeId}) failed: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Retrieve an Event from Shift4 Gateway API (GET https://api.shift4.com/events/{id})
     * to verify webhook authenticity directly with Shift4.
     */
    public function retrieveEvent(string $eventId): ?array
    {
        $secretKey = $this->getSecretKey();
        if ($secretKey === '' || $eventId === '') {
            return null;
        }

        try {
            $response = Http::withBasicAuth($secretKey, '')
                ->acceptJson()
                ->timeout(20)
                ->get($this->getApiUrl() . '/events/' . urlencode($eventId));

            if ($response->successful()) {
                $json = $response->json();
                return is_array($json) ? $json : null;
            }
        } catch (\Throwable $e) {
            Log::warning("Shift4 retrieveEvent({$eventId}) failed: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Mark a Shift4 payment & booking as PAID across Firebase nodes (idempotent).
     */
    public function markPaymentPaid(
        ?string $bookingId,
        ?string $paymentToken,
        array $chargeData,
        string $source = 'checkout'
    ): void {
        $chargeId = (string) ($chargeData['id'] ?? '');
        $amountMinor = (int) ($chargeData['amount'] ?? 0);
        $amount = $amountMinor > 0 ? round($amountMinor / 100, 2) : null;
        $currency = strtoupper((string) ($chargeData['currency'] ?? $this->getCurrency()));
        $cardLast4 = (string) ($chargeData['card']['last4'] ?? '');
        $cardBrand = (string) ($chargeData['card']['brand'] ?? '');
        $paidAt = now()->toDateTimeString();

        $alreadyPaidSameCharge = false;

        // 1. Update shift4_payment_links/{token}
        $paymentRecordKey = null;
        if ($paymentToken) {
            $existingLink = $this->getPaymentLink($paymentToken);
            if ($existingLink) {
                $paymentRecordKey = $existingLink['payment_record_key'] ?? null;
                if (!$bookingId && !empty($existingLink['booking_id'])) {
                    $bookingId = (string) $existingLink['booking_id'];
                }
                if (($existingLink['status'] ?? '') === 'paid' && ($existingLink['charge_id'] ?? '') === $chargeId && $chargeId !== '') {
                    $alreadyPaidSameCharge = true;
                }
            }

            $this->firebase->updateData("shift4_payment_links/{$paymentToken}", array_filter([
                'status'             => 'paid',
                'charge_id'          => $chargeId ?: null,
                'paid_amount'        => $amount,
                'currency'           => $currency,
                'card_last4'         => $cardLast4 ?: null,
                'card_brand'         => $cardBrand ?: null,
                'paid_at'            => $paidAt,
                'verified_via'       => $source,
            ], fn ($v) => $v !== null));
        }

        // 2. Update payments/{key}
        $paymentUpdates = array_filter([
            'status'       => 'paid',
            'provider'     => 'shift4',
            'charge_id'    => $chargeId ?: null,
            'card_last4'   => $cardLast4 ?: null,
            'card_brand'   => $cardBrand ?: null,
            'paid_at'      => $paidAt,
            'verified_via' => $source,
        ], fn ($v) => $v !== null);

        if ($paymentRecordKey) {
            $this->firebase->updateData("payments/{$paymentRecordKey}", $paymentUpdates);
        } elseif ($bookingId) {
            $payments = $this->firebase->findByField('payments', 'booking_id', $bookingId);
            if (is_array($payments) && !empty($payments)) {
                $keys = array_keys($payments);
                $latestKey = end($keys);
                if ($latestKey) {
                    $this->firebase->updateData("payments/{$latestKey}", $paymentUpdates);
                }
            }
        }

        // 3. Update bookings/{bookingId}
        if ($bookingId) {
            $existingBooking = $this->firebase->getData("bookings/{$bookingId}");
            if (is_array($existingBooking)) {
                if (($existingBooking['payment_status'] ?? '') === 'paid' && ($existingBooking['shift4_charge_id'] ?? '') === $chargeId && $chargeId !== '') {
                    $alreadyPaidSameCharge = true;
                }

                $bookingUpdates = array_filter([
                    'payment_status'     => 'paid',
                    'payment_provider'   => 'shift4',
                    'payment_type'       => 'card',
                    'shift4_charge_id'   => $chargeId ?: null,
                    'paid_at'            => $paidAt,
                    'paid_amount'        => $amount,
                    'payment_card_last4' => $cardLast4 ?: null,
                    'payment_card_brand' => $cardBrand ?: null,
                ], fn ($v) => $v !== null);

                $this->firebase->updateData("bookings/{$bookingId}", $bookingUpdates);

                if (!$alreadyPaidSameCharge) {
                    $formattedAmt = ($currency === 'GBP' ? '£' : $currency . ' ') . number_format($amount ?? 0, 2);
                    $cardInfo = $cardLast4 ? " ({$cardBrand} •••• {$cardLast4})" : '';
                    $chargeInfo = $chargeId ? " [Charge: {$chargeId}]" : '';
                    $this->recordSystemActivity(
                        $bookingId,
                        'Shift4 Payment Paid',
                        "Customer paid {$formattedAmt}{$cardInfo} via Shift4 ({$source}).{$chargeInfo}",
                        [
                            'payment_provider' => 'shift4',
                            'charge_id'        => $chargeId,
                            'verified_via'     => $source,
                        ]
                    );
                }
            }
        }
    }

    /**
     * Mark a Shift4 payment attempt as FAILED in Firebase.
     */
    public function markPaymentFailed(
        ?string $bookingId,
        ?string $paymentToken,
        array $chargeData,
        string $reason = 'Payment failed'
    ): void {
        $chargeId = (string) ($chargeData['id'] ?? '');
        $failedAt = now()->toDateTimeString();

        $paymentRecordKey = null;
        if ($paymentToken) {
            $existingLink = $this->getPaymentLink($paymentToken);
            if ($existingLink) {
                $paymentRecordKey = $existingLink['payment_record_key'] ?? null;
                if (!$bookingId && !empty($existingLink['booking_id'])) {
                    $bookingId = (string) $existingLink['booking_id'];
                }
                // Never downgrade an already paid link to failed
                if (($existingLink['status'] ?? '') === 'paid') {
                    return;
                }
            }

            $this->firebase->updateData("shift4_payment_links/{$paymentToken}", [
                'status'         => 'failed',
                'last_charge_id' => $chargeId ?: null,
                'failure_reason' => $reason,
                'failed_at'      => $failedAt,
            ]);
        }

        if ($paymentRecordKey) {
            $this->firebase->updateData("payments/{$paymentRecordKey}", [
                'status'         => 'failed',
                'charge_id'      => $chargeId ?: null,
                'failure_reason' => $reason,
                'failed_at'      => $failedAt,
            ]);
        }

        if ($bookingId) {
            $existingBooking = $this->firebase->getData("bookings/{$bookingId}");
            if (is_array($existingBooking) && ($existingBooking['payment_status'] ?? '') !== 'paid') {
                $this->firebase->updateData("bookings/{$bookingId}", [
                    'payment_status'         => 'failed',
                    'payment_provider'       => 'shift4',
                    'payment_failure_reason' => $reason,
                ]);

                $this->recordSystemActivity(
                    $bookingId,
                    'Shift4 Payment Failed',
                    "Shift4 payment failed: {$reason}" . ($chargeId ? " [Charge: {$chargeId}]" : ''),
                    ['payment_provider' => 'shift4', 'charge_id' => $chargeId]
                );
            }
        }
    }

    /**
     * Mark a Shift4 payment as REFUNDED in Firebase.
     */
    public function markPaymentRefunded(?string $bookingId, ?string $paymentToken, array $chargeData): void
    {
        $chargeId = (string) ($chargeData['id'] ?? '');
        $refundedAt = now()->toDateTimeString();

        if ($paymentToken) {
            $existingLink = $this->getPaymentLink($paymentToken);
            if ($existingLink && !$bookingId && !empty($existingLink['booking_id'])) {
                $bookingId = (string) $existingLink['booking_id'];
            }
            $this->firebase->updateData("shift4_payment_links/{$paymentToken}", [
                'status'      => 'refunded',
                'refunded_at' => $refundedAt,
            ]);
        }

        if ($bookingId) {
            $this->firebase->updateData("bookings/{$bookingId}", [
                'payment_status' => 'refunded',
                'refunded_at'    => $refundedAt,
            ]);

            $this->recordSystemActivity(
                $bookingId,
                'Shift4 Payment Refunded',
                'Shift4 payment was refunded.' . ($chargeId ? " [Charge: {$chargeId}]" : ''),
                ['payment_provider' => 'shift4', 'charge_id' => $chargeId]
            );
        }
    }

    /**
     * Check/sync payment status for a booking directly against Shift4 if needed.
     */
    public function checkBookingPaymentStatus(string $bookingId): array
    {
        $booking = $this->firebase->getData("bookings/{$bookingId}");
        if (!is_array($booking)) {
            return ['found' => false, 'status' => 'unknown', 'provider' => null];
        }

        $provider = $booking['payment_provider'] ?? null;
        $status = $booking['payment_status'] ?? 'unpaid';
        $chargeId = $booking['shift4_charge_id'] ?? null;
        $token = $booking['shift4_payment_token'] ?? null;

        // If we have a Shift4 charge ID and status is not yet confirmed paid, re-verify live with Shift4 API
        if ($provider === 'shift4' && $chargeId && $status !== 'paid') {
            $charge = $this->retrieveCharge((string) $chargeId);
            if ($charge) {
                $chargeStatus = strtolower((string) ($charge['status'] ?? ''));
                if ($chargeStatus === 'successful' || ($charge['captured'] ?? false) === true) {
                    $this->markPaymentPaid($bookingId, $token, $charge, 'api_sync');
                    $status = 'paid';
                } elseif ($chargeStatus === 'failed') {
                    $reason = (string) ($charge['failureMessage'] ?? $charge['failureCode'] ?? 'Charge failed');
                    $this->markPaymentFailed($bookingId, $token, $charge, $reason);
                    $status = 'failed';
                }
            }
        }

        return [
            'found'       => true,
            'booking_id'  => $bookingId,
            'provider'    => $provider,
            'status'      => $status,
            'charge_id'   => $chargeId,
            'paid_at'     => $booking['paid_at'] ?? null,
            'paid_amount' => $booking['paid_amount'] ?? null,
            'card_last4'  => $booking['payment_card_last4'] ?? null,
            'card_brand'  => $booking['payment_card_brand'] ?? null,
            'payment_link'=> $booking['payment_link'] ?? null,
        ];
    }

    /**
     * Write an activity log entry on the booking node (works from webhooks and customer checkout too).
     */
    protected function recordSystemActivity(string $bookingId, string $action, string $description, array $extra = []): void
    {
        try {
            $logEntry = array_merge([
                'id'             => (string) Str::uuid(),
                'staff_id'       => null,
                'staff_name'     => 'Shift4 Payment',
                'staff_role'     => 'system',
                'action'         => $action,
                'description'    => $description,
                'timestamp'      => now()->toISOString(),
                'formatted_time' => now()->format('d M Y, H:i'),
                'created_at'     => time(),
            ], $extra);

            $logKey = (string) round(microtime(true) * 1000);
            $this->firebase->updateData("bookings/{$bookingId}/activity_logs/{$logKey}", $logEntry);
        } catch (\Throwable $e) {
            Log::warning("Failed to record Shift4 activity for {$bookingId}: " . $e->getMessage());
        }
    }
}
