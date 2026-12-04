@extends('layouts.app')
@section('content')
<style>
    .table-responsive {
        overflow: visible !important;
    }
    .completed-route-col {
        min-width: 240px;
        max-width: 350px;
    }
    .completed-route-addresses {
        max-width: 330px;
        min-width: 0;
    }

    /* ===== Custom Pagination Styling (Matches Dashboard) ===== */
    .completed-pagination-container {
        margin: 0 !important;
    }
    .completed-pagination-container nav {
        display: inline-flex !important;
        align-items: center !important;
        gap: 12px !important;
        margin: 0 !important;
    }
    .completed-pagination-container nav > div.d-none.flex-sm-fill {
        display: inline-flex !important;
        align-items: center !important;
        gap: 12px !important;
    }
    .completed-pagination-container p.text-muted,
    .completed-pagination-container p.small {
        margin-bottom: 0 !important;
        font-size: 12px !important;
        color: #64748b !important;
        white-space: nowrap !important;
    }
    [data-bs-theme="dark"] .completed-pagination-container p.text-muted,
    [data-bs-theme="dark"] .completed-pagination-container p.small {
        color: #94a3b8 !important;
    }
    .completed-pagination-container .pagination {
        margin: 0 !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
    }
    .completed-pagination-container .pagination .page-item {
        margin: 0 2px;
    }
    .completed-pagination-container .pagination .page-link {
        border: 1px solid #d1b96d;
        color: #6b5e2e;
        padding: 3px 9px;
        border-radius: 6px;
        background-color: #fff;
        font-weight: 500;
        font-size: 12px;
        line-height: 1.4;
        transition: all 0.15s ease;
    }
    .completed-pagination-container .pagination .page-item.active .page-link {
        background-color: #ffe8a1;
        border-color: #bfa75a;
        color: #000;
        font-weight: 700;
    }
    .completed-pagination-container .pagination .page-link:hover {
        background-color: #ffe8a1;
        color: #000;
    }
    .completed-pagination-container .pagination .page-item.disabled .page-link {
        color: #9c8f5c;
        background-color: transparent;
        border-color: #e0d4a6;
        opacity: 0.6;
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 fw-bold" style="color: #6B3E26;">Completed Jobs</h1>
</div>
<!-- Search & Filters -->
<div class="card shadow-sm border-0 mb-4">
  <div class="card-body bg-light rounded">
    <form action="{{ route('bookings.search') }}" method="GET" class="row g-3 align-items-end">
      <input type="hidden" name="per_page" value="{{ request('per_page', 20) }}">
      <div class="col-md-12">
        <label class="form-label fw-semibold text-dark">Overall Search</label>
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
          <input type="text" name="search" class="form-control" placeholder="Search overall by Ref#, Name, Mobile, Pickup, Dropoff, Account, Driver, Flight#, Postcode, Comments..." value="{{ request('search') }}">
        </div>
      </div>
      <div class="col-md-2">
        <label class="form-label">From</label>
        <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
      </div>
      <div class="col-md-2">
        <label class="form-label">To</label>
        <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
      </div>
      <div class="col-md-3">
        <label class="form-label">Driver</label>
        <select name="driver_id" class="form-select">
          <option value="">All Drivers</option>
          @foreach($drivers as $driver)
            <option value="{{ $driver['id'] }}" {{ request('driver_id') == $driver['id'] ? 'selected' : '' }}>
              {{ $driver['name'] ?? 'Unknown Driver' }}
            </option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Account</label>
        <select name="account_id" class="form-select">
          <option value="">All Accounts</option>
          @foreach($accounts as $account)
            @php
              $accId = is_object($account) ? ($account->id ?? '') : ($account['id'] ?? '');
              $accName = is_object($account) ? ($account->business_name ?? $account->name ?? '') : ($account['business_name'] ?? $account['name'] ?? '');
            @endphp
            @if(!empty($accName))
              <option value="{{ $accId }}" {{ (string) request('account_id') === (string) $accId ? 'selected' : '' }}>
                {{ $accName }}
              </option>
            @endif
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Payment</label>
        <select name="payment_type" class="form-select">
          <option value="">All Payments</option>
          <option value="Cash" {{ request('payment_type') == 'Cash' ? 'selected' : '' }}>Cash</option>
          <option value="Card" {{ request('payment_type') == 'Card' ? 'selected' : '' }}>Card</option>
          <option value="Account" {{ request('payment_type') == 'Account' ? 'selected' : '' }}>Account</option>
        </select>
      </div>
      <div class="col-md-12 text-end">
        <button type="submit" class="btn" style="background-color:#B87333; color:white;">
          <i class="bi bi-search me-1"></i> Search
        </button>
        <!-- 🔄 Reset Button -->
        <a href="{{ route('completed.jobs') }}" class="btn btn-outline-secondary ms-2">
          <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
        </a>
      </div>
    </form>
  </div>
</div>
<!-- Completed Bookings Table -->
<div class="card shadow-sm border-0" style="background-color: #FFF5CC; border-left: 5px solid #D39F61;">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
      <h5 class="card-title mb-0 fw-semibold" style="color: #A86B32;">
        Completed Bookings<span class="ms-2">({{ method_exists($completedBookings, 'total') ? $completedBookings->total() : count($completedBookings) }})</span>
      </h5>

      <div class="d-flex align-items-center gap-3 flex-wrap">
        <!-- 📄 Per Page Selector -->
        <div class="d-flex align-items-center gap-1" id="completedPerPageSelectorWrapper">
          <label for="completedPerPageSelect" class="text-muted fw-semibold mb-0 text-nowrap" style="font-size: 11px;">Per Page:</label>
          <div class="d-inline-flex align-items-center">
            <select id="completedPerPageSelect" class="form-select form-select-sm fw-semibold" style="font-size: 11px; width: 68px; padding: 2px 20px 2px 8px; height: 26px; border-radius: 6px; cursor: pointer;" onchange="changeCompletedPerPage(this.value)">
              @foreach([10, 20, 50, 100, 200] as $size)
                <option value="{{ $size }}" {{ ((int) request('per_page', 20) === $size) ? 'selected' : '' }}>{{ $size }}</option>
              @endforeach
            </select>
            <span id="completedPerPageSpinner" class="spinner-border spinner-border-sm text-warning ms-1" style="display: none; width: 14px; height: 14px; border-width: 2px;" role="status"></span>
          </div>
        </div>

        <div class="d-flex align-items-center completed-pagination-container" id="completedPaginationContainer">
          @if(method_exists($completedBookings, 'hasPages') && $completedBookings->hasPages())
            {{ $completedBookings->appends(request()->except('page'))->links('pagination::bootstrap-5') }}
          @elseif(method_exists($completedBookings, 'total') && $completedBookings->total() > 0)
            <p class="small text-muted mb-0">
              Showing <span class="fw-semibold">{{ $completedBookings->firstItem() }}</span> to <span class="fw-semibold">{{ $completedBookings->lastItem() }}</span> of <span class="fw-semibold">{{ $completedBookings->total() }}</span> results
            </p>
          @endif
        </div>
      </div>
    </div>

    <div class="table-responsive" id="completedTableWrapper">
      <table class="table table-hover table-borderless align-middle">
        <thead style="background-color: #FAD788; color: #6B3E26;">
          <tr>
            <th scope="col">Ref#</th>
            <th scope="col">Passenger/Phone No</th>
            <th scope="col" class="completed-route-col">Pickup &amp; Dropoff</th>
            <th scope="col">Date/Time</th>
            <th scope="col">Driver Name</th>
            <th scope="col">Price</th>
            <th scope="col">Payment</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
       
        <tbody>
          @forelse ($completedBookings as $booking)
          @php
            $pickupAddress = $booking['pickup_address'] ?? '-';
            $dropoffAddress = $booking['dropoff_address'] ?? '-';

            $rawVias = $booking['vias'] ?? ($booking['via_addresses'] ?? ($booking['via_address'] ?? ($booking['via'] ?? [])));
            $viasList = [];
            if (is_array($rawVias)) {
                foreach ($rawVias as $v) {
                    $vStr = is_array($v)
                        ? trim((string) ($v['address'] ?? ($v['label'] ?? '')))
                        : trim((string) $v);
                    if ($vStr !== '' && $vStr !== '-' && strtolower($vStr) !== 'undefined') {
                        $viasList[] = $vStr;
                    }
                }
            } elseif (is_string($rawVias)) {
                $trimmedVia = trim($rawVias);
                if ($trimmedVia !== '' && $trimmedVia !== '-' && strtolower($trimmedVia) !== 'undefined') {
                    $parts = str_contains($trimmedVia, '→') ? explode('→', $trimmedVia) : [$trimmedVia];
                    foreach ($parts as $p) {
                        $p = trim($p);
                        if ($p !== '' && $p !== '-') {
                            $viasList[] = $p;
                        }
                    }
                }
            }
            $viasDisplay = implode(' → ', $viasList);

            $parsedPickupCarbon = null;
            if (!empty($booking['pickup_time'])) {
                try {
                    $parsedPickupCarbon = \Carbon\Carbon::parse($booking['pickup_time']);
                } catch (\Throwable $e) {
                    $parsedPickupCarbon = null;
                }
            }
          @endphp
          <tr id="completed-row-{{ $booking['id'] ?? '' }}" style="border-bottom: 1px solid #F5DEB3;">
            <td class="text-dark fw-semibold text-nowrap">{{ $booking['ref_no'] ?? $booking['id'] ?? '-' }}</td>
            <td>{{ $booking['passenger_name'] ?? '-' }}<br><small>{{ $booking['phone_no'] ?? '' }}</small></td>
            <td class="completed-route-col">
              <div class="d-flex flex-column gap-1 completed-route-addresses">
                <div class="d-flex align-items-center text-truncate" title="Pickup: {{ $pickupAddress }}">
                  <i class="bi bi-geo-alt-fill text-success me-1 flex-shrink-0" style="font-size: 11px;"></i>
                  <span class="text-truncate text-dark fw-medium" style="font-size: 12px; line-height: 1.3;">{{ $pickupAddress }}</span>
                </div>
                @if(!empty($viasList))
                <div class="d-flex align-items-center text-truncate ps-1" title="Via: {{ $viasDisplay }}">
                  <i class="bi bi-arrow-return-right text-warning me-1 flex-shrink-0" style="font-size: 10.5px;"></i>
                  <span class="text-truncate text-secondary fw-semibold" style="font-size: 11.5px; line-height: 1.25;">Via: {{ $viasDisplay }}</span>
                </div>
                @endif
                <div class="d-flex align-items-center text-truncate" title="Dropoff: {{ $dropoffAddress }}">
                  <i class="bi bi-geo-alt-fill text-danger me-1 flex-shrink-0" style="font-size: 11px;"></i>
                  <span class="text-truncate text-muted" style="font-size: 12px; line-height: 1.3;">{{ $dropoffAddress }}</span>
                </div>
              </div>
            </td>
            <td>{{ $parsedPickupCarbon ? $parsedPickupCarbon->format('d M Y, h:i A') : '-' }}</td>
            <td class="driver-name-cell">{{ !empty($booking['driver_name']) ? $booking['driver_name'] : 'Not Assigned' }}</td>
            <td>{{ !empty($booking['price']) ? $booking['price'] : '-' }}</td>
            @php
    $paymentType = strtolower($booking['payment_type'] ?? 'unknown');

    $paymentColors = [
        'cash'    => '#28a745', // green
        'card'    => '#0d6efd', // blue
        'account' => '#6f42c1', // purple
    ];

    $bgColor = $paymentColors[$paymentType] ?? '#6c757d'; // grey fallback
    $accName = $booking['account_name'] ?? '';
    if (empty($accName) && !empty($booking['account'])) {
        $accName = is_string($booking['account']) ? $booking['account'] : ($booking['account']['business_name'] ?? ($booking['account']['name'] ?? ''));
    }
@endphp

<td>
    <div class="d-flex flex-column align-items-start">
        <span class="badge rounded-pill px-2.5 py-1 text-white shadow-xs"
              style="background-color: {{ $bgColor }}; font-size: 10.5px; font-weight: 600;">
            {{ ucfirst($paymentType) }}
        </span>
        @if($paymentType === 'account' && !empty($accName))
            <span class="text-truncate fw-bold text-dark mt-1" style="max-width: 120px; font-size: 10.5px; line-height: 1.2;" title="{{ $accName }}">
                {{ $accName }}
            </span>
        @endif
    </div>
</td>
            <td>
              <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                  <i class="bi bi-three-dots-vertical"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                  <li>
                    <a class="dropdown-item d-flex align-items-center text-primary change-driver-btn"
                       href="javascript:void(0)"
                       onclick="openChangeDriverModal(this)"
                       data-booking-id="{{ $booking['id'] ?? '' }}"
                       data-booking-ref="{{ $booking['ref_no'] ?? ($booking['id'] ?? '') }}"
                       data-driver-id="{{ $booking['driver_id'] ?? ($booking['driverId'] ?? '') }}"
                       data-driver-name="{{ !empty($booking['driver_name']) ? $booking['driver_name'] : (!empty($booking['driver']) ? $booking['driver'] : 'Not Assigned') }}">
                        <i class="bi bi-person-gear me-2"></i> Change Driver
                    </a>
                  </li>
                  <li>
                    <a class="dropdown-item d-flex align-items-center" href="{{ route('bookings.edit', $booking['id'] ?? '') }}">
                      <i class="bi bi-pencil me-2"></i> Edit Job
                    </a>
                  </li>
                  <!-- Send Confirmation Email -->
                  <li>
                    <a class="dropdown-item d-flex align-items-center text-success send-confirmation-email-btn"
                       href="#"
                       data-booking-id="{{ $booking['id'] ?? '' }}"
                       data-booking-ref="{{ $booking['ref_no'] ?? ($booking['id'] ?? '') }}"
                       data-passenger-email="{{ $booking['email'] ?? '' }}"
                       data-passenger-name="{{ $booking['passenger_name'] ?? '' }}">
                        <i class="bi bi-envelope me-2"></i> Send Confirmation Email
                    </a>
                  </li>
                  <!-- Send Confirmation WhatsApp -->
                  <li>
                    <a class="dropdown-item d-flex align-items-center text-success send-confirmation-whatsapp-btn"
                       href="#"
                       data-booking-id="{{ $booking['ref_no'] ?? ($booking['id'] ?? '') }}"
                       data-raw-id="{{ $booking['id'] ?? '' }}"
                       data-phone="{{ $booking['phone_no'] ?? '' }}"
                       data-name="{{ $booking['passenger_name'] ?? '' }}"
                       data-date="{{ $parsedPickupCarbon ? $parsedPickupCarbon->format('d/M/Y') : ($booking['pickup_date'] ?? '') }}"
                       data-time="{{ $parsedPickupCarbon ? $parsedPickupCarbon->format('H:i') : '' }}"
                       data-vehicle="{{ $booking['vehicle_make'] ?? ($booking['vehicle_type'] ?? '') }}"
                       data-price="{{ $booking['price'] ?? '' }}"
                       data-fare="{{ $booking['fare'] ?? ($booking['base_price'] ?? ($booking['price'] ?? '')) }}"
                       data-parking="{{ $booking['parking'] ?? ($booking['car_park'] ?? '0.00') }}"
                       data-payment="{{ $booking['payment_type'] ?? '' }}"
                       data-pickup="{{ $booking['pickup_address'] ?? '' }}"
                       data-dropoff="{{ $booking['dropoff_address'] ?? '' }}"
                       data-flight_no="{{ $booking['flight_no'] ?? '' }}"
                       data-via="{{ $viasDisplay !== '' ? $viasDisplay : '-' }}"
                       data-vias-json="{{ json_encode($viasList) }}">
                        <i class="bi bi-whatsapp me-2"></i> Send WhatsApp Confirmation
                    </a>
                  </li>
                  <li>
                    <a class="dropdown-item d-flex align-items-center text-success send-receipt-whatsapp-btn"
                       href="#"
                       data-booking-id="{{ $booking['id'] ?? '' }}"
                       data-phone="{{ $booking['phone_no'] ?? '' }}">
                        <i class="bi bi-file-earmark-pdf me-2"></i> Send Receipt via WhatsApp
                    </a>
                  </li>
                  <li>
                    <a class="dropdown-item d-flex align-items-center text-success" href="{{ route('bookings.receipt', $booking['id'] ?? '') }}">
                      <i class="bi bi-receipt me-2"></i> Receipt
                    </a>
                  </li>
                  <li>
                    <a class="dropdown-item d-flex align-items-center text-info" href="{{ route('bookings.return', $booking['id'] ?? '') }}">
                      <i class="bi bi-arrow-repeat me-2"></i> Create Return Job
                    </a>
                  </li>
                  <li>
                    <a class="dropdown-item d-flex align-items-center" href="{{ route('bookings.edit', $booking['id'] ?? '') }}">
                      <i class="bi bi-box-arrow-in-right me-2"></i> ReOpen Job
                    </a>
                  </li>
                </ul>
              </div>
            </td>
          </tr>
          @empty
          <tr>
            <td colspan="8" class="text-center text-muted py-4">No completed bookings found.</td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if(method_exists($completedBookings, 'hasPages') && $completedBookings->hasPages())
    <div class="d-flex justify-content-end align-items-center flex-wrap gap-3 mt-3 pt-3 border-top" style="border-color: rgba(180, 140, 80, 0.25) !important;">
      <div class="d-flex align-items-center gap-1">
        <label for="completedPerPageSelectBottom" class="text-muted fw-semibold mb-0 text-nowrap" style="font-size: 11px;">Per Page:</label>
        <select id="completedPerPageSelectBottom" class="form-select form-select-sm fw-semibold" style="font-size: 11px; width: 68px; padding: 2px 20px 2px 8px; height: 26px; border-radius: 6px; cursor: pointer;" onchange="changeCompletedPerPage(this.value)">
          @foreach([10, 20, 50, 100, 200] as $size)
            <option value="{{ $size }}" {{ ((int) request('per_page', 20) === $size) ? 'selected' : '' }}>{{ $size }}</option>
          @endforeach
        </select>
      </div>
      <div class="d-flex align-items-center completed-pagination-container" id="completedPaginationFooter">
        {{ $completedBookings->appends(request()->except('page'))->links('pagination::bootstrap-5') }}
      </div>
    </div>
    @endif
  </div>
</div>

<!-- Send Email Modal -->
<div class="modal fade" id="sendEmailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success bg-opacity-25">
                <h6 class="modal-title">Send Confirmation Email</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="emailBookingId">
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" id="emailAddress" class="form-control" placeholder="example@domain.com">
                </div>
                <div class="mb-3">
                    <label class="form-label">Message</label>
                    <textarea id="emailMessage" class="form-control" rows="4"></textarea>
                </div>
                <button class="btn btn-success w-100" id="sendEmailNowBtn">
                    Send Email
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function changeCompletedPerPage(size) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', size);
    url.searchParams.set('page', '1');

    const topSelect = document.getElementById('completedPerPageSelect');
    const bottomSelect = document.getElementById('completedPerPageSelectBottom');
    const spinner = document.getElementById('completedPerPageSpinner');
    const tableWrapper = document.getElementById('completedTableWrapper');

    if (topSelect) topSelect.disabled = true;
    if (bottomSelect) bottomSelect.disabled = true;
    if (spinner) spinner.style.display = 'inline-block';
    if (tableWrapper) {
        tableWrapper.style.transition = 'opacity 0.2s ease';
        tableWrapper.style.opacity = '0.35';
        tableWrapper.style.pointerEvents = 'none';
    }

    window.location.href = url.toString();
}
</script>

<!-- Send WhatsApp Modal -->
<div class="modal fade" id="sendWhatsAppModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #075E54 0%, #128C7E 100%);">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-whatsapp me-2"></i> Send WhatsApp Confirmation</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="waBookingId">
                <input type="hidden" id="waRawBookingId">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Recipient WhatsApp Phone Number</label>
                    <input type="text" id="waRecipientPhone" class="form-control rounded-3" placeholder="+447123456789">
                    <div class="form-text text-muted">Auto-formatted for WhatsApp (e.g. 07... or 447...)</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Confirmation Message</label>
                    <textarea id="waMessageText" class="form-control rounded-3 font-monospace" rows="8" style="font-size: 13px;"></textarea>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-success flex-grow-1 fw-semibold py-2 rounded-3" id="btnSendWhatsAppNow" style="background-color: #128C7E; border-color: #128C7E;">
                        <i class="bi bi-send-fill me-1"></i> Send Confirmation
                    </button>
                    <button type="button" class="btn btn-outline-success fw-semibold py-2 rounded-3" id="btnSendWhatsAppReceiptModal" title="Generate and send official PDF receipt">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Send PDF Receipt
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
/* ----------------------
       EMAIL BUTTON CLICK (Event Delegation for DataTables Pagination)
    ---------------------- */
    document.addEventListener("click", function (e) {
        const emailBtn = e.target.closest(".send-confirmation-email-btn");
        if (emailBtn) {
            e.preventDefault();
            const bookingId = emailBtn.getAttribute("data-booking-id") || "";
            const bookingRef = emailBtn.getAttribute("data-booking-ref") || bookingId;
            const row = emailBtn.closest("tr");
            const passengerName = emailBtn.getAttribute("data-passenger-name") || (row ? row.querySelector("td:nth-child(2)").innerText.split('\n')[0].trim() : "Customer");
            const emailAddressValue = emailBtn.getAttribute("data-passenger-email") || "";
            document.getElementById("emailBookingId").value = bookingId;
            document.getElementById("emailAddress").value = emailAddressValue;
            document.getElementById("emailMessage").value = "Hello " + passengerName + ", your booking has been confirmed. Ref# " + bookingRef;
            const modalEl = document.getElementById("sendEmailModal");
            if (modalEl) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
            return;
        }

        const waBtn = e.target.closest(".send-confirmation-whatsapp-btn");
        if (waBtn) {
            e.preventDefault();
            const refNo   = waBtn.getAttribute("data-booking-id") || "";
            const rawId   = waBtn.getAttribute("data-raw-id") || refNo;
            const phone   = waBtn.getAttribute("data-phone") || "";
            const name    = waBtn.getAttribute("data-name") || "Customer";
            let rawDate   = waBtn.getAttribute("data-date") || "";
            let rawTime   = (waBtn.getAttribute("data-time") || "").trim();
            const vehicle = waBtn.getAttribute("data-vehicle") || "";
            const fare    = waBtn.getAttribute("data-fare") || waBtn.getAttribute("data-price") || "0";
            const parking = waBtn.getAttribute("data-parking") || "0.00";
            const rawPayment = (waBtn.getAttribute("data-payment") || "").toLowerCase().trim();
            const pickup  = waBtn.getAttribute("data-pickup") || "";
            const dropoff = waBtn.getAttribute("data-dropoff") || "";
            const flight  = waBtn.getAttribute("data-flight_no") || "";
            const viaJson = waBtn.getAttribute("data-vias-json");
            const viaStr  = waBtn.getAttribute("data-via") || "";

            let formattedDate = rawDate;
            if (rawDate && !/^\d{2}\/[A-Za-z]{3}\/\d{4}$/.test(rawDate.trim())) {
                const d = new Date(rawDate.includes('T') || rawDate.includes('-') ? rawDate : rawDate.replace(/(\d{2})\/(\d{2})\/(\d{4})/, '$3-$2-$1'));
                if (!isNaN(d.getTime())) {
                    const months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
                    const day = String(d.getDate()).padStart(2, '0');
                    const month = months[d.getMonth()];
                    const year = d.getFullYear();
                    formattedDate = `${day}/${month}/${year}`;
                }
            }

            const formattedTime = formatTime24Hour(rawTime);

            let paymentDisplay = 'Pay in Car';
            if (rawPayment === 'cash' || rawPayment.includes('pay in car')) {
                paymentDisplay = 'Pay in Car';
            } else if (rawPayment === 'card' || rawPayment.includes('payment received')) {
                paymentDisplay = 'Payment Received';
            } else if (rawPayment === 'account') {
                paymentDisplay = 'Account';
            } else if (waBtn.getAttribute("data-payment")) {
                paymentDisplay = waBtn.getAttribute("data-payment");
            }

            let viasArr = [];
            if (viaJson) {
                try {
                    const parsed = JSON.parse(viaJson);
                    if (Array.isArray(parsed)) viasArr = parsed;
                } catch(err) {}
            }
            if (!viasArr.length && viaStr && viaStr !== '-' && viaStr !== 'undefined') {
                viasArr = viaStr.includes('→')
                    ? viaStr.split('→').map(s => s.trim()).filter(Boolean)
                    : [viaStr.trim()];
            }

            let viaLines = '';
            if (viasArr.length === 1) {
                const vText = typeof viasArr[0] === 'object' && viasArr[0].address ? viasArr[0].address : viasArr[0];
                viaLines = `Via 1: ${vText}\n`;
            } else if (viasArr.length > 1) {
                viaLines = viasArr.map((v, i) => `Via ${i + 1}: ${typeof v === 'object' && v.address ? v.address : v}`).join('\n') + '\n';
            }

            let message = `Dear ${name},\n\n`;
            message += `Please find booking confirmation for job reference: ${refNo}\n\n`;
            message += `Job Date: ${formattedDate}\n`;
            message += `Job Time: ${formattedTime}\n`;
            message += `Phone No: ${phone}\n`;
            message += `Pick up: ${pickup}\n`;
            if (viaLines) {
                message += viaLines;
            }
            message += `Drop off: ${dropoff}\n`;
            message += `Flight No: ${flight}\n`;
            message += `Vehicle Type: ${vehicle}\n`;
            message += `Base Fare: ${fare}\n`;
            message += `Parking: ${parking}\n`;
            message += `Payment Type: ${paymentDisplay}\n\n`;
            message += `Please let us know in case of any changes in your schedule.\n`;
            message += `To download our app, Leave a review or visit the website, please tap the link below:\n\n`;
            message += `https://linktr.ee/crowncarz\n\n`;
            message += `Kind Regards,\nCrown Carz Ltd.\nTel: +44(0)1189 47 47 47\nEmail: info@crowncarz.com\nWebsite: www.crowncarz.com`;

            document.getElementById("waBookingId").value = refNo;
            document.getElementById("waRawBookingId").value = rawId;
            document.getElementById("waRecipientPhone").value = phone;
            document.getElementById("waMessageText").value = message;

            const modalEl = document.getElementById("sendWhatsAppModal");
            if (modalEl) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
            return;
        }

        const receiptWaBtn = e.target.closest(".send-receipt-whatsapp-btn");
        if (receiptWaBtn) {
            e.preventDefault();
            const rawId = receiptWaBtn.getAttribute("data-booking-id");
            const phone = receiptWaBtn.getAttribute("data-phone") || "";
            promptAndSendReceiptViaWhatsApp(rawId, phone);
        }
    });

    document.getElementById("sendEmailNowBtn")?.addEventListener("click", function () {
        let bookingId = document.getElementById("emailBookingId").value;
        let email = document.getElementById("emailAddress").value;
        let message = document.getElementById("emailMessage").value;
        if (!email.trim()) { alert("Please enter email"); return; }
        fetch("{{ route('bookings.sendEmailDashboard') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ booking_id: bookingId, email: email, message: message })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === "success") {
                alert("Email sent successfully!");
                const modal = bootstrap.Modal.getInstance(document.getElementById("sendEmailModal"));
                if (modal) modal.hide();
            } else {
                alert(data.message || "Email failed to send.");
            }
        })
        .catch(err => {
            console.error(err);
            alert("Error sending email.");
        });
    });

    function formatTime24Hour(timeStr) {
        if (!timeStr) return '';
        let str = String(timeStr).trim();
        str = str.replace(/\s*\(\s*(12|24)\s*hour\s*clock\s*\)/gi, '').trim();

        // Check if it has AM / PM (e.g. "03:50 pm" or "3:50 PM")
        const ampmMatch = str.match(/^(\d{1,2}):(\d{2})(?::\d{2})?\s*(am|pm)$/i);
        if (ampmMatch) {
            let hours = parseInt(ampmMatch[1], 10);
            const minutes = ampmMatch[2];
            const isPM = ampmMatch[3].toLowerCase() === 'pm';
            if (isPM && hours < 12) hours += 12;
            if (!isPM && hours === 12) hours = 0;
            return `${String(hours).padStart(2, '0')}:${minutes}`;
        }

        if (str.includes('T') || str.includes(' ')) {
            const fullMatch = str.match(/(\d{1,2}):(\d{2})(?::\d{2})?\s*(am|pm)?/i);
            if (fullMatch) {
                let hours = parseInt(fullMatch[1], 10);
                const minutes = fullMatch[2];
                if (fullMatch[3]) {
                    const isPM = fullMatch[3].toLowerCase() === 'pm';
                    if (isPM && hours < 12) hours += 12;
                    if (!isPM && hours === 12) hours = 0;
                }
                return `${String(hours).padStart(2, '0')}:${minutes}`;
            }
        }

        const match = str.match(/^(\d{1,2}):(\d{2})(?::\d{2})?/);
        if (match) {
            const hours = String(parseInt(match[1], 10)).padStart(2, '0');
            const minutes = match[2];
            return `${hours}:${minutes}`;
        }

        return str;
    }

    function formatTime12Hour(timeStr) {
        return formatTime24Hour(timeStr);
    }

/* ----------------------
       WHATSAPP SEND HANDLERS
    ---------------------- */
    document.getElementById("btnSendWhatsAppNow")?.addEventListener("click", async function() {
        const rawId   = document.getElementById("waRawBookingId").value || document.getElementById("waBookingId").value;
        const phone   = document.getElementById("waRecipientPhone").value.trim();
        const message = document.getElementById("waMessageText").value.trim();

        if (!phone) { alert("Please enter a valid phone number."); return; }
        if (!message) { alert("Please enter a message to send."); return; }

        const origText = this.innerHTML;
        this.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Sending...`;
        this.disabled = true;

        try {
            const res = await fetch("{{ route('bookings.sendWhatsAppDashboard') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ booking_id: rawId, phone: phone, message: message })
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && (data.success === true || data.status === 'success')) {
                alert("✅ " + (data.message || "WhatsApp confirmation sent successfully!"));
                const modal = bootstrap.Modal.getInstance(document.getElementById("sendWhatsAppModal"));
                if (modal) modal.hide();
            } else {
                alert("❌ " + (data.message || "Failed to send WhatsApp message."));
            }
        } catch (err) {
            console.error(err);
            alert("❌ An error occurred while sending WhatsApp message.");
        } finally {
            this.innerHTML = origText;
            this.disabled = false;
        }
    });

    document.getElementById("btnSendWhatsAppReceiptModal")?.addEventListener("click", async function() {
        const rawId = document.getElementById("waRawBookingId").value || document.getElementById("waBookingId").value;
        const phone = document.getElementById("waRecipientPhone").value.trim();
        if (!phone) { alert("Please enter a valid WhatsApp phone number."); return; }
        if (!rawId) { alert("Invalid booking ID for receipt."); return; }
        await sendReceiptViaWhatsApp(rawId, phone, this);
    });

    async function promptAndSendReceiptViaWhatsApp(bookingId, defaultPhone = '') {
        let targetPhone = '';
        if (typeof Swal !== 'undefined') {
            const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
            const res = await Swal.fire({
                title: 'Send PDF Receipt via WhatsApp',
                input: 'text',
                inputLabel: 'Recipient WhatsApp Phone Number',
                inputValue: defaultPhone || '',
                inputPlaceholder: '+447123456789',
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-whatsapp me-1"></i> Send PDF Receipt',
                confirmButtonColor: '#128C7E',
                background: isDark ? '#111827' : '#ffffff',
                color: isDark ? '#f8fafc' : '#1e293b',
                inputValidator: (value) => {
                    if (!value || !value.trim()) return 'Please enter a valid phone number!';
                }
            });
            if (!res.isConfirmed || !res.value) return;
            targetPhone = res.value.trim();
        } else {
            targetPhone = prompt("Enter recipient WhatsApp phone number for PDF Receipt:", defaultPhone || "");
            if (!targetPhone || !targetPhone.trim()) return;
            targetPhone = targetPhone.trim();
        }
        await sendReceiptViaWhatsApp(bookingId, targetPhone);
    }

    async function sendReceiptViaWhatsApp(bookingId, targetPhone, triggerBtn = null) {
        if (!bookingId || !targetPhone) return;

        let origText = '';
        if (triggerBtn) {
            origText = triggerBtn.innerHTML;
            triggerBtn.disabled = true;
            triggerBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Generating PDF...';
        }

        try {
            const url = `{{ url('/booking') }}/${encodeURIComponent(bookingId)}/send-receipt-whatsapp`;
            const res = await fetch(url, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ phone: targetPhone })
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && (data.success === true || data.status === 'success')) {
                alert("✅ " + (data.message || "PDF Receipt sent successfully via WhatsApp!"));
                const modalEl = document.getElementById("sendWhatsAppModal");
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();
            } else {
                alert("❌ " + (data.message || "Failed to send PDF receipt."));
            }
        } catch (err) {
            console.error(err);
            alert("❌ Error sending PDF receipt on WhatsApp.");
        } finally {
            if (triggerBtn) {
                triggerBtn.disabled = false;
                triggerBtn.innerHTML = origText;
            }
        }
    }
</script>

<!-- 🚗 Change Driver Modal (Completed Jobs) -->
<div class="modal fade" id="changeDriverModal" tabindex="-1" aria-labelledby="changeDriverLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h6 class="modal-title" id="changeDriverLabel"><i class="bi bi-person-gear me-2"></i>Change Assigned Driver</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="changeDriverForm">
            @csrf
            <input type="hidden" name="booking_id" id="changeBookingId">
            
            <div class="alert alert-light border py-2 px-3 mb-3 d-flex align-items-center justify-content-between" style="font-size: 0.85rem;">
                <div>
                    <span class="text-muted small d-block">Booking Reference:</span>
                    <strong id="changeBookingRefDisplay" class="text-dark">-</strong>
                </div>
                <div class="text-end">
                    <span class="text-muted small d-block">Current Driver:</span>
                    <span id="changeCurrentDriverName" class="badge bg-secondary">-</span>
                </div>
            </div>

            <div class="mb-3">
                <label for="changeDriverSelect" class="form-label fw-bold">Select New Driver</label>
                <select class="form-select" id="changeDriverSelect" name="driver_id" required>
                    <option value="" selected disabled>-- Choose Driver --</option>
                    @foreach($drivers as $driver)
                        <option value="{{ $driver['id'] }}">
                            {{ !empty($driver['call_sign']) ? '[' . $driver['call_sign'] . '] ' : '' }}{{ $driver['name'] ?? 'Unnamed Driver' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="changeNotifyDriver" name="notify_driver" value="1">
                <label class="form-check-label small text-muted" for="changeNotifyDriver">
                    Send SMS notification to new driver (optional for completed jobs)
                </label>
            </div>

            <div class="text-end d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="changeDriverSubmitBtn">
                    <i class="bi bi-check2-circle me-1"></i> Update Driver
                </button>
            </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
    // 🚗 Change Driver Modal Logic (Completed Jobs)
    window.openChangeDriverModal = function (btn) {
        if (!btn) return;
        const bookingId = btn.getAttribute('data-booking-id') || '';
        const bookingRef = btn.getAttribute('data-booking-ref') || bookingId || '-';
        const driverId = btn.getAttribute('data-driver-id') || '';
        const driverName = btn.getAttribute('data-driver-name') || 'Not Assigned';

        const changeBookingIdField = document.getElementById('changeBookingId');
        const changeBookingRefDisplay = document.getElementById('changeBookingRefDisplay');
        const changeCurrentDriverName = document.getElementById('changeCurrentDriverName');
        const changeDriverSelect = document.getElementById('changeDriverSelect');

        if (changeBookingIdField) changeBookingIdField.value = bookingId;
        if (changeBookingRefDisplay) changeBookingRefDisplay.innerText = bookingRef;
        if (changeCurrentDriverName) changeCurrentDriverName.innerText = driverName;

        if (changeDriverSelect) {
            changeDriverSelect.value = '';
            if (driverId) {
                changeDriverSelect.value = driverId;
            }
            // If value not matched by id and driverName is provided, attempt text match
            if (!changeDriverSelect.value && driverName && driverName !== 'Not Assigned') {
                const normName = driverName.toLowerCase().trim();
                for (let i = 0; i < changeDriverSelect.options.length; i++) {
                    const optText = changeDriverSelect.options[i].text.toLowerCase();
                    if (optText.includes(normName)) {
                        changeDriverSelect.selectedIndex = i;
                        break;
                    }
                }
            }
        }

        const modalEl = document.getElementById('changeDriverModal');
        if (modalEl) {
            try {
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    let modal = null;
                    if (typeof bootstrap.Modal.getInstance === 'function') {
                        modal = bootstrap.Modal.getInstance(modalEl);
                    }
                    if (!modal) {
                        modal = new bootstrap.Modal(modalEl);
                    }
                    modal.show();
                } else if (window.jQuery && typeof window.jQuery(modalEl).modal === 'function') {
                    window.jQuery(modalEl).modal('show');
                }
            } catch (err) {
                console.error('Modal open error:', err);
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
            }
        }
    };

    // Global click listener for .change-driver-btn
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.change-driver-btn');
        if (btn) {
            e.preventDefault();
            window.openChangeDriverModal(btn);
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const changeModalEl = document.getElementById('changeDriverModal');
        const changeDriverForm = document.getElementById('changeDriverForm');

        if (changeDriverForm) {
            changeDriverForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                const submitBtn = document.getElementById('changeDriverSubmitBtn');
                const origText = submitBtn ? submitBtn.innerHTML : 'Update Driver';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Updating...';
                }

                try {
                    const response = await fetch("{{ route('booking.changeDriver') }}", {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new FormData(changeDriverForm)
                    });

                    const data = await response.json().catch(() => null);

                    if (response.ok && data?.success) {
                        alert('✅ ' + (data.message || 'Driver updated successfully!'));
                        try {
                            const modal = bootstrap.Modal.getInstance(changeModalEl);
                            if (modal) modal.hide();
                        } catch(e) {}
                        window.location.reload();
                    } else {
                        alert('❌ ' + (data?.error || data?.message || 'Failed to update driver.'));
                    }
                } catch (err) {
                    console.error('Driver update error:', err);
                    alert('❌ Network error while updating driver.');
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origText;
                    }
                }
            });
        }
    });
</script>
@endsection