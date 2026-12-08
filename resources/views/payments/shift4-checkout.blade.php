<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Crown Carz — Secure Card Payment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --cc-gold: #E6B04A;
            --cc-gold-dark: #b5651d;
            --cc-bg: #0b1120;
            --cc-card: #111827;
            --cc-surface: #1e293b;
            --cc-border: rgba(255, 255, 255, 0.1);
        }
        body {
            background: radial-gradient(circle at top, #1e293b 0%, #0b1120 65%);
            color: #f8fafc;
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 14px;
        }
        .checkout-shell {
            width: 100%;
            max-width: 500px;
        }
        .checkout-card {
            background: var(--cc-card);
            border: 1px solid var(--cc-border);
            border-radius: 20px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
            overflow: hidden;
        }
        .checkout-header {
            background: linear-gradient(135deg, #111827 0%, #1e293b 100%);
            border-bottom: 1px solid rgba(230, 176, 74, 0.25);
            padding: 24px 26px 20px;
            text-align: center;
        }
        .brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 14px;
            border-radius: 999px;
            background: rgba(230, 176, 74, 0.14);
            border: 1px solid rgba(230, 176, 74, 0.35);
            color: var(--cc-gold);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .amount-hero {
            font-size: 2.3rem;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: -0.5px;
            line-height: 1.1;
        }
        .summary-box {
            background: rgba(30, 41, 59, 0.65);
            border: 1px solid var(--cc-border);
            border-radius: 14px;
            padding: 14px 16px;
            font-size: 13px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 4px 0;
        }
        .summary-label {
            color: #94a3b8;
            flex-shrink: 0;
        }
        .summary-val {
            color: #f8fafc;
            font-weight: 600;
            text-align: right;
            word-break: break-word;
        }
        .field-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 6px;
            display: block;
        }
        .cc-input,
        .shift4-field {
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 11px;
            color: #f8fafc;
            padding: 11px 14px;
            min-height: 46px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            width: 100%;
        }
        .cc-input:focus {
            outline: none;
            border-color: var(--cc-gold);
            box-shadow: 0 0 0 3px rgba(230, 176, 74, 0.2);
            background: #0f172a;
            color: #ffffff;
        }
        .cc-input::placeholder {
            color: #64748b;
        }
        .shift4-field iframe {
            width: 100% !important;
            min-height: 22px;
        }
        .pay-btn {
            background: linear-gradient(135deg, #E6B04A 0%, #c98627 100%);
            color: #111827;
            border: none;
            border-radius: 12px;
            font-weight: 800;
            font-size: 15px;
            padding: 13px 20px;
            width: 100%;
            box-shadow: 0 8px 20px rgba(230, 176, 74, 0.28);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .pay-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 12px 24px rgba(230, 176, 74, 0.36);
            color: #0b1120;
        }
        .pay-btn:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }
        .trust-footer {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            color: #94a3b8;
            font-size: 11.5px;
            margin-top: 16px;
            flex-wrap: wrap;
        }
        .status-icon-circle {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            margin-bottom: 14px;
        }
    </style>
</head>
<body>
    <div class="checkout-shell">
        <div class="checkout-card">

            @if($notFound)
                <div class="p-5 text-center">
                    <div class="status-icon-circle bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>
                    <h4 class="fw-bold mb-2">Payment Link Not Found</h4>
                    <p class="text-secondary small mb-4">
                        This payment link is invalid or has expired. Please contact Crown Carz dispatch to request a fresh payment link.
                    </p>
                    <div class="small text-secondary">
                        <i class="bi bi-telephone me-1 text-warning"></i> +44 (0) 1189 47 47 47
                        <span class="mx-2">•</span>
                        <i class="bi bi-envelope me-1 text-warning"></i> info@crowncarz.com
                    </div>
                </div>
            @else
                @php
                    $currency = strtoupper($paymentLink['currency'] ?? 'GBP');
                    $currencySymbol = $currency === 'GBP' ? '£' : ($currency === 'EUR' ? '€' : ($currency === 'USD' ? '$' : $currency . ' '));
                    $amountDisplay = $currencySymbol . number_format((float) ($paymentLink['amount'] ?? 0), 2);
                    $refNo = $paymentLink['ref_no'] ?? ($booking['ref_no'] ?? ($paymentLink['booking_id'] ?? '-'));
                    $passengerName = $paymentLink['passenger_name'] ?? ($booking['passenger_name'] ?? 'Customer');
                    $pickup = $paymentLink['pickup_address'] ?? ($booking['pickup_address'] ?? '');
                    $dropoff = $paymentLink['dropoff_address'] ?? ($booking['dropoff_address'] ?? '');
                    $email = $paymentLink['email'] ?? ($booking['email'] ?? '');
                @endphp

                <div class="checkout-header">
                    <div class="brand-pill">
                        <i class="bi bi-shield-lock-fill"></i> Crown Carz Secure Pay
                    </div>
                    <div class="amount-hero">{{ $amountDisplay }}</div>
                    <div class="text-secondary small mt-1">Booking Ref: <span class="text-white fw-semibold font-monospace">{{ $refNo }}</span></div>
                </div>

                <div class="p-4">
                    <!-- Already Paid View -->
                    <div id="paymentSuccessView" class="{{ $alreadyPaid ? '' : 'd-none' }} text-center py-2">
                        <div class="status-icon-circle bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <h4 class="fw-bold text-white mb-2">Payment Successful</h4>
                        <p class="text-secondary small mb-4" id="successSubtext">
                            Thank you, {{ $passengerName }}. Your payment of <strong class="text-white">{{ $amountDisplay }}</strong> for booking <strong class="text-warning">{{ $refNo }}</strong> has been confirmed.
                        </p>
                        <div class="summary-box text-start mb-3">
                            <div class="summary-row">
                                <span class="summary-label">Status</span>
                                <span class="badge bg-success rounded-pill px-3">PAID</span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Booking Ref</span>
                                <span class="summary-val font-monospace">{{ $refNo }}</span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Amount Paid</span>
                                <span class="summary-val text-success">{{ $amountDisplay }}</span>
                            </div>
                            <div class="summary-row" id="receiptChargeRow" style="{{ !empty($paymentLink['charge_id']) ? '' : 'display:none;' }}">
                                <span class="summary-label">Transaction ID</span>
                                <span class="summary-val font-monospace small" id="receiptChargeId">{{ $paymentLink['charge_id'] ?? '' }}</span>
                            </div>
                        </div>
                        <p class="small text-secondary mb-0">
                            Need assistance? Call <strong class="text-white">+44 (0) 1189 47 47 47</strong>
                        </p>
                    </div>

                    <!-- Payment Form View -->
                    @if(!$alreadyPaid)
                    <div id="paymentFormView">
                        <!-- Booking Summary -->
                        <div class="summary-box mb-4">
                            <div class="summary-row">
                                <span class="summary-label">Passenger</span>
                                <span class="summary-val">{{ $passengerName }}</span>
                            </div>
                            @if($pickup)
                            <div class="summary-row">
                                <span class="summary-label"><i class="bi bi-geo-alt-fill text-success me-1"></i>Pickup</span>
                                <span class="summary-val">{{ \Illuminate\Support\Str::limit($pickup, 52) }}</span>
                            </div>
                            @endif
                            @if($dropoff)
                            <div class="summary-row">
                                <span class="summary-label"><i class="bi bi-geo-alt-fill text-danger me-1"></i>Dropoff</span>
                                <span class="summary-val">{{ \Illuminate\Support\Str::limit($dropoff, 52) }}</span>
                            </div>
                            @endif
                        </div>

                        @if(empty($publicKey))
                            <div class="alert alert-danger border-0 rounded-3 small">
                                <i class="bi bi-exclamation-octagon-fill me-1"></i>
                                Shift4 Public Key is not configured yet on the server. Please contact support.
                            </div>
                        @else
                            <div id="paymentErrorAlert" class="alert alert-danger border-0 rounded-3 small d-none mb-3"></div>

                            <form id="shift4-payment-form" novalidate>
                                <div class="mb-3">
                                    <label class="field-label" for="cardholderName">Cardholder Name</label>
                                    <input type="text" id="cardholderName" class="cc-input" value="{{ $passengerName }}" placeholder="Full name on card" required>
                                </div>

                                <div class="mb-3">
                                    <label class="field-label" for="customerEmail">Receipt Email (Optional)</label>
                                    <input type="email" id="customerEmail" class="cc-input" value="{{ $email }}" placeholder="name@example.com">
                                </div>

                                <div class="mb-3">
                                    <label class="field-label">Card Number</label>
                                    <div class="shift4-field" data-shift4="number"></div>
                                </div>

                                <div class="row g-3 mb-4">
                                    <div class="col-6">
                                        <label class="field-label">Expiry Date</label>
                                        <div class="shift4-field" data-shift4="expiry"></div>
                                    </div>
                                    <div class="col-6">
                                        <label class="field-label">CVC / CVV</label>
                                        <div class="shift4-field" data-shift4="cvc"></div>
                                    </div>
                                </div>

                                <button type="submit" id="shift4PayBtn" class="pay-btn">
                                    <i class="bi bi-lock-fill me-1"></i> Pay {{ $amountDisplay }} Securely
                                </button>
                            </form>
                        @endif

                        <div class="trust-footer">
                            <span><i class="bi bi-shield-check text-success me-1"></i>256-bit SSL Encrypted</span>
                            <span><i class="bi bi-credit-card-2-front text-warning me-1"></i>Powered by Shift4</span>
                            <span><i class="bi bi-patch-check text-info me-1"></i>3D Secure Protected</span>
                        </div>
                    </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="text-center text-secondary small mt-3">
            &copy; {{ date('Y') }} Crown Carz Ltd. All rights reserved.
        </div>
    </div>

    @if(!$notFound && !$alreadyPaid && !empty($publicKey))
    <script src="{{ $shift4JsUrl }}"></script>
    <script>
    (function () {
        const publicKey = @json($publicKey);
        const amountMinor = {{ (int) ($paymentLink['amount_minor'] ?? round(((float) ($paymentLink['amount'] ?? 0)) * 100)) }};
        const currency = @json(strtoupper($paymentLink['currency'] ?? 'GBP'));
        const chargeUrl = @json(route('shift4.checkout.charge', ['token' => $paymentLink['token']]));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        const form = document.getElementById('shift4-payment-form');
        const payBtn = document.getElementById('shift4PayBtn');
        const errorAlert = document.getElementById('paymentErrorAlert');

        function showError(msg) {
            if (!errorAlert) return;
            errorAlert.innerHTML = `<i class="bi bi-exclamation-circle-fill me-1"></i> ${msg}`;
            errorAlert.classList.remove('d-none');
        }

        function clearError() {
            if (!errorAlert) return;
            errorAlert.classList.add('d-none');
            errorAlert.innerHTML = '';
        }

        function setLoading(loading, label) {
            if (!payBtn) return;
            payBtn.disabled = loading;
            if (loading) {
                payBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>${label || 'Processing Payment...'}`;
            } else {
                payBtn.innerHTML = `<i class="bi bi-lock-fill me-1"></i> Pay {{ $amountDisplay }} Securely`;
            }
        }

        if (typeof window.Shift4 !== 'function') {
            showError('Unable to load Shift4 secure card fields. Please refresh the page and try again.');
            if (payBtn) payBtn.disabled = true;
            return;
        }

        let shift4 = null;
        let components = null;

        try {
            shift4 = window.Shift4(publicKey);
            components = shift4.createComponentGroup().automount('#shift4-payment-form');
        } catch (initErr) {
            console.error('Shift4 init error:', initErr);
            showError('Could not initialize Shift4 payment fields: ' + (initErr.message || 'Check public key configuration.'));
            if (payBtn) payBtn.disabled = true;
            return;
        }

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            clearError();

            const cardholderName = (document.getElementById('cardholderName')?.value || '').trim();
            const customerEmail = (document.getElementById('customerEmail')?.value || '').trim();

            if (!cardholderName) {
                showError('Please enter the cardholder name.');
                return;
            }

            setLoading(true, 'Securing card details...');

            try {
                // Step 1: Tokenize card directly with Shift4 (PCI SAQ A)
                const token = await shift4.createToken(components, {
                    cardholderName: cardholderName
                });

                if (!token || !token.id) {
                    throw new Error('Could not tokenize card details. Please check your card information.');
                }

                let finalTokenId = token.id;

                // Step 2: Run 3D Secure (SCA) verification when available
                if (typeof shift4.verifyThreeDSecure === 'function') {
                    setLoading(true, 'Verifying 3D Secure...');
                    try {
                        const verifiedToken = await shift4.verifyThreeDSecure({
                            amount: amountMinor,
                            currency: currency,
                            card: token.id
                        });
                        if (verifiedToken && verifiedToken.id) {
                            finalTokenId = verifiedToken.id;
                        }
                    } catch (threeDsErr) {
                        const errType = String(threeDsErr?.type || '').toLowerCase();
                        const errCode = String(threeDsErr?.code || '').toLowerCase();
                        const errMsg = String(threeDsErr?.message || '');
                        // Allow frictionless proceed only if 3DS is not supported/enabled on merchant account; block actual auth failures
                        if (errCode.includes('not_supported') || errMsg.toLowerCase().includes('not enabled')) {
                            console.warn('3DS not enabled on account, proceeding with token:', errMsg);
                        } else {
                            throw threeDsErr;
                        }
                    }
                }

                // Step 3: Submit token to Laravel backend to create Shift4 Charge
                setLoading(true, 'Completing payment...');
                const response = await fetch(chargeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        card_token: finalTokenId,
                        cardholder_name: cardholderName,
                        email: customerEmail
                    })
                });

                const result = await response.json().catch(() => ({}));

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Payment could not be completed. Please try again.');
                }

                // Step 4: Show success confirmation
                document.getElementById('paymentFormView')?.classList.add('d-none');
                const successView = document.getElementById('paymentSuccessView');
                if (successView) {
                    successView.classList.remove('d-none');
                }
                if (result.charge_id) {
                    const row = document.getElementById('receiptChargeRow');
                    const idEl = document.getElementById('receiptChargeId');
                    if (row) row.style.display = '';
                    if (idEl) idEl.textContent = result.charge_id;
                }
            } catch (err) {
                console.error('Shift4 payment error:', err);
                showError(err?.message || 'Card payment failed. Please check your details and try again.');
                setLoading(false);
            }
        });
    })();
    </script>
    @endif
</body>
</html>
