@extends('layouts.app')
<style>
.via-container .via-field {
  position: relative;
  margin-bottom: 0.6rem;
  width: 100%;
}
.via-container input[type="text"] {
  width: 100%;
  padding: 0.65rem 0.9rem;
  padding-right: 3.5rem; /* Space for overlay button */
  border: 1px solid #ced4da;
  border-radius: 0.6rem;
}
.via-container .remove-via {
  position: absolute;
  top: 50%;
  right: 0.75rem;
  transform: translateY(-50%);
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  border: 1px solid #dc3545;
  background-color: white;
  color: #dc3545;
  transition: all 0.2s ease;
  font-size: 0.75rem;
}
.via-container .remove-via:hover {
  background-color: #dc3545;
  color: white;
}
/* Responsive adjustments */
@media (max-width: 991.98px) {
  .container-fluid {
    padding-left: 1rem !important;
    padding-right: 1rem !important;
  }
 
  .card-body {
    padding: 1.5rem !important;
  }
 
  #routeMap {
    height: 300px !important;
  }
 
  .row.g-4 > .col-lg-6 {
    padding-bottom: 1.5rem;
  }
}
@media (max-width: 575.98px) {
  .form-control,
  .form-select {
    font-size: 0.875rem;
    padding: 0.5rem 0.75rem;
  }
 
  .mb-3 {
    margin-bottom: 0.75rem !important;
  }
 
  #routeMap {
    height: 250px !important;
  }
 
  .input-group .input-group-text {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
  }
 
  .btn {
    padding: 0.375rem 0.75rem;
    font-size: 0.875rem;
  }
 
  .card-header {
    padding: 0.75rem 1rem !important;
  }
 
  h5 {
    font-size: 1.1rem;
  }
}
#parking {
  transition: background-color 0.3s ease, box-shadow 0.3s ease;
}
/* ✨ Slide Animation for Swap ✨ */
@keyframes slideLeft {
  0% { transform: translateX(0); opacity: 1; }
  50% { transform: translateX(-40px); opacity: 0.6; }
  100% { transform: translateX(0); opacity: 1; }
}
@keyframes slideRight {
  0% { transform: translateX(0); opacity: 1; }
  50% { transform: translateX(40px); opacity: 0.6; }
  100% { transform: translateX(0); opacity: 1; }
}

.slide-left {
  animation: slideLeft 0.25s ease-in-out;
}
.slide-right {
  animation: slideRight 0.25s ease-in-out;
}

</style>
<meta name="csrf-token" content="{{ csrf_token() }}">
@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@include('partials.calendar_styles')
<div class="container-fluid mt-3 px-2 px-md-3">
    <div class="mb-3">
  <!--<h6 class="fw-bold mb-2">Actions</h6>-->
  <div class="d-flex flex-wrap gap-2">
    <button type="button" class="btn btn-outline-primary btn-sm" id="btn-driver-sms">Driver SMS</button>
<button type="button" class="btn btn-outline-secondary btn-sm" id="btn-confirm-sms">Confirm SMS</button>
<button type="button" class="btn btn-outline-info btn-sm" id="btn-onroute-sms">OnRoute SMS</button>
<button type="button" class="btn btn-outline-success btn-sm" id="btn-arrived-sms">Arrived SMS</button>
<button type="button" class="btn btn-outline-dark btn-sm" id="btn-complete-sms">Complete SMS</button>
<!--<input type="hidden" id="currentBookingId" value="-OeNX9fM-eba7JGomUmV">-->

<input type="hidden" id="currentBookingId" 
       value="{{ isset($booking) ? $booking['id'] : '' }}">
       
<input type="hidden" id="currentDriverId"
       value="{{ isset($booking) ? ($booking['driver_id'] ?? $booking['driverId'] ?? '') : '' }}">
       
<input type="hidden" id="currentDriverName" value="">
<input type="hidden" id="currentDriverPhone" value="">       

<button type="button" class="btn btn-outline-warning btn-sm" id="btn-confirmation-email">Confirmation Email</button>
<button type="button" class="btn btn-outline-danger btn-sm" id="btn-recurring-job">Re-Occurring Job</button>
<button type="button" class="btn btn-outline-secondary btn-sm" id="btn-return-job">Return Job</button>
<button type="button" class="btn btn-outline-success btn-sm" id="btn-send-receipt">Send Receipt Email</button>
@if(isset($booking))
    <button type="button" class="btn btn-outline-primary btn-sm" id="btn-payment">
        Payment
    </button>
@endif
    <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#smsLoginModal">
    Configure SMS API
</button>
<button type="button"
        class="btn btn-outline-primary btn-sm"
        id="btn-previous-bookings"
        data-bs-toggle="modal"
        data-bs-target="#previousBookingsModal">
    View Prev Bookings
</button>


  </div>
</div>
  <div class="card shadow-sm border-0 rounded-4 mx-auto">
    <div class="card-header rounded-top-4 bg-warning bg-opacity-25 px-3 py-2.5 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div class="d-flex align-items-center flex-wrap gap-2">
        <h6 class="mb-0 text-dark fw-bold" style="font-size: 1.05rem;">
          <i class="bi bi-pencil-square me-1 text-primary"></i>{{ isset($booking) ? 'Edit Booking' : 'Create Booking' }}
        </h6>
        @if(isset($booking) && !empty($booking['ref_no']))
          <span class="badge bg-dark text-white font-monospace px-2.5 py-1.5 shadow-sm" style="font-size: 0.85rem; letter-spacing: 0.5px;">
            <i class="bi bi-hash me-0.5"></i>REF: {{ $booking['ref_no'] }}
          </span>
        @endif
        @if(isset($booking) && !empty($booking['status']))
          @php
            $statusBadges = [
              'pending'       => 'bg-warning text-dark',
              'accepted'      => 'bg-info text-dark',
              'declined'      => 'bg-danger text-white',
              'onroute'       => 'bg-primary text-white',
              'arrived'       => 'bg-success text-white',
              'pickedup'      => 'bg-success text-white',
              'completed'     => 'bg-primary text-white',
              'job_cancelled' => 'bg-danger text-white',
              'no_show'       => 'bg-secondary text-white',
            ];
            $curStatus = strtolower($booking['status'] ?? 'pending');
            $statusBadgeClass = $statusBadges[$curStatus] ?? 'bg-secondary text-white';
          @endphp
          <span class="badge {{ $statusBadgeClass }} px-2 py-1 text-capitalize" style="font-size: 0.78rem;">
            {{ str_replace('_', ' ', $curStatus) }}
          </span>
        @endif
      </div>
      @if(isset($booking))
        @php
          $bCreatedAt = $booking['created_at'] ?? ($booking['createdAt'] ?? ($booking['created_date'] ?? null));
          $bCreatedFormatted = null;
          if (!empty($bCreatedAt)) {
            try {
              $bCreatedFormatted = \Carbon\Carbon::parse($bCreatedAt)->format('d M Y, H:i');
            } catch (\Throwable $e) {
              $bCreatedFormatted = $bCreatedAt;
            }
          }
        @endphp
        @if($bCreatedFormatted)
          <div class="text-muted d-flex align-items-center" style="font-size: 0.85rem;">
            <i class="bi bi-clock-history me-1 text-secondary"></i>
            <span>Created: <strong class="text-dark">{{ $bCreatedFormatted }}</strong></span>
          </div>
        @endif
      @endif
    </div>
    <div class="card-body p-2 p-md-4">
      <div class="row g-3 g-md-4" style="zoom:70%">
        <div class="col-12 col-lg-7">
          <form id="booking-form" action="{{ isset($booking) ? route('booking.update', $booking['id']) : route('booking.store') }}" method="POST">
            @csrf
            @if(isset($booking))
              @method('POST')
            @endif
            <!--<div class="row">-->
            <!--<div class="mb-2 mb-md-3 col-md-4">-->
            <!--  <label class="form-label  fs-6 fs-md-6">Passenger Name</label>-->
            <!--  <input type="text" name="passenger_name" class="form-control rounded-3 shadow-sm" value="{{ old('passenger_name', $booking->passenger->name ?? '') }}" required>-->
            <!--</div>-->
           
            <!--<div class="mb-2 mb-md-3 col-md-4">-->
            <!--  <label class="form-label  fs-6 fs-md-6">Phone No</label>-->
            <!--  <input type="text" name="phone_no" class="form-control rounded-3 shadow-sm" value="{{ old('phone_no', $booking->phone_no ?? '') }}" required>-->
            <!--</div>-->
           
            <!--<div class="mb-2 mb-md-3 col-md-4">-->
            <!--  <label class="form-label  fs-6 fs-md-6">Flight No (Optional)</label>-->
            <!--  <input type="text" name="flight_no" class="form-control rounded-3 shadow-sm" value="{{ old('flight_no', $booking->flight_no ?? '') }}">-->
            <!--</div>-->
            <!--</div>-->
            <input type="text"
               id="ref_no"
               name="ref_no"
               class="form-control" value="{{ old('ref_no', $booking['ref_no'] ?? '') }}" hidden>
            <div class="row">
  <!--<div class="mb-2 mb-md-3 col-md-4">-->
  <!--  <label class="form-label fs-6 fs-md-6">Passenger Name</label>-->
  <!--  <input type="text" name="passenger_name" class="form-control rounded-3 shadow-sm"-->
  <!--         value="{{ old('passenger_name', $booking['passenger_name'] ?? '') }}" required>-->
  <!--</div>-->
  <div class="mb-2 mb-md-3 col-md-4 position-relative">
        <label class="form-label">Passenger Name</label>
        <input type="text"
               id="passenger_name"
               name="passenger_name"
               class="form-control"
               autocomplete="off"
               value="{{ old('passenger_name', $booking['passenger_name'] ?? '') }}"
               required>

        <div id="customerDropdown"
             class="list-group position-absolute w-100"
             style="z-index:1000; display:none;"></div>
    </div>

  <div class="mb-2 mb-md-3 col-md-4">
    <label class="form-label fs-6 fs-md-6">Phone No</label>
    <input type="text" name="phone_no" class="form-control rounded-3 shadow-sm"
           value="{{ old('phone_no', $booking['phone_no'] ?? '') }}" required>
  </div>

  {{-- ✅ New Email Field --}}
  <div class="mb-2 mb-md-3 col-md-4">
    <label class="form-label fs-6 fs-md-6">Email</label>
    <input type="email" name="email" class="form-control rounded-3 shadow-sm"
           value="{{ old('email', $booking['email'] ?? '') }}" required>
  </div>
</div>
           
           
       
           
           
             
               <!-- Pickup -->
<!--<div class="mb-3">-->
<!--  <label class="form-label  fs-6">Pickup Type</label>-->
<!--  <div class="d-flex flex-wrap gap-3 mb-2">-->
<!--    <label><input type="radio" name="pickup_type" value="airports" class="me-1" checked> Airport</label>-->
<!--    <label><input type="radio" name="pickup_type" value="stations" class="me-1"> Station</label>-->
<!--    <label><input type="radio" name="pickup_type" value="ports" class="me-1"> Port</label>-->
<!--  </div>-->
<!--  <div class="row g-2">-->
<!--    <div class="col-12 col-md-6">-->
<!--      <select id="pickup_options" class="form-select rounded-3 shadow-sm d-none">-->
<!--        <option value="">-- Select Pickup Location --</option>-->
<!--      </select>-->
<!--    </div>-->
<!--    <div class="col-12 col-md-6">-->
<!--      <input type="text" id="pickup_address" name="pickup_address" class="form-control rounded-3 shadow-sm"-->
<!--             placeholder="Type address or postcode" autocomplete="off" required>-->
<!--      <input type="hidden" id="pickup_postcode" name="pickup_postcode">-->
<!--      <input type="hidden" id="pickup_lat" name="pickup_lat">-->
<!--      <input type="hidden" id="pickup_long" name="pickup_long">-->
<!--    </div>-->
<!--  </div>-->
<!--</div>-->

<!-- ✅ Pickup Section -->
<div class="mb-3">
  <label class="form-label fs-6">Pickup</label>
  <div class="d-flex flex-wrap gap-3 mb-2">
    <label><input type="radio" name="pickup_type" value="airports" class="me-1" checked> Airport</label>
    <label><input type="radio" name="pickup_type" value="stations" class="me-1"> Station</label>
    <label><input type="radio" name="pickup_type" value="ports" class="me-1"> Port</label>
  </div>

  <div class="position-relative">
    <input list="pickup_list" id="pickup_address" name="pickup_address"
           class="form-control rounded-3 shadow-sm"
           placeholder="Type address or select from list" value="{{ old('pickup_address', $booking['pickup_address'] ?? '') }}" autocomplete="off" required>
    <datalist id="pickup_list"></datalist>
    <input type="hidden" id="pickup_postcode" name="pickup_postcode">
    <input type="hidden" id="pickup_lat" name="pickup_lat">
    <input type="hidden" id="pickup_long" name="pickup_long">
    <input type="hidden" id="pickup_address_id" name="pickup_address_id" value="">
  </div>
</div>
             
<!--<div class="text-center my-3">-->
<!--  <button type="button" id="swap-btn" class="btn btn-outline-primary rounded-pill px-4 py-1">-->
<!--    <i class="bi bi-arrow-left-right me-1"></i> Swap Pickup & Dropoff-->
<!--  </button>-->
<!--</div>-->

             
           
           
            {{-- ✅ Dynamic Via Addresses --}}
            @php
                $existingVias = old('via_addresses', $booking['via_addresses'] ?? ($booking['vias'] ?? []));
                if (!is_array($existingVias)) {
                    $existingVias = !empty($existingVias) ? [$existingVias] : [];
                }
                $existingVias = array_values(array_filter($existingVias));
            @endphp
            <div class="mb-2 mb-md-3">
              <div class="d-flex justify-content-between align-items-center mb-1 mb-md-2">
                <label class=" fs-6 fs-md-6">Via Address (Optional)</label>
                <div>
                  <button type="button" id="swap-btn" class="btn btn-outline-primary rounded-pill px-4 py-1">
                    <i class="bi bi-arrow-left-right me-1"></i> Swap Pickup & Dropoff
                  </button>
           
                  <button type="button" id="add-via" class="btn btn-outline-success btn-sm rounded-pill px-2">
                    <i class="bi bi-plus-circle"></i> Add Via
                  </button>
                </div>
              </div>
              <div id="via-container" class="via-container">
                @foreach($existingVias as $index => $via)
                    <div class="via-field">
                        <div class="position-relative">
                            <input type="text"
                                   name="via_addresses[]"
                                   id="via_{{ $index }}"
                                   class="form-control"
                                   placeholder="Type your address or postcode"
                                   value="{{ $via ?? '' }}"
                                   autocomplete="off">

                            <button type="button" class="remove-via" title="Remove">
                                <i class="bi bi-x"></i>
                            </button>
                        </div>

                        <input type="hidden" id="via_{{ $index }}_postcode" name="via_{{ $index }}_postcode">
                        <input type="hidden" id="via_{{ $index }}_lat" name="via_{{ $index }}_lat">
                        <input type="hidden" id="via_{{ $index }}_long" name="via_{{ $index }}_long">
                    </div>
                @endforeach
              </div>
            </div>
           
       
           
            <!-- ✅ Dropoff Section -->
<div class="mb-3">
  <label class="form-label fs-6">Dropoff</label>
  <div class="d-flex flex-wrap gap-3 mb-2">
    <label><input type="radio" name="dropoff_type" value="airports" class="me-1" checked> Airport</label>
    <label><input type="radio" name="dropoff_type" value="stations" class="me-1"> Station</label>
    <label><input type="radio" name="dropoff_type" value="ports" class="me-1"> Port</label>
  </div>

  <div class="position-relative">
    <input list="dropoff_list" id="dropoff_address" name="dropoff_address"
           class="form-control rounded-3 shadow-sm"
           placeholder="Type address or select from list" value="{{ old('dropoff_address', $booking['dropoff_address'] ?? '') }}" autocomplete="off" required>
    <datalist id="dropoff_list"></datalist>
    <input type="hidden" id="dropoff_postcode" name="dropoff_postcode">
    <input type="hidden" id="drop_lat" name="drop_lat">
    <input type="hidden" id="drop_long" name="drop_long">
     <input type="hidden" id="dropoff_address_id" name="dropoff_address_id" value="">
  </div>
</div>
 <!-- Dropoff -->
<!--<div class="mb-3">-->
<!--  <label class="form-label  fs-6">Dropoff Type</label>-->
<!--  <div class="d-flex flex-wrap gap-3 mb-2">-->
<!--    <label><input type="radio" name="dropoff_type" value="airports" class="me-1" checked> Airport</label>-->
<!--    <label><input type="radio" name="dropoff_type" value="stations" class="me-1"> Station</label>-->
<!--    <label><input type="radio" name="dropoff_type" value="ports" class="me-1"> Port</label>-->
<!--  </div>-->
<!--  <div class="row g-2">-->
<!--    <div class="col-12 col-md-6">-->
<!--      <select id="dropoff_options" class="form-select rounded-3 shadow-sm d-none">-->
<!--        <option value="">-- Select Dropoff Location --</option>-->
<!--      </select>-->
<!--    </div>-->
<!--    <div class="col-12 col-md-6">-->
<!--      <input type="text" id="dropoff_address" name="dropoff_address" class="form-control rounded-3 shadow-sm"-->
<!--             placeholder="Type address or postcode" autocomplete="off" required>-->
<!--      <input type="hidden" id="dropoff_postcode" name="dropoff_postcode">-->
<!--      <input type="hidden" id="drop_lat" name="drop_lat">-->
<!--      <input type="hidden" id="drop_long" name="drop_long">-->
<!--    </div>-->
<!--  </div>-->
<!--</div>-->
            @php
              $defaultDate = now('Europe/London')->format('Y-m-d');
              $defaultTime = now('Europe/London')->format('H:i');
            @endphp
            @php
    $pickupDate = isset($booking['pickup_time']) 
        ? \Carbon\Carbon::parse($booking['pickup_time'])->timezone('Europe/London')->format('Y-m-d') 
        : now('Europe/London')->format('Y-m-d');
    $pickupTime = isset($booking['pickup_time']) 
        ? \Carbon\Carbon::parse($booking['pickup_time'])->timezone('Europe/London')->format('H:i') 
        : now('Europe/London')->format('H:i');
@endphp
            <div class="row g-2 g-md-3">
              <div class="col-12 col-md-2 mb-2 mb-md-3">
                <label for="pickup_date" class="form-label fs-6 fs-md-6">Pickup Date</label>
                <input type="date" name="pickup_date" id="pickup_date" class="form-control rounded-3 shadow-sm"
                       value="{{ old('pickup_date', $pickupDate) }}" required>
              </div>
              <div class="col-12 col-md-2 mb-2 mb-md-3">
                <label class="form-label fs-6 fs-md-6">Pickup Time</label>
                <input type="time" name="pickup_time" id="pickup_time" class="form-control rounded-3 shadow-sm"
                       value="{{ old('pickup_time', $pickupTime) }}" required>
              </div>

              <div class="col-12 col-md-2 mb-2 mb-md-3">
                <label class="form-label fs-6 fs-md-6">Flight No (Optional)</label>
                <input type="text" name="flight_no" class="form-control rounded-3 shadow-sm" id="flight_no"
                       value="{{ old('flight_no', $booking['flight_no'] ?? '') }}">
              </div>
              <div class="col-12 col-md-2 mb-2 mb-md-3">
                <label class="form-label fs-6 fs-md-6">Payment Type</label>
                <select name="payment_type" id="payment_type" class="form-select rounded-3 shadow-sm" required>
                    <option value="cash" {{ (old('payment_type', $booking['payment_type'] ?? '') == 'cash') ? 'selected' : '' }}>Cash</option>
                    <option value="card" {{ (old('payment_type', $booking['payment_type'] ?? '') == 'card') ? 'selected' : '' }}>Card</option>
                    <option value="account" {{ (old('payment_type', $booking['payment_type'] ?? '') == 'account') ? 'selected' : '' }}>Account</option>
                </select>
              </div>
              @php
                // Fixed dropdown options in correct order
                $fixedVehicles = [
                    ['make' => 'Saloon', 'id' => 1],
                    ['make' => 'Estate', 'id' => 2],
                    ['make' => 'MPV', 'id' => 3],
                    ['make' => '8 Seater', 'id' => 4],
                    ['make' => 'Executive', 'id' => 5],
                ];
                
                // Default = Saloon (ID = 1)
                $defaultVehicleId = 1;

                // Keep old selection logic as it is
                $selectedVehicleId = old('vehicle_id', $booking['vehicle_id'] ?? $defaultVehicleId);
              @endphp

              <div class="col-12 col-md-2 mb-2 mb-md-3">
                <label class="form-label fs-6 fs-md-6">Vehicle</label>
                <input type="hidden" name="vehicle_make" id="vehicle_make">
                <select name="vehicle_id" id="vehicle_id" class="form-select rounded-3 shadow-sm">
                    <option value="">-- Select Vehicle --</option>
                    @foreach($fixedVehicles as $vehicle)
                        <option data-make="{{ $vehicle['make'] }}" value="{{ $vehicle['id'] }}"
                            {{ $selectedVehicleId == $vehicle['id'] ? 'selected' : '' }}>
                            {{ $vehicle['make'] }}
                        </option>
                    @endforeach
                </select>
              </div>

              <div class="col-12 col-md-2 mb-2 mb-md-3">
                <label class="form-label fs-6 fs-md-6 fw-semibold text-primary">Assigned Driver</label>
                @php
                  $selectedDriverId = old('driver_id', $booking['driver_id'] ?? ($booking['driverId'] ?? ''));
                @endphp
                <select name="driver_id" id="driver_id_select" class="form-select rounded-3 shadow-sm" onchange="const dHid=document.getElementById('currentDriverId'); if(dHid) dHid.value=this.value;">
                    <option value="">-- Unassigned --</option>
                    @foreach($drivers as $d)
                        @php
                            $dId = is_array($d) ? ($d['id'] ?? '') : ($d->id ?? '');
                            $dName = is_array($d) ? ($d['name'] ?? '') : ($d->name ?? '');
                            $dCall = is_array($d) ? ($d['call_sign'] ?? '') : ($d->call_sign ?? '');
                        @endphp
                        <option value="{{ $dId }}" {{ (string)$selectedDriverId === (string)$dId ? 'selected' : '' }}>
                            {{ !empty($dCall) ? '[' . $dCall . '] ' : '' }}{{ $dName }}
                        </option>
                    @endforeach
                </select>
              </div>
            </div>
           
           
            <!--<div class="row g-2 g-md-3">-->
            <!--  <div class="col-12 col-md-3 mb-2 mb-md-3">-->
            <!--    <label class="form-label  fs-6 fs-md-6">Payment Type</label>-->
            <!--    <select name="payment_type" class="form-select rounded-3 shadow-sm" required>-->
            <!--      <option value="cash" {{ (old('payment_type', $booking['payment_type'] ?? '') == 'cash') ? 'selected' : '' }}>Cash</option>-->
            <!--      <option value="card" {{ (old('payment_type', $booking['payment_type'] ?? '') == 'card') ? 'selected' : '' }}>Card</option>-->
            <!--      <option value="account" {{ (old('payment_type', $booking['payment_type'] ?? '') == 'account') ? 'selected' : '' }}>Account</option>-->
            <!--    </select>-->
            <!--  </div>-->
            
            {{-- Payment Type and Account Selection --}}
    <div class="row g-2 g-md-3">
<!--        <div class="col-12 col-md-3 mb-2 mb-md-3">-->
<!--            <label class="form-label fs-6 fs-md-6">Payment Type</label>-->
<!--            <select name="payment_type" id="payment_type" class="form-select rounded-3 shadow-sm" required>-->
<!--                <option value="cash" {{ (old('payment_type', $booking['payment_type'] ?? '') == 'cash') ? 'selected' : '' }}>Cash</option>-->
<!--                <option value="card" {{ (old('payment_type', $booking['payment_type'] ?? '') == 'card') ? 'selected' : '' }}>Card</option>-->
<!--                <option value="account" {{ (old('payment_type', $booking['payment_type'] ?? '') == 'account') ? 'selected' : '' }}>Account</option>-->
<!--            </select>-->
<!--        </div>-->

        
             
              
              
              
              
<!--              @php-->
<!--    // Fixed dropdown options in correct order-->
<!--    $fixedVehicles = [-->
<!--        ['make' => 'Saloon', 'id' => 1],-->
<!--        ['make' => 'Estate', 'id' => 2],-->
<!--        ['make' => 'MPV', 'id' => 3],-->
<!--        ['make' => '8 Seater', 'id' => 4],-->
<!--        ['make' => 'Executive', 'id' => 5],-->
<!--    ];-->
    
<!--    // Default = Saloon (ID = 1)-->
<!--    $defaultVehicleId = 1;-->

<!--    // Keep old selection logic as it is-->
<!--    $selectedVehicleId = old('vehicle_id', $booking['vehicle_id'] ?? $defaultVehicleId);-->
<!--@endphp-->


<!--<div class="col-12 col-md-3 mb-2 mb-md-3">-->
<!--  <label class="form-label fs-6 fs-md-6">Vehicle</label>-->
<!--  <input type="hidden" name="vehicle_make" id="vehicle_make">-->
<!--<select name="vehicle_id" class="form-select rounded-3 shadow-sm">-->
<!--    <option value="">-- Select Vehicle --</option>-->

<!--    @foreach($fixedVehicles as $vehicle)-->
<!--        <option data-make="{{ $vehicle['make'] }}" value="{{ $vehicle['id'] }}"-->
<!--            {{ $selectedVehicleId == $vehicle['id'] ? 'selected' : '' }}>-->
<!--            {{ $vehicle['make'] }}-->
<!--        </option>-->
<!--    @endforeach-->
<!--</select>-->

<!--</div>-->
@php
    $savedFare = old('fare', $booking['fare'] ?? '');
    if ($savedFare === '' && isset($booking['price'])) {
        $calcFare = (float)$booking['price'] - (float)($booking['parking'] ?? 0) - (float)($booking['extra'] ?? 0) - (float)($booking['waiting_fee'] ?? 0);
        $savedFare = $calcFare > 0 ? $calcFare : $booking['price'];
    }
@endphp
<div id="pricing-status-pill" class="col-12 mb-2 d-none">
  <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-warning bg-opacity-10 text-dark border border-warning border-opacity-50 shadow-sm" style="font-size: 0.85rem; font-weight: 500;">
    <div class="spinner-border spinner-border-sm text-warning" role="status"></div>
    <span>Calculating fare & mileage, please wait...</span>
  </div>
</div>
<div class="col-12 col-md-2 mb-2 mb-md-3">
    <label class="form-label fs-6 fs-md-6">Fare (£)</label>
    <input type="number" name="fare" id="fare"
           class="form-control rounded-3 shadow-sm"
           value="{{ $savedFare }}" step="0.01">
  </div>
  {{-- ✅ Location Charges (Pickup Fee + Dropoff Fee combined) --}}
  <div class="col-12 col-md-2 mb-2 mb-md-3">
    <label class="form-label fs-6 fs-md-6">Parking (£)</label>
    <input type="number" name="parking" id="parking"
           class="form-control rounded-3 shadow-sm bg-light"
           value="{{ old('parking', $booking['parking'] ?? '0') }}" step="0.01">
  </div>
  <div class="col-12 col-md-2 mb-2 mb-md-3">
    <label class="form-label fs-6 fs-md-6">Extra (£)</label>
    <input type="number" name="extra" id="extra"
           class="form-control rounded-3 shadow-sm" value="{{ old('extra', $booking['extra'] ?? '0') }}" min="0" step="0.01">
  </div>
  <div class="col-12 col-md-2 mb-2 mb-md-3">
    <label class="form-label fs-6 fs-md-6">Waiting Fee (£)</label>
    <input type="number" name="waiting_fee" id="waiting_fee"
           class="form-control rounded-3 shadow-sm" value="{{ old('waiting_fee', $booking['waiting_fee'] ?? '0') }}" min="0" step="0.01">
  </div>
              
              
              <div class="col-12 col-md-2 mb-2 mb-md-3">
                <label class="form-label  fs-6 fs-md-6">Total Price (£)</label>
                <div class="input-group">
                    <input
  type="number"
  name="price"
  id="price"
  class="form-control rounded-start-3 shadow-sm bg-light"
  value="{{ old('price', $booking['price'] ?? '') }}"
  readonly
>

                    <span class="input-group-text rounded-end-3" id="price-loader-container" style="display: none; background-color: #f8f9fa;">
                         <div id="price-loader" class="spinner-border spinner-border-sm text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </span>
                </div>
              </div>
              <div class="col-12 col-md-2 mb-2 mb-md-3">
                <label for="mileage" class="form-label  text-dark fs-6 fs-md-6">
                  <i class="bi bi-speedometer2 me-2 text-secondary"></i> Mileage
                </label>
                <div class="input-group">
                  <span class="input-group-text bg-warning bg-opacity-25 text-dark fw-bold rounded-start-3">M</span>
                  <input type="number" name="mileage" id="mileage" class="form-control rounded-end-3 shadow-sm" value="" readonly style="background-color: #f8f9fa; border: 1px solid #dee2e6;">
                </div>
               
              </div>
            </div>
           
<!--<div class="row g-2 g-md-3">-->
<!--  {{-- ✅ Fare (was Price) --}}-->
<!--  <div class="col-6 col-md-3 mb-2 mb-md-3">-->
<!--    <label class="form-label  fs-6 fs-md-6">Fare (£)</label>-->
<!--    <input type="number" name="fare" id="fare"-->
<!--           class="form-control rounded-3 shadow-sm"-->
<!--           value="{{ old('fare', $booking->price ?? '') }}" step="0.01">-->
<!--  </div>-->
<!--  {{-- ✅ Location Charges (Pickup Fee + Dropoff Fee combined, readonly) --}}-->
<!--  <div class="col-6 col-md-3 mb-2 mb-md-3">-->
<!--    <label class="form-label  fs-6 fs-md-6">Parking (£)</label>-->
<!--    <input type="number" name="parking" id="parking"-->
<!--           class="form-control rounded-3 shadow-sm bg-light "-->
<!--           value="0" step="0.01">-->
<!--  </div>-->
<!--  <div class="col-6 col-md-3 mb-2 mb-md-3">-->
<!--    <label class="form-label  fs-6 fs-md-6">Extra (£)</label>-->
<!--    <input type="number" name="extra" id="extra"-->
<!--           class="form-control rounded-3 shadow-sm" value="0" min="0" step="0.01">-->
<!--  </div>-->
<!--  <div class="col-6 col-md-3 mb-2 mb-md-3">-->
<!--    <label class="form-label  fs-6 fs-md-6">Waiting Fee (£)</label>-->
<!--    <input type="number" name="waiting_fee" id="waiting_fee"-->
<!--           class="form-control rounded-3 shadow-sm" value="0" min="0" step="0.01">-->
<!--  </div>-->
<!--</div>-->
<!-- ✅ Job Comment Field -->
<div class="mb-3">
    <label class="form-label fs-6 fs-md-6">Job Comment (Optional)</label>
    <textarea name="job_comment" class="form-control rounded-3 shadow-sm" id="job_comment"
              rows="3" placeholder="Enter any special instructions or notes...">{{ old('job_comment', $booking['job_comment'] ?? '') }}</textarea>
</div>


           
            <button type="submit" class="btn w-100 rounded-3 py-2 fw-bold text-white mb-2 mb-md-0" style="background-color:#B87333;">
              <i class="bi bi-save me-1"></i> {{ isset($booking) ? 'Update Booking' : 'Create Booking' }}
            </button>
          
        </div>
        {{-- ✅ Map Section --}}
        <div class="col-12 col-lg-5">
          <div class="card border-0 shadow rounded-4 h-50">
            <div class="card-header rounded-top-4 px-2 py-1 px-md-3" style="background-color: #202c3f; color: white;">
              Map View
            </div>
            <div class="card-body p-0 rounded-bottom-4">
              <div id="routeMap" style="height: 400px; min-height: 250px; border-radius: 0 0 1rem 1rem;"></div>
              <hr class="my-2" style="margin-top: 1.5rem !important;">
              {{-- ✅ Child Seat Checkbox --}}
            <input type="hidden" name="child_seat" value="0">

<div class="form-check mb-md-4 mt-4">
    <input
        class="form-check-input"
        type="checkbox"
        value="1"
        id="child_seat"
        name="child_seat"
        {{ old('child_seat', $booking['child_seat'] ?? 0) == 1 ? 'checked' : '' }}
    >
    <label class="form-check-label fw-semibold fs-6 fs-md-6" for="child_seat">
        Add Child Seat (+£5)
    </label>
</div>
            {{-- Account Selection (Hidden by default) --}}
        <div class="col-12 col-md-9 mb-2 mb-md-3" id="account-select-container" style="{{ (old('payment_type', $booking['payment_type'] ?? '') == 'account') ? '' : 'display: none;' }}">
            <label class="form-label fs-6 fs-md-6">Select Account</label>
            <input type="hidden" name="account_name" id="account_name" value="{{ old('account_name', $booking['account_name'] ?? '') }}">
            <select name="account_id" id="account_id" class="form-select rounded-3 shadow-sm">
                <option value="">-- Select Account --</option>
                @if(isset($accounts) && count($accounts) > 0)
                    @php
                        $selectedAccId = (string) old('account_id', $booking['account_id'] ?? '');
                        $selectedAccName = (string) old('account_name', $booking['account_name'] ?? '');
                    @endphp
                    @foreach($accounts as $account)
                        @php
                            $accIdStr = (string) ($account['id'] ?? '');
                            $accNameStr = (string) ($account['business_name'] ?? '');
                            $isAccSelected = ($selectedAccId !== '' && $selectedAccId === $accIdStr) ||
                                             ($selectedAccId === '' && $selectedAccName !== '' && strcasecmp(trim($selectedAccName), trim($accNameStr)) === 0);
                        @endphp
                        <option value="{{ $account['id'] }}" 
                                data-name="{{ $account['business_name'] }}" 
                                data-phone="{{ $account['phone'] }}" 
                                data-email="{{ $account['email'] }}"
                                {{ $isAccSelected ? 'selected' : '' }}>
                            {{ $account['business_name'] }} - {{ $account['phone'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
              <div id="flight-details" class="p-3 bg-light rounded-3 shadow-sm mt-3" style="display:none;">
  <h6 class="fw-bold mb-3">Flight Details</h6>

  <div id="flight-info">
    <p><strong>Airline:</strong> <span id="airline">-</span></p>
    <p><strong>Flight Status:</strong> <span id="status">-</span></p>

    <hr>
    <h6 class="text-primary">Departure</h6>
    <p><strong>Airport:</strong> <span id="dep-airport">-</span></p>
    <p><strong>Terminal:</strong> <span id="dep-terminal">-</span></p>
    <p><strong>Gate:</strong> <span id="dep-gate">-</span></p>
    <p><strong>Scheduled:</strong> <span id="dep-scheduled">-</span></p>
    <p><strong>Actual:</strong> <span id="dep-actual">-</span></p>

    <hr>
    <h6 class="text-success">Arrival</h6>
    <p><strong>Airport:</strong> <span id="arr-airport">-</span></p>
    <p><strong>Terminal:</strong> <span id="arr-terminal">-</span></p>
    <p><strong>Gate:</strong> <span id="arr-gate">-</span></p>
    <p><strong>Scheduled:</strong> <span id="arr-scheduled">-</span></p>
    <p><strong>Actual:</strong> <span id="arr-actual">-</span></p>
  </div>
</div>

            
            </div>
          </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<!--Previous Bookings Modal -->
<div class="modal fade" id="previousBookingsModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Previous Bookings</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
<tr>
    <th>Ref</th>
    <th>Date</th>
    <th>Pickup</th>
    <th>Via</th>   <!-- ✅ NEW -->
    <th>Dropoff</th>
    <th>Vehicle</th>
    <th>Price</th>
    <th>PaymentType</th>
    <th>Status</th>
</tr>
</thead>

                    <tbody id="previousBookingsBody">
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                Enter phone or email to load bookings
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<div class="modal fade" id="noDriverModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="
    width: 380px;
">
    <div class="modal-content shadow-lg border-0 rounded-4">

      <!-- Header -->
      <div class="modal-header border-0 pb-0">
        <div class="d-flex align-items-center gap-3">
          <div class="icon-circle bg-warning bg-opacity-10 text-warning">
            <i class="bi bi-exclamation-triangle-fill fs-4"></i>
          </div>
          <h5 class="modal-title fw-semibold mb-0">
            Driver Required
          </h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <!-- Body -->
      <div class="modal-body pt-3 text-muted">
        <p class="mb-0">
          You can’t send an SMS without assigning a driver first.
          Please select a driver from the dashboard to continue.
        </p>
      </div>

      <!-- Footer -->
      <div class="modal-footer border-0 pt-0" style="flex-wrap: nowrap;">
        <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">
          Cancel
        </button>
        <button type="button" class="btn btn-primary px-4" id="goDashboardBtn">
          Go to Dashboard
        </button>
      </div>

    </div>
  </div>
</div>


<!-- SMS Preview Modal -->
<div class="modal fade" id="smsModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 shadow">

      <div class="modal-header bg-dark text-white rounded-top-4">
        <h6 class="modal-title">SMS Preview</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
          <!-- Recipient Input -->
<div class="mb-3">
  <!--<label for="sms_recipient" class="form-label">Recipient Number (44)</label>-->
  <label for="sms_recipient" class="form-label">Recipient Number</label>
  <input type="text" id="sms_recipient" class="form-control" placeholder="+XXXXXXXXXX" required>
  <div id="sms_recipient_error" class="text-danger small mt-1" style="display:none;">Invalid number.</div>
</div>
        <textarea id="smsMessage" class="form-control" rows="6"></textarea>
      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button class="btn btn-success" id="btn-send-whatsapp-modal"><i class="bi bi-whatsapp me-1"></i> Send WhatsApp</button>
        <button class="btn btn-primary" id="btn-send-sms-modal">Send SMS</button>
      </div>

    </div>
  </div>
</div>

<!-- Loader Modal -->
<div class="modal" id="loadingModal" tabindex="-1" aria-hidden="true"
     data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-4 border-0 shadow-sm rounded-4">
      <!--<div class="spinner-border text-warning mb-3" style="width: 3rem; height: 3rem;" role="status"></div>-->
      <img src="{{ asset('public/images/favicon.png')}}"
           alt="Loader Image"
           class="mb-3 rounded-circle border border-2 border-warning shadow-sm mx-auto d-block"
           style="width: 80px; height: 80px; object-fit: none;border: 2px solid #ffc107 !important;">
      <p class="text-secondary mb-0" id="loadingModalMessage">Please wait, this may take a few moments.</p>
    </div>
  </div>
</div>
<!-- Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      
      <div class="modal-header">
        <h5 class="modal-title">Make Payment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
          <label for="payment_amount" class="form-label">Amount (GBP)</label>
          <input type="number" id="payment_amount" class="form-control"
                 placeholder="Enter amount" min="1" step="0.01" required>
        </div>
      </div>

      <div class="modal-footer d-flex">

        <!-- SEND LINK ONLY (Email) -->
  <button type="button" id="btn-send-payment-link" class="btn btn-warning" style="font-size:14px">
    Send Link via Email
  </button>

  <!-- SEND LINK ONLY (SMS) -->
  <button type="button" id="btn-send-sms-link" class="btn btn-success"style="font-size:14px">
    Send Link via Phone
  </button>

        <!-- GO TO STRIPE CHECKOUT -->
        <button type="button" id="btn-proceed-payment" class="btn btn-primary"style="font-size:14px">
          Pay Now
        </button>

        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"style="font-size:14px">
          Cancel
        </button>
      </div>

    </div>
  </div>
</div>



<!-- Login Modal -->
<div class="modal fade" id="smsLoginModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 shadow">

      <div class="modal-header bg-primary text-white rounded-top-4">
        <h5 class="modal-title">MySMS API Login</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">

        <div class="mb-3">
          <label class="form-label">API Key</label>
          <input type="text" id="sms_api_key" class="form-control" placeholder="Enter API key">
        </div>

        <div class="mb-3">
          <label class="form-label">MSISDN</label>
          <input type="text" id="sms_msisdn" class="form-control" placeholder="00447xxxxxx">
        </div>

        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" id="sms_password" class="form-control" placeholder="••••••">
        </div>

        <div id="smsLoginMsg"></div>

      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button class="btn btn-primary" id="btnLoginSMS">Login</button>
      </div>

    </div>
  </div>
</div>

<div class="modal fade" id="recurringModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Create Recurring Booking</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label>From Date</label>
        <input type="date" id="recurring_from" class="form-control">
        <label>To Date</label>
        <input type="date" id="recurring_to" class="form-control mt-2">
      </div>
      <div class="modal-footer">
        <button class="btn btn-primary" id="btn-create-recurring">Create</button>
      </div>
    </div>
  </div>
</div>
<script>
window.IS_EDIT_MODE = @json(isset($booking));
window.userHasInteracted = false;
window.markPricingInteraction = function () {
  window.userHasInteracted = true;
};

// One shared, transition-free loader instance is used by price lookup and
// booking submission. This prevents duplicate/orphan Bootstrap backdrops.
window.getLoadingModal = function () {
  return bootstrap.Modal.getOrCreateInstance(
    document.getElementById('loadingModal'),
    { backdrop: 'static', keyboard: false }
  );
};

window.showLoadingModal = function (message) {
  const messageElement = document.getElementById('loadingModalMessage');
  if (messageElement && message) messageElement.textContent = message;
  window.getLoadingModal().show();
};

window.hideLoadingModal = function () {
  window.getLoadingModal().hide();
};

    
    document.addEventListener('DOMContentLoaded', function () {

  const form = document.getElementById('booking-form');
  const submitBtn = form.querySelector('button[type="submit"]');

  form.addEventListener('submit', function () {
    // 👇 double submit protection
    submitBtn.disabled = true;

    // 👇 show loader
    window.showLoadingModal('Creating booking, please wait...');
  });

});
document.getElementById('btn-previous-bookings').addEventListener('click', function () {

    const phone = document.querySelector('input[name="phone_no"]').value.trim();
    const email = document.querySelector('input[name="email"]').value.trim();
    const tbody = document.getElementById('previousBookingsBody');

    if (!phone && !email) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center text-danger py-4">
                    Please enter phone or email first
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = `
        <tr>
            <td colspan="8" class="text-center py-4">Loading...</td>
        </tr>
    `;

    fetch(`{{ route('bookings.previous') }}?phone=${encodeURIComponent(phone)}&email=${encodeURIComponent(email)}`)
        .then(res => res.json())
        .then(bookings => {

            tbody.innerHTML = '';

            if (!bookings.length) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            No previous bookings found
                        </td>
                    </tr>
                `;
                return;
            }

            const statusStyles = {
                pending:   'bg-warning text-dark',
                upcoming: 'bg-primary',
                completed:'bg-success',
                cancelled:'bg-danger',
                onroute:  'bg-info text-dark',
                arrived:  'bg-secondary',
            };

            bookings.forEach(b => {

                const status = (b.status || '').toLowerCase();
                const badgeClass = statusStyles[status] || 'bg-dark';

                const viaText = (b.vias && b.vias.length)
                    ? b.vias.map(v => v.address).join(' → ')
                    : '-';

                const tr = document.createElement('tr');
                tr.style.cursor = 'pointer';

                tr.innerHTML = `
                    <td><strong>${b.ref_no}</strong></td>
                    <td>${b.pickup_date} ${b.pickup_time}</td>
                    <td>${b.pickup_address}</td>
                    <td>${viaText}</td>
                    <td>${b.dropoff_address}</td>
                    <td>${b.vehicle_make}</td>
                    <td>£${parseFloat(b.price).toFixed(2)}</td>
                    <td>${b.payment_type}</td>
                    <td>
                        <span class="badge ${badgeClass} px-3 py-2 text-uppercase" style="font-size: 0.7rem">
                            ${b.status}
                        </span>
                    </td>
                `;

                // ✅ CLICK → FILL FORM
                tr.addEventListener('click', () => fillBookingForm(b));

                tbody.appendChild(tr);
            });
        });
});
</script>
<script>
function fillBookingForm(b) {

    console.log(b);

    // Basic fields
    document.querySelector('[name="passenger_name"]').value = b.passenger_name || '';
    document.querySelector('[name="email"]').value = b.email || '';
    document.querySelector('[name="phone_no"]').value = b.phone_no || '';

    document.getElementById('pickup_address').value = b.pickup_address || '';
    document.getElementById('dropoff_address').value = b.dropoff_address || '';
    
    setTimeout(() => {
    recalcFeesAndTotal();
}, 300);

    // Payment type
    document.getElementById('payment_type').value = b.payment_type || 'cash';

    // Vehicle (ID-based ✅)
    document.getElementById('vehicle_id').value = b.vehicle_id || 1;
    
    document.getElementById('flight_no').value = b.flight_no;
    
    document.getElementById('job_comment').value = b.job_comment;

    // Child seat
    document.getElementById('child_seat').checked = b.child_seat == 1;

    // Clear vias
    const viaContainer = document.getElementById('via-container');
    viaContainer.innerHTML = '';

    // Restore vias
    if (Array.isArray(b.vias) && b.vias.length) {
        b.vias.forEach(via => {

            const div = document.createElement('div');
            div.classList.add('via-field');

            div.innerHTML = `
                <div class="position-relative">
                    <input type="text"
                           name="via_addresses[]"
                           class="form-control"
                           value="${via.address ?? ''}"
                           autocomplete="off">
                    <button type="button" class="remove-via">
                        <i class="bi bi-x"></i>
                    </button>
                </div>
            `;

            div.querySelector('.remove-via').onclick = () => div.remove();
            viaContainer.appendChild(div);
        });
    }
    
    // window.calculateTotal();

    // Close modal
    bootstrap.Modal.getInstance(
        document.getElementById('previousBookingsModal')
    ).hide();
}
</script>



<script>
let debounceTimer;

const nameInput  = document.getElementById('passenger_name');
const phoneInput = document.querySelector('input[name="phone_no"]');
const emailInput = document.querySelector('input[name="email"]');
const dropdown   = document.getElementById('customerDropdown');

nameInput.addEventListener('keyup', function () {
    const query = this.value.trim();
    clearTimeout(debounceTimer);

    if (query.length < 2) {
        dropdown.style.display = 'none';
        return;
    }

    debounceTimer = setTimeout(() => {
        fetch(`{{ route('customers.search') }}?q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(customers => {
                dropdown.innerHTML = '';

                if (!customers.length) {
                    dropdown.style.display = 'none';
                    return;
                }

                customers.forEach(c => {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'list-group-item list-group-item-action';
                    item.innerHTML = `
                        <strong>${c.business_name}</strong><br>
                        <small>${c.phone} • ${c.email}</small>
                    `;

                    item.onclick = () => {
                        nameInput.value  = c.business_name;
                        phoneInput.value = c.phone;
                        emailInput.value = c.email;
                        dropdown.style.display = 'none';
                    };

                    dropdown.appendChild(item);
                });

                dropdown.style.display = 'block';
            });
    }, 300);
});

// Hide dropdown on outside click
document.addEventListener('click', function (e) {
    if (!e.target.closest('#customerDropdown') && e.target !== nameInput) {
        dropdown.style.display = 'none';
    }
});
</script>

 <script>
// flatpickr("#pickup_time", {
//     enableTime: true,
//     noCalendar: true,
//     dateFormat: "H:i",
//     time_24hr: true,
//     defaultDate: "{{ old('pickup_time', $pickupTime) }}",
//     minuteIncrement: 15,  // increments for dropdown
// });
// </script>

@endsection




<script>
document.addEventListener('DOMContentLoaded', function() {
    const paymentTypeSelect = document.getElementById('payment_type');
    const accountSelectContainer = document.getElementById('account-select-container');
    const accountSelect = document.getElementById('account_id');
    const accountNameInput = document.getElementById('account_name');
    const accountInfoNote = document.getElementById('account-info-note');

    function syncAccountFields() {
        if (!accountSelect) return;
        const selectedOption = accountSelect.options[accountSelect.selectedIndex];
        if (selectedOption && selectedOption.value) {
            if (accountNameInput) accountNameInput.value = selectedOption.dataset.name || '';
        } else {
            if (accountNameInput) accountNameInput.value = '';
        }
    }

    // Toggle account select visibility
    if (paymentTypeSelect) {
        paymentTypeSelect.addEventListener('change', function() {
            if (this.value === 'account') {
                if (accountSelectContainer) accountSelectContainer.style.display = 'block';
                if (accountInfoNote) accountInfoNote.style.display = 'block';
            } else {
                if (accountSelectContainer) accountSelectContainer.style.display = 'none';
                if (accountInfoNote) accountInfoNote.style.display = 'none';
                if (accountSelect) accountSelect.value = '';
                if (accountNameInput) accountNameInput.value = '';
            }
        });
    }

    // Populate account_name on account selection (Never overwrite passenger name, phone, or email)
    if (accountSelect) {
        accountSelect.addEventListener('change', function() {
            syncAccountFields();
        });
    }

    // Initial state check
    if (paymentTypeSelect && paymentTypeSelect.value === 'account') {
        if (accountSelectContainer) accountSelectContainer.style.display = 'block';
        if (accountInfoNote) accountInfoNote.style.display = 'block';
        
        const savedAccountId = '{{ old("account_id", $booking["account_id"] ?? "") }}';
        const savedAccountName = '{{ old("account_name", $booking["account_name"] ?? "") }}';
        if (accountSelect) {
            if (savedAccountId && accountSelect.querySelector(`option[value="${savedAccountId}"]`)) {
                accountSelect.value = savedAccountId;
            } else if (savedAccountName) {
                const opt = Array.from(accountSelect.options).find(o => o.dataset.name === savedAccountName);
                if (opt) accountSelect.value = opt.value;
            }
            syncAccountFields();
        }
    }
});
</script>
<script type="module">
    

    
    document.addEventListener("DOMContentLoaded", function () {
    const vehicleSelect = document.querySelector("select[name='vehicle_id']");
    const vehicleMakeInput = document.getElementById("vehicle_make");

    vehicleSelect.addEventListener("change", function () {
        const selectedOption = vehicleSelect.options[vehicleSelect.selectedIndex];
        vehicleMakeInput.value = selectedOption.dataset.make || "";
    });

    // Auto-fill at load if already selected
    const selectedOption = vehicleSelect.options[vehicleSelect.selectedIndex];
    if (selectedOption) {
        vehicleMakeInput.value = selectedOption.dataset.make || "";
    }
});
// Read protected SMS data through the authenticated admin backend.
async function readSmsData(path) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 15000);
    try {
        const response = await fetch(@json(route('sms.preview-data')) + '?path=' + encodeURIComponent(path), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin',
            signal: controller.signal
        });
        const result = await response.json().catch(() => null);
        if (response.redirected || response.status === 401 || response.status === 419) {
            throw new Error('Your session has expired. Refresh the page and log in again.');
        }
        if (!response.ok || !result || !Object.prototype.hasOwnProperty.call(result, 'data')) {
            throw new Error(result?.message || 'Unable to load SMS data. Please try again.');
        }
        return { exists: () => result.data !== null, val: () => result.data };
    } catch (error) {
        if (error.name === 'AbortError') {
            throw new Error('SMS preview timed out. Check your connection and try again.');
        }
        throw error;
    } finally {
        clearTimeout(timer);
    }
}

async function prepareSms(button, prepare) {
    if (button.disabled) return;
    const label = button.innerHTML;
    button.disabled = true;
    button.textContent = 'Loading SMS...';
    try {
        await prepare();
    } catch (error) {
        alert('Unable to open SMS preview: ' + (error.message || 'Please try again.'));
    } finally {
        button.disabled = false;
        button.innerHTML = label;
    }
}

// ------------------------------------
// READ ALL FORM DATA FOR SMS TEMPLATE
// ------------------------------------
function getFormData() {

  // Get selected vehicle text (Saloon, Estate, etc.)
  const vehicleSelect = document.querySelector("select[name='vehicle_id']");
  const vehicle_type =
    vehicleSelect && vehicleSelect.selectedOptions.length
      ? vehicleSelect.selectedOptions[0].dataset.make
      : "";
      
   const pickupDateValue = document.querySelector("input[name='pickup_date']").value; // e.g., "2025-11-16"
   
   console.log(pickupDateValue);
   

let formattedDate = '';
if (pickupDateValue) {
    const parts = pickupDateValue.split('-'); // ["2025", "11", "16"]
    const months = [
        "Jan", "Feb", "Mar", "Apr", "May", "Jun",
        "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"
    ];

    const year = parts[0];
    const month = months[parseInt(parts[1]) - 1]; 
    const day = parts[2];

    formattedDate = `${day}/${month}/${year}`;
}

  // Payment mapping: Cash -> Pay in Car, Card -> Payment Received, Account -> Account
  const rawPayment = document.querySelector("select[name='payment_type']")?.value || "";
  let paymentDisplay = 'Pay in Car';
  const pLower = rawPayment.toLowerCase().trim();
  if (pLower === 'cash' || pLower.includes('pay in car')) {
      paymentDisplay = 'Pay in Car';
  } else if (pLower === 'card' || pLower.includes('payment received')) {
      paymentDisplay = 'Payment Received';
  } else if (pLower === 'account') {
      paymentDisplay = 'Account';
  } else if (rawPayment) {
      paymentDisplay = rawPayment;
  }

  // Via formatting: if multiple: Via 1: ..., Via 2: ...
  const viasArr = Array.from(document.querySelectorAll("input[name='via_addresses[]']"))
      .map(v => v.value.trim())
      .filter(Boolean);
  let viaLines = '';
  if (viasArr.length === 1) {
      viaLines = `Via 1: ${viasArr[0]}\n`;
  } else if (viasArr.length > 1) {
      viaLines = viasArr.map((v, i) => `Via ${i + 1}: ${v}`).join('\n') + '\n';
  }

  // Time format: 24 Hour Clock (HH:mm)
  let rawTime = (document.querySelector("input[name='pickup_time']")?.value || '').trim();
  const formattedTime = formatTime24Hour(rawTime);

  const passName = document.querySelector("input[name='passenger_name']")?.value || "";
  const phoneNo = document.querySelector("input[name='phone_no']")?.value || "";
  const refNo = document.querySelector("input[name='ref_no']")?.value || "";
  const pickupAddr = document.querySelector("#pickup_address")?.value || "";
  const dropoffAddr = document.querySelector("#dropoff_address")?.value || "";
  const flightNoVal = document.querySelector("input[name='flight_no']")?.value || "";
  const baseFareVal = document.querySelector("input[name='fare']")?.value || document.querySelector("input[name='price']")?.value || "0";
  const parkingVal = document.querySelector("input[name='parking']")?.value || "0.00";

  return {
    name: passName,
    caller: passName,
    passenger_name: passName,
    mobile: phoneNo,
    phone: phoneNo,
    phone_no: phoneNo,
    email: document.querySelector("input[name='email']")?.value || "",
    
    job_ref: refNo,
    pickup: pickupAddr,
    pickup_address: pickupAddr,
    dropoff: dropoffAddr,
    dropoff_address: dropoffAddr,
    destination: dropoffAddr,

    job_date: formattedDate,
    pickup_date: formattedDate,
    job_time: formattedTime,
    pickup_time: formattedTime,

    flight_no: flightNoVal,
    via_address: viaLines,
    vias: viasArr,

    payment: paymentDisplay,
    payment_type: paymentDisplay,

    fare: baseFareVal,
    base_price: baseFareVal,
    price: document.querySelector("input[name='price']")?.value || baseFareVal,
    
    parking: parkingVal,
    car_park: parkingVal,
    mcar_park: parkingVal,
    comments: document.querySelector("textarea[name='comments']")?.value || "",
    
    Job_comments: document.querySelector("textarea[name='job_comment']")?.value || "",

    vehicle_type: vehicle_type,
    vehicle_make: vehicle_type,
    
    driver_name: document.getElementById("currentDriverName")?.value || "",
    driver_phone: document.getElementById("currentDriverPhone")?.value || ""
  };
}

// ---------------------------
// 24-HOUR TIME FORMATTER (HH:mm)
// ---------------------------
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

// Backwards-compatible alias
function formatTime12Hour(timeStr) {
    return formatTime24Hour(timeStr);
}

// VIA HANDLER
function getViaAddresses() {
  let vias = document.querySelectorAll("input[name='via_addresses[]']");
  if (!vias.length) return "";
  return Array.from(vias).map(v => v.value.trim()).filter(Boolean).join(", ");
}

// ---------------------------
// UNIFIED CONFIRMATION MESSAGE FORMATTER
// ---------------------------
function formatBookingConfirmationMessage(b) {
    if (!b) return '';
    const passengerName = b.passenger_name || b.caller || b.name || 'Customer';
    const jobRef = b.ref_no || b.job_ref || b.booking_id || b.bookingId || b.id || '';
    
    // Format Date: DD/MMM/YYYY (e.g. 07/Oct/2026)
    let rawDate = b.pickup_date || b.job_date || b.date || '';
    let formattedDate = rawDate;
    if (rawDate) {
        if (/^\d{2}\/[A-Za-z]{3}\/\d{4}$/.test(rawDate.trim())) {
            formattedDate = rawDate.trim();
        } else {
            const cleanDate = rawDate.includes('T') || rawDate.includes('-') 
                ? rawDate 
                : rawDate.replace(/(\d{2})\/(\d{2})\/(\d{4})/, '$3-$2-$1');
            const d = new Date(cleanDate);
            if (!isNaN(d.getTime())) {
                const months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
                const day = String(d.getDate()).padStart(2, '0');
                const month = months[d.getMonth()];
                const year = d.getFullYear();
                formattedDate = `${day}/${month}/${year}`;
            }
        }
    }

    // Format Time: 24-Hour Clock (HH:mm)
    let rawTime = (b.pickup_time || b.job_time || b.time || '').trim();
    const formattedTime = formatTime24Hour(rawTime);

    const phone = b.phone_no || b.mobile || b.phone || '';
    const pickup = b.pickup_address || b.pickup || '';
    const dropoff = b.dropoff_address || b.dropoff || b.destination || '';
    const flightNo = b.flight_no || b.flight || '';
    const vehicleType = b.vehicle_make || b.vehicle_type || b.vehicle || '';
    
    let baseFare = (b.fare !== undefined && b.fare !== '' && b.fare !== null) 
        ? b.fare 
        : (b.base_price !== undefined && b.base_price !== '' ? b.base_price : (b.price || '0'));
    let parking = (b.parking !== undefined && b.parking !== '' && b.parking !== null) 
        ? b.parking 
        : (b.car_park !== undefined && b.car_park !== '' ? b.car_park : (b.mcar_park !== undefined && b.mcar_park !== '' ? b.mcar_park : '0.00'));

    // Payment Type mapping: Cash -> Pay in Car, Card -> Payment Received, Account -> Account
    let rawPayment = (b.payment_type || b.payment || '').toLowerCase().trim();
    let paymentDisplay = 'Pay in Car';
    if (rawPayment === 'cash' || rawPayment.includes('pay in car')) {
        paymentDisplay = 'Pay in Car';
    } else if (rawPayment === 'card' || rawPayment.includes('payment received')) {
        paymentDisplay = 'Payment Received';
    } else if (rawPayment === 'account') {
        paymentDisplay = 'Account';
    } else if (b.payment_type || b.payment) {
        paymentDisplay = b.payment_type || b.payment;
    }

    // Vias formatting: Middle position, Via 1, Via 2 if multiple
    let viasArr = [];
    if (b.viasJson) {
        try {
            const parsed = typeof b.viasJson === 'string' ? JSON.parse(b.viasJson) : b.viasJson;
            if (Array.isArray(parsed)) viasArr = parsed;
        } catch(e) {}
    }
    if (!viasArr.length) {
        if (Array.isArray(b.vias)) {
            viasArr = b.vias.filter(v => typeof v === 'string' ? v.trim() : (v && v.address ? v.address.trim() : false));
        } else if (Array.isArray(b.via_addresses)) {
            viasArr = b.via_addresses.filter(v => typeof v === 'string' && v.trim());
        } else if (typeof b.via === 'string' && b.via && b.via !== '-' && b.via !== 'undefined') {
            viasArr = b.via.split(/,|→/).map(s => s.trim()).filter(Boolean);
        } else if (typeof b.vias === 'string' && b.vias && b.vias !== '-' && b.vias !== 'undefined') {
            viasArr = b.vias.split(/,|→/).map(s => s.trim()).filter(Boolean);
        } else if (typeof b.via_address === 'string' && b.via_address && b.via_address !== '-' && b.via_address !== 'undefined') {
            viasArr = b.via_address.split(/,|→/).map(s => s.trim()).filter(Boolean);
        }
    }

    let viaLines = '';
    if (viasArr.length === 1) {
        const vText = typeof viasArr[0] === 'object' && viasArr[0].address ? viasArr[0].address : viasArr[0];
        viaLines = `Via 1: ${vText}\n`;
    } else if (viasArr.length > 1) {
        viaLines = viasArr.map((v, i) => `Via ${i + 1}: ${typeof v === 'object' && v.address ? v.address : v}`).join('\n') + '\n';
    }

    let msg = `Dear ${passengerName},\n\n`;
    msg += `Please find booking confirmation for job reference: ${jobRef}\n\n`;
    msg += `Job Date: ${formattedDate}\n`;
    msg += `Job Time: ${formattedTime}\n`;
    msg += `Phone No: ${phone}\n`;
    msg += `Pick up: ${pickup}\n`;
    if (viaLines) {
        msg += viaLines;
    }
    msg += `Drop off: ${dropoff}\n`;
    msg += `Flight No: ${flightNo}\n`;
    msg += `Vehicle Type: ${vehicleType}\n`;
    msg += `Base Fare: ${baseFare}\n`;
    msg += `Parking: ${parking}\n`;
    msg += `Payment Type: ${paymentDisplay}\n\n`;
    msg += `Please let us know in case of any changes in your schedule.\n`;
    msg += `To download our app, Leave a review or visit the website, please tap the link below:\n\n`;
    msg += `https://linktr.ee/crowncarz\n\n`;
    msg += `Kind Regards,\nCrown Carz Ltd.\nTel: +44(0)1189 47 47 47\nEmail: info@crowncarz.com\nWebsite: www.crowncarz.com`;

    return msg;
}

// ---------------------------
// PLACEHOLDER REPLACER
// Supports: {key} and {$key}
// ---------------------------
function replacePlaceholders(template, data) {
  return template.replace(/\{\$?(\w+)\}/g, (match, key) => data[key] || "");
}

// -------------------
// RECIPIENT VALIDATION (Accepts any international country format)
function getRecipientNumber() {
    const input = document.getElementById("sms_recipient");
    const number = input ? input.value.trim() : "";
    const errorEl = document.getElementById("sms_recipient_error");

    if (!number) {
        if (errorEl) {
            errorEl.innerText = "Please enter recipient number.";
            errorEl.style.display = "block";
        }
        return null;
    }

    if (errorEl) {
        errorEl.style.display = "none";
    }
    return number;
}


// ---------------------------
// SHOW SMS PREVIEW MODAL
// ---------------------------
// function showModal(message) {
//   document.querySelector("#smsMessage").value = message;
//   new bootstrap.Modal(document.getElementById("smsModal")).show();
 
// }

function showModal(message, phone_no) {
  // set sms message
  document.querySelector("#smsMessage").value = message;
  
  const phoneNoInput = document.querySelector('input[name="phone_no"]').value || "";
  
  console.log(phoneNoInput);

  // auto set recipient number
  document.querySelector("#sms_recipient").value = phoneNoInput;

  // hide previous error (optional)
  document.querySelector("#sms_recipient_error").style.display = "none";

  // show modal
  new bootstrap.Modal(document.getElementById("smsModal")).show();
}



// -------------------
// SEND SMS VIA mySMS
// -------------------
// async function sendSMS(mobile, message) {
//     try {
//         const authToken = import.meta.env.MY_SMS_AUTH_TOKEN; // Ensure env variable

//         const response = await fetch("https://api.mysms.com/json/remote/sms/send", {
//             method: "POST",
//             headers: { "Content-Type": "application/json" },
//             body: JSON.stringify({
//                 authToken: authToken,
//                 recipients: [mobile],
//                 message: message,
//                 store: true
//             }),
//         });

//         const result = await response.json();
//         console.log("SMS Result:", result);

//         const code = result?.statusCode || result?.code;
//         const messages = {
//             2: "A required parameter was not given",
//             97: "Access to API was denied",
//             98: "Too many requests in a short time",
//             99: "Service is currently not available",
//             100: "Auth token is invalid",
//             600: "API key is invalid",
//             700: "Recipient number is invalid",
//             701: "Only allowed to send SMS to 50 recipients per request",
//             702: "One or more recipients are blocked"
//         };

//         if (code === 0 || result.success) {
//             alert("SMS Sent Successfully!");
//         } else {
//             alert(messages[code] || "Failed to send SMS. Code: " + code);
//         }

//     } catch (err) {
//         console.error("SMS Sending Failed:", err);
//         alert("Failed to send SMS");
//     }
// }

async function sendSMS(mobile, message) {
    const button = document.getElementById('btn-send-sms-modal');
    if (button.disabled) return;
    if (!mobile?.trim() || !message?.trim()) {
        if (window.ccAlert) {
            window.ccAlert.warning('Missing Details', 'Please enter a recipient number and SMS message.');
        } else {
            alert('Please enter a recipient number and SMS message.');
        }
        return;
    }
    const label = button.innerHTML;
    button.disabled = true;
    button.textContent = 'Sending...';

    if (window.ccAlert) {
        window.ccAlert.loading('Sending SMS...', 'Please wait while your SMS is being dispatched...');
    }

    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 30000);
    try {
        const response = await fetch(@json(route('sms.send')), {
            method: 'POST',
            signal: controller.signal,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ mobile, message })
        });
        const result = await response.json().catch(() => null);
        if (response.ok && result?.success === true) {
            if (window.ccAlert) {
                window.ccAlert.success('SMS Sent', result.message || 'SMS sent successfully.');
            } else {
                alert(result.message || 'SMS sent successfully.');
            }
            bootstrap.Modal.getInstance(document.getElementById('smsModal'))?.hide();
            return;
        }
        const validation = result?.errors ? Object.values(result.errors).flat().join('\n') : '';
        const fallback = response.status === 419 || response.status === 401 || response.redirected
            ? 'Your session has expired. Refresh the page and log in again.'
            : `SMS request failed (HTTP ${response.status}). ${result?.message || 'Please check MySMS configuration.'}`;
        throw new Error(validation || result?.message || fallback);
    } catch (error) {
        const msg = error.name === 'AbortError'
            ? 'SMS request timed out. Delivery could not be confirmed; check before retrying.'
            : 'SMS failed: ' + (error.message || 'Unable to connect to the server.');
        if (window.ccAlert) {
            window.ccAlert.error('SMS Delivery Failed', msg);
        } else {
            alert(msg);
        }
    } finally {
        clearTimeout(timer);
        button.disabled = false;
        button.innerHTML = label;
    }
}


// ---------------------------
// LOAD TEMPLATE FROM FIREBASE
// ---------------------------
async function loadSMS(templateName) {
  if (templateName === "booking_confirmation") {
    const data = getFormData();
    const finalText = formatBookingConfirmationMessage(data);
    showModal(finalText);
    return;
  }

  const snap = await readSmsData("sms_templates/" + templateName);
  if (!snap.exists() || !snap.val()?.message?.trim()) throw new Error("SMS template is missing or empty. Configure it in Messages first.");

  const template = snap.val().message;
  const data = getFormData();

  const finalText = replacePlaceholders(template, data);

  showModal(finalText);
}

// ----------------------------------
// BUTTON EVENT HANDLERS
// ----------------------------------
    // ----------------------------------
// BUTTON EVENT HANDLERS
// ----------------------------------

document.getElementById("btn-driver-sms").addEventListener("click", event => prepareSms(event.currentTarget, async () => {
    const bookingId = document.getElementById("currentBookingId")?.value;
    const driverId = document.getElementById("driver_id_select")?.value;
    if (!bookingId) throw new Error('Save the booking before sending a driver SMS.');
    if (!driverId) throw new Error('Please assign a driver before sending a driver SMS.');

    // Clear previous details so a failed lookup cannot send to an old driver.
    document.getElementById("currentDriverName").value = '';
    document.getElementById("currentDriverPhone").value = '';
    const driverSnap = await readSmsData("drivers/" + driverId);
    if (!driverSnap.exists()) throw new Error('The selected driver could not be found.');
    const driver = driverSnap.val();
    const driverPhone = String(driver.phone || '').trim();
    if (!driverPhone) throw new Error('The selected driver has no phone number. Update the driver details first.');
    document.getElementById("currentDriverName").value = driver.name || '';
    document.getElementById("currentDriverPhone").value = driverPhone;

    const snap = await readSmsData("sms_templates/driver_details");
    if (!snap.exists() || !snap.val()?.message?.trim()) {
        throw new Error('Driver SMS template is missing or empty. Configure it in Messages first.');
    }
    document.getElementById("smsMessage").value = replacePlaceholders(snap.val().message, getFormData());
    document.getElementById("sms_recipient").value = driverPhone;
    document.getElementById("sms_recipient_error").style.display = "none";
    bootstrap.Modal.getOrCreateInstance(document.getElementById("smsModal")).show();
}));

// redirect on OK
document.getElementById("goDashboardBtn").addEventListener("click", () => {
    //window.location.href = "/dashboard";
    window.location.href = "/admin/dashboard";
});
document.getElementById("btn-confirm-sms").addEventListener("click", event => prepareSms(event.currentTarget, () => loadSMS("booking_confirmation")));
document.getElementById("btn-onroute-sms").addEventListener("click", event => prepareSms(event.currentTarget, () => loadSMS("onroute")));
document.getElementById("btn-arrived-sms").addEventListener("click", event => prepareSms(event.currentTarget, () => loadSMS("arrival")));
document.getElementById("btn-complete-sms").addEventListener("click", event => prepareSms(event.currentTarget, () => loadSMS("complete")));

async function sendWhatsAppMessage(mobile, message) {
    const btn = document.getElementById("btn-send-whatsapp-modal");
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Sending...';
    }

    try {
        const bookingIdInput = document.querySelector('input[name="booking_id"]') || document.querySelector('#bookingId') || document.querySelector('input[name="id"]');
        const bookingId = bookingIdInput ? bookingIdInput.value : '';

        const response = await fetch(@json(route('bookings.sendWhatsAppDashboard')), {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ 
                booking_id: bookingId,
                phone: mobile, 
                message: message 
            })
        });

        const result = await response.json().catch(() => null);
        console.log("WhatsApp API Response:", response.status, result);

        if (response.ok && (result?.success === true || result?.status === 'success')) {
            if (window.ccAlert) {
                window.ccAlert.success('WhatsApp Sent', result?.message || 'WhatsApp Message Sent Successfully!');
            } else {
                alert("✅ " + (result?.message || "WhatsApp Message Sent Successfully!"));
            }
            const modalEl = document.getElementById("smsModal");
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
            return;
        }

        // Show detailed error message from backend
        let errMsg = result?.message || result?.error || `Server Error (${response.status})`;
        if (result?.details?.message && result.details.message !== errMsg) {
            errMsg += `\nDetails: ${result.details.message}`;
        }
        if (result?.errors) {
            const validationErrors = Object.values(result.errors).flat().join("\n");
            errMsg += `\nValidation: ${validationErrors}`;
        }

        if (window.ccAlert) {
            window.ccAlert.error('WhatsApp Error', errMsg);
        } else {
            alert(`❌ WhatsApp Error:\n${errMsg}`);
        }
    } catch (err) {
        console.error("WhatsApp Sending Failed:", err);
        const netErr = err.message || 'Unable to connect to server';
        if (window.ccAlert) {
            window.ccAlert.error('WhatsApp Network Error', netErr);
        } else {
            alert(`❌ WhatsApp Network Error:\n${netErr}`);
        }
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }
}

// Send directly from modal preview
document.getElementById("btn-send-whatsapp-modal")?.addEventListener("click", () => {
    const message = document.querySelector("#smsMessage").value;
    const recipient = getRecipientNumber();
    if (!recipient) return;
    sendWhatsAppMessage(recipient, message);
});

// Send directly from modal preview
document.getElementById("btn-send-sms-modal").addEventListener("click", () => {
    const message = document.querySelector("#smsMessage").value;
    const recipient = getRecipientNumber();
    if (!recipient) {
        alert('Please enter a recipient number.');
        return;
    }
    sendSMS(recipient, message);
});


document.getElementById("btnLoginSMS").addEventListener("click", async () => {

    let apiKey = document.getElementById("sms_api_key").value.trim();
    let msisdn = document.getElementById("sms_msisdn").value.trim();
    let password = document.getElementById("sms_password").value.trim();

    if (!apiKey || !msisdn || !password) {
        return showSMSMsg("All fields are required!", "danger");
    }

    //showSMSMsg("Logging in...", "info");

    try {
        const res = await fetch("https://crowncarz.com/admin/sms/login", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                apiKey, msisdn, password
            })
        });
        
        
         const data = await res.json(); // parse JSON once

    console.log(data); // debug server response

        if (data.status === "success") {
        alert("Login successful. Token saved!", "success");
    } else if (data.status === "error" && data.details?.code) {
        // Map the error code to a friendly message
        const errorMessages = {
            97: "Access denied to API",
            98: "Too many requests, please try later",
            99: "Service is currently unavailable",
            101: "Wrong credentials",
            107: "User does not exist",
            108: "Wrong API key",
            109: "Login blocked temporarily due to wrong attempts",
            600: "API key is invalid"
        };
        const msg = errorMessages[data.details.code] || "Login failed";
        alert(msg, "danger");
    } else {
        alert("Login failed!", "danger");
    }

    } catch (err) {
        alert("Error: " + err.message, "danger");
    }
});

document.addEventListener("DOMContentLoaded", () => {

    // -----------------------------
    // Helper: get current booking ID
    // -----------------------------
    function getCurrentBookingId() {
        return document.getElementById("currentBookingId")?.value || null;
    }

//     // -----------------------------
//     // 1. Confirmation Email
//     // -----------------------------
//     document.getElementById("btn-confirmation-email").addEventListener("click", async () => {
//     const bookingId = getCurrentBookingId();
//     if (!bookingId) return alert("Booking ID not found.");

//     // ⬇️ Get ALL form values automatically
//     const form = document.getElementById("booking-form");
//     const formData = new FormData(form);

//     // Convert FormData → JSON
//     const bookingData = {}; // Renamed 'data' to 'bookingData' here
//     formData.forEach((value, key) => {
//         if (bookingData[key]) {
//             // If field exists already, convert to array (handles via[])
//             if (!Array.isArray(bookingData[key])) bookingData[key] = [bookingData[key]];
//             bookingData[key].push(value);
//         } else {
//             bookingData[key] = value;
//         }
//     });

//     try {
//         const res = await fetch(`https://crowncarz.com/admin/booking/${bookingId}/send-confirmation-email`, {
//             method: "POST",
//             headers: {
//                 "Content-Type": "application/json",
//                 "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
//             },
//             body: JSON.stringify(bookingData) // Use the renamed variable
//         });

//         // The fix is here: renamed 'data' to 'responseData'
//         const responseData = await res.json();
        
//         alert(responseData.message || "Confirmation email sent!");
//     } catch (err) {
//         console.error(err);
//         alert("Failed to send confirmation email.");
//     }
// });

document.getElementById("btn-confirmation-email").addEventListener("click", async () => {
    const bookingId = getCurrentBookingId();
    if (!bookingId) {
        return window.ccAlert ? window.ccAlert.warning('Missing Booking', 'Booking ID not found.') : alert("Booking ID not found.");
    }
    
    // ⬇️ Get ALL form values automatically
    const form = document.getElementById("booking-form");
    const formData = new FormData(form);
    
    // Convert FormData → JSON
    const bookingData = {};
    formData.forEach((value, key) => {
        if (bookingData[key]) {
            if (!Array.isArray(bookingData[key])) bookingData[key] = [bookingData[key]];
            bookingData[key].push(value);
        } else {
            bookingData[key] = value;
        }
    });

    if (window.ccAlert) {
        window.ccAlert.loading('Sending Confirmation Email...', 'Please wait while email is being sent...');
    }
    
    try {
        const endpoint = `${window.location.origin}/admin/booking/${encodeURIComponent(bookingId)}/send-confirmation-email`;
        const res = await fetch(endpoint, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(bookingData)
        });
        
        const responseData = await res.json().catch(() => null);

        if (!res.ok) {
            const errMsg = responseData?.message || `Server error (${res.status}).`;
            if (window.ccAlert) {
                window.ccAlert.error('Email Failed', errMsg);
            } else {
                alert(`Server error (${res.status}): ${errMsg}`);
            }
            return;
        }
        
        if (window.ccAlert) {
            window.ccAlert.success('Email Sent', responseData?.message || "Confirmation email sent!");
        } else {
            alert(responseData?.message || "Confirmation email sent!");
        }
    } catch (err) {
        console.error(err);
        if (window.ccAlert) {
            window.ccAlert.error('Email Failed', err.message || "Failed to send confirmation email.");
        } else {
            alert("Failed to send confirmation email.");
        }
    }
});


    // -----------------------------
    // 2. Re-Occurring Job
    // -----------------------------
    // document.getElementById("btn-recurring-job").addEventListener("click", async () => {
    //     const bookingId = getCurrentBookingId();
    //     if (!bookingId) return alert("Booking ID not found.");

    //     try {
    //         const res = await fetch(`https://crowncarz.com/admin/booking/${bookingId}/recurring`, {
    //             method: "POST",
    //             headers: {
    //                 "Content-Type": "application/json",
    //                 "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
    //             }
    //         });
    //         const data = await res.json();
    //         alert(data.message || "Recurring job created!");
    //     } catch (err) {
    //         console.error(err);
    //         alert("Failed to create recurring job.");
    //     }
    // });
//     document.getElementById("btn-recurring-job").addEventListener("click", () => {
//     new bootstrap.Modal(document.getElementById("recurringModal")).show();
// });

// document.getElementById("btn-create-recurring").addEventListener("click", async () => {
//     const bookingId = getCurrentBookingId();
//     const fromDate = document.getElementById("recurring_from").value;
//     const toDate = document.getElementById("recurring_to").value;
//     if (!fromDate || !toDate) return alert("Please select dates.");
    
//     const form = document.getElementById("booking-form");
//     const formData = new FormData(form);
//     const formValues = {};
//     formData.forEach((value, key) => formValues[key] = value);
//     formValues.from_date = fromDate;
//     formValues.to_date = toDate;
    
//     try {
//         const res = await fetch(`https://crowncarz.com/admin/bookings/${bookingId}/recurring`, {
//             method: 'POST',
//             headers: {
//                 "Content-Type": "application/json",
//                 "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
//             },
//             body: JSON.stringify(formValues)
//         });
        
        
//         console.log(res);
        
//         if (!res.ok) {
//             // Handle non-2xx responses (e.g., 405, 404)
//             const errorText = await res.text(); // Get raw text instead of assuming JSON
//             console.error('Request failed:', res.status, errorText);
//             return alert(`Error ${res.status}: ${res.statusText}`);
//         }
        
//         const data = await res.json();
//         alert(data.message || "Recurring bookings created!");
//         bootstrap.Modal.getInstance(document.getElementById("recurringModal")).hide();
//     } catch (error) {
//         console.error('Fetch error:', error);
//         alert("Something went wrong—check console.");
//     }
// });



    // -----------------------------
    // 3. Return Job
    // -----------------------------
    document.getElementById("btn-return-job").addEventListener("click", async () => {
        const bookingId = getCurrentBookingId();
        if (!bookingId) {
            return window.ccAlert ? window.ccAlert.warning('Missing Booking', 'Booking ID not found.') : alert("Booking ID not found.");
        }

        // Get all form values
        const form = document.querySelector("#booking-form");
        const formData = new FormData(form);
        const jsonData = Object.fromEntries(formData.entries());

        if (window.ccAlert) {
            window.ccAlert.loading('Creating Return Job...', 'Generating return job...');
        }

        try {
            const endpoint = `${window.location.origin}/admin/booking/${encodeURIComponent(bookingId)}/return-job`;
            const res = await fetch(endpoint, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(jsonData)
            });

            const data = await res.json().catch(() => null);

            if (!res.ok) {
                const errMsg = data?.message || `Server error (${res.status})`;
                if (window.ccAlert) {
                    window.ccAlert.error('Return Job Failed', errMsg);
                } else {
                    alert(errMsg);
                }
                return;
            }

            if (window.ccAlert) {
                window.ccAlert.success('Return Job Created', data?.message || "Return job created successfully!");
            } else {
                alert(data?.message || "Return job created!");
            }
        } catch (err) {
            console.error(err);
            if (window.ccAlert) {
                window.ccAlert.error('Return Job Failed', err.message || "Failed to create return job.");
            } else {
                alert("Failed to create return job.");
            }
        }
    });

    document.getElementById("btn-recurring-job").addEventListener("click", () => {
        new bootstrap.Modal(document.getElementById("recurringModal")).show();
    });

    document.getElementById("btn-create-recurring").addEventListener("click", async () => {
        const bookingId = getCurrentBookingId();
        if (!bookingId) {
            return window.ccAlert ? window.ccAlert.warning('Missing Booking', 'Booking ID not found.') : alert("Booking ID not found.");
        }

        // Get recurring date range
        const fromDate = document.getElementById("recurring_from").value;
        const toDate = document.getElementById("recurring_to").value;

        if (!fromDate || !toDate) {
            return window.ccAlert ? window.ccAlert.warning('Missing Dates', 'Please select both start and end dates.') : alert("Please select dates.");
        }

        // Get ALL fields from form automatically
        const form = document.getElementById("booking-form");
        const formData = new FormData(form);

        const formValues = {};
        formData.forEach((value, key) => formValues[key] = value);

        formValues.from_date = fromDate;
        formValues.to_date   = toDate;

        if (window.ccAlert) {
            window.ccAlert.loading('Creating Recurring Bookings...', 'Please wait while recurring jobs are generated...');
        }

        try {
            const endpoint = `${window.location.origin}/admin/booking/${encodeURIComponent(bookingId)}/recurring`;
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(formValues)
            });

            const data = await res.json().catch(() => null);

            if (!res.ok) {
                const errMsg = data?.message || `Server error (${res.status})`;
                if (window.ccAlert) {
                    window.ccAlert.error('Recurring Bookings Failed', errMsg);
                } else {
                    alert(errMsg);
                }
                return;
            }

            bootstrap.Modal.getInstance(document.getElementById("recurringModal"))?.hide();

            if (window.ccAlert) {
                window.ccAlert.success('Recurring Bookings Created', data?.message || "Recurring bookings created!");
            } else {
                alert(data?.message || "Recurring bookings created!");
            }
        } catch (err) {
            console.error(err);
            if (window.ccAlert) {
                window.ccAlert.error('Recurring Bookings Failed', err.message || "Something went wrong.");
            } else {
                alert("Something went wrong.");
            }
        }
    });

    // -----------------------------
    // 4. Send Receipt Email
    // -----------------------------
    document.getElementById("btn-send-receipt").addEventListener("click", async () => {
        const bookingId = getCurrentBookingId();
        if (!bookingId) {
            return window.ccAlert ? window.ccAlert.warning('Missing Booking', 'Booking ID not found.') : alert("Booking ID not found.");
        }

        const form = document.getElementById("booking-form");
        const formData = new FormData(form);

        let data = {};
        formData.forEach((value, key) => {
            if (data[key]) {
                if (!Array.isArray(data[key])) data[key] = [data[key]];
                data[key].push(value);
            } else {
                data[key] = value;
            }
        });

        if (window.ccAlert) {
            window.ccAlert.loading('Sending Receipt...', 'Preparing receipt email...');
        }

        try {
            const endpoint = `${window.location.origin}/admin/booking/${encodeURIComponent(bookingId)}/send-receipt-email`;
            const res = await fetch(endpoint, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });

            const response = await res.json().catch(() => null);

            if (!res.ok) {
                const errMsg = response?.message || `Server error (${res.status})`;
                if (window.ccAlert) {
                    window.ccAlert.error('Receipt Failed', errMsg);
                } else {
                    alert(errMsg);
                }
                return;
            }

            if (window.ccAlert) {
                window.ccAlert.success('Receipt Sent', response?.message || "Receipt email sent!");
            } else {
                alert(response?.message || "Receipt email sent!");
            }

        } catch (err) {
            console.error(err);
            if (window.ccAlert) {
                window.ccAlert.error('Receipt Failed', err.message || "Failed to send receipt email.");
            } else {
                alert("Failed to send receipt email.");
            }
        }
    });

    
    
    

    // -----------------------------
    // 5. Payment
    // -----------------------------
    // JS Module
document.getElementById("btn-payment").addEventListener("click", () => {
    // Open modal
    new bootstrap.Modal(document.getElementById("paymentModal")).show();
});



// Proceed payment
// document.getElementById("btn-proceed-payment").addEventListener("click", async () => {
//     const bookingId = getCurrentBookingId();
//     if (!bookingId) return alert("Booking ID not found.");

//     const amount = parseFloat(document.getElementById("payment_amount").value);
//     if (!amount || amount <= 0) return alert("Enter a valid amount.");

//     try {
//         // Call backend to create Stripe session
//         const res = await fetch(`https://crowncarz.com/admin/booking/${bookingId}/payment`, {
//     method: "POST",
//     headers: {
//         "Content-Type": "application/json",
//         "Accept": "application/json",  // ← ADD THIS
//         "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
//     },
//     body: JSON.stringify({ amount })
// });
        
//         if (!res.ok) {
//     const errorText = await res.text(); // Get raw response
//     console.error('Server error:', res.status, errorText);
//     alert(`Error ${res.status}: ${errorText.includes('<!DOCTYPE') ? 'Server crash - check logs' : 'Unknown'}`);
//     return;
// }
// const data = await res.json();

//         // const data = await res.json();

//         if (data.status === "success" && data.payment_url) {
//             // Redirect to Stripe checkout
//             window.location.href = data.payment_url;
//         } else {
//             alert("Payment initialization failed.");
//         }

//     } catch (err) {
//         console.error(err);
//         alert("Error creating payment session.");
//     }
// });
// Pay Now → sendOnlyLink = false
document.getElementById("btn-proceed-payment").addEventListener("click", () => {
    makePayment(false);
});

// Send Payment Link → sendOnlyLink = true
document.getElementById("btn-send-payment-link").addEventListener("click", () => {
    makePayment(true);
});

document.getElementById("btn-send-sms-link").addEventListener("click", () => {
    makePayment("sms");
});

async function makePayment(mode = false) {
    const bookingId = getCurrentBookingId();
    if (!bookingId) {
        return window.ccAlert ? window.ccAlert.warning('Missing Booking', 'Booking ID not found.') : alert("Booking ID not found.");
    }

    const amountInput = document.getElementById("payment_amount");
    const amount = parseFloat(amountInput ? amountInput.value : 0);
    if (!amount || amount <= 0) {
        return window.ccAlert ? window.ccAlert.warning('Invalid Amount', 'Please enter a valid amount greater than 0.') : alert("Enter a valid amount.");
    }

    const modalEl = document.getElementById("paymentModal");
    const modalInstance = bootstrap.Modal.getInstance(modalEl) ?? new bootstrap.Modal(modalEl);

    // Show SweetAlert Loading
    const loadingTitle = mode === 'sms' 
        ? 'Sending Payment Link via SMS...' 
        : (mode === true ? 'Sending Payment Link via Email...' : 'Initializing Stripe Checkout...');
    
    if (window.ccAlert) {
        window.ccAlert.loading(loadingTitle, 'Connecting to payment provider, please wait...');
    }

    try {
        const paymentEndpoint = `${window.location.origin}/admin/booking/${encodeURIComponent(bookingId)}/payment`;
        const res = await fetch(paymentEndpoint, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                amount: amount,
                method: mode
            })
        });

        const rawText = await res.text();
        let data = null;
        try {
            data = JSON.parse(rawText);
        } catch (e) {
            console.error("Non-JSON Server Response:", rawText);
        }

        if (!res.ok || (data && data.status === 'error')) {
            console.error("Server Error:", res.status, rawText);
            const errMsg = data?.message || (rawText.includes("<!DOCTYPE") ? `Server error (${res.status}). Please check server logs.` : rawText);
            if (window.ccAlert) {
                window.ccAlert.error('Payment Error', errMsg);
            } else {
                alert("Payment Error: " + errMsg);
            }
            return;
        }

        if (data && data.status === "success") {
            // Mode: EMAIL ONLY
            if (mode === true) {
                modalInstance.hide();
                if (window.ccAlert) {
                    window.ccAlert.success('Email Sent', data.message || 'Payment link emailed successfully to the customer.');
                } else {
                    alert('Payment link emailed successfully.');
                }
                return;
            }

            // Mode: SMS ONLY
            if (mode === "sms") {
                modalInstance.hide();
                if (window.ccAlert) {
                    window.ccAlert.success('SMS Sent', data.message || 'Payment link sent via SMS to customer.');
                } else {
                    alert('Payment link sent to customer mobile number.');
                }
                return;
            }

            // Mode: PAY NOW (Redirect to Stripe checkout)
            if (data.payment_url) {
                if (window.ccAlert) {
                    window.ccAlert.loading('Redirecting to Stripe...', 'Please complete payment on the Stripe page.');
                }
                window.location.href = data.payment_url;
                return;
            }
        }

        const failMsg = data?.message || "Payment initialization failed.";
        if (window.ccAlert) {
            window.ccAlert.error('Payment Failed', failMsg);
        } else {
            alert(failMsg);
        }

    } catch (error) {
        console.error('Payment exception:', error);
        const errText = error?.message || "Error creating payment session.";
        if (window.ccAlert) {
            window.ccAlert.error('Connection Error', errText);
        } else {
            alert(errText);
        }
    }
}

});


</script>





 <script type="module">
//   import { initializeApp } from "https://www.gstatic.com/firebasejs/10.11.0/firebase-app.js";
//   import { getDatabase, ref, get, child } from "https://www.gstatic.com/firebasejs/10.11.0/firebase-database.js";
//   // --- Firebase init (single) ---
//   const app = initializeApp({ databaseURL: "https://crown-carz-default-rtdb.firebaseio.com/" });
//   const db = getDatabase(app);
//   // --- Helpers ---
//   const $ = (sel) => document.querySelector(sel);
//   const $all = (sel) => Array.from(document.querySelectorAll(sel));
//   const normPC = (pc) => (pc || "").toString().replace(/\s+/g, "").toUpperCase();
//   // Cache all locations for quick postcode lookups
//   const firebaseLocations = { airports:{}, stations:{}, ports:{} };
//   async function preloadAllLocations() {
//     const cats = ["airports","stations","ports"];
//     for (const type of cats) {
//       try {
//         const snap = await get(child(ref(db), type));
//         firebaseLocations[type] = snap.exists() ? snap.val() : {};
//       } catch (e) { console.error("FB load error", type, e); }
//     }
//   }
//   function findByPostcode(type, postcode) {
//     const data = firebaseLocations[type] || {};
//     const list = Object.values(data);
//     return list.find(item => normPC(item.post_code) === normPC(postcode)) || null;
//   }
//   // Populate dropdown for a type; each option carries data attributes
//   async function loadOptions(type, dropdownId) {
//     const select = document.getElementById(dropdownId);
//     select.innerHTML = `<option value="">-- Select Location --</option>`;
//     // ensure cache is ready
//     if (!Object.keys(firebaseLocations[type] || {}).length) await preloadAllLocations();
//     const data = firebaseLocations[type] || {};
//     Object.keys(data).forEach(key => {
//       const item = data[key];
//       const opt = document.createElement('option');
//       opt.value = item.address || '';
//       opt.text = `${item.address} ${item.post_code || 'N/A'}`;
//       opt.dataset.postcode = item.post_code || '';
//       opt.dataset.pickupCharge = item.pickup_charge || 0;
//       opt.dataset.dropoffCharge = item.dropoff_charge || 0;
//       select.appendChild(opt);
//     });
//     select.classList.remove('d-none');
//   }
//   // Write combined fees into Parking field and recompute total
//   function recalcFeesAndTotal() {
//     const pickupType = $('input[name="pickup_type"]:checked')?.value;
//     const dropoffType = $('input[name="dropoff_type"]:checked')?.value;
//     const pickupPC = $('#pickup_postcode')?.value?.trim();
//     const dropoffPC = $('#dropoff_postcode')?.value?.trim();
//     let pickupFee = 0;
//     let dropoffFee = 0;
//     if (pickupType && pickupPC) {
//       const hit = findByPostcode(pickupType, pickupPC);
//       if (hit) pickupFee = parseFloat(hit.pickup_charge || 0);
//     }
//     if (dropoffType && dropoffPC) {
//       const hit = findByPostcode(dropoffType, dropoffPC);
//       if (hit) dropoffFee = parseFloat(hit.dropoff_charge || 0);
//     }
//     // Update Parking field with sum of fees
//     const parkingEl = document.getElementById('parking');
//     if (parkingEl) {
//       parkingEl.value = (pickupFee + dropoffFee).toFixed(2);
//     }
//     // recompute total (reuses your existing fields)
//     const fare = parseFloat($('#fare').value) || 0;
//     const parking = parseFloat($('#parking').value) || 0;
//     const waiting = parseFloat($('#waiting_fee').value) || 0;
//     const extra = parseFloat($('#extra').value) || 0;
//     const seat = $('#child_seat')?.checked ? 5 : 0;
//     $('#price').value = (fare + parking + waiting + extra + seat).toFixed(2);

//     console.log("DEBUG:", {
//       pickupType, pickupPC, pickupFee,
//       dropoffType, dropoffPC, dropoffFee,
//       sumFees: (pickupFee + dropoffFee).toFixed(2)
//     });
//   }
//   // Make callable from non-module scripts
//   window.applyFirebaseCharges = recalcFeesAndTotal;
//   // --- Wiring: radios → load dropdowns immediately ---
//   $all('input[name="pickup_type"]').forEach(r => r.addEventListener('change', (e)=>{
//     loadOptions(e.target.value, 'pickup_options');
//   }));
//   $all('input[name="dropoff_type"]').forEach(r => r.addEventListener('change', (e)=>{
//     loadOptions(e.target.value, 'dropoff_options');
//   }));
//   // initial show (Airports default)
//   loadOptions($('input[name="pickup_type"]:checked').value, 'pickup_options');
//   loadOptions($('input[name="dropoff_type"]:checked').value, 'dropoff_options');
//   // Dropdown selection → fill address **and** postcode, then recalc
//   $('#pickup_options').addEventListener('change', (e)=>{
//     const opt = e.target.selectedOptions[0];
//     if (!opt) return;
//     $('#pickup_address').value = `${opt.value} ${opt.dataset.postcode}`;
//     $('#pickup_postcode').value = opt.dataset.postcode || '';
//     recalcFeesAndTotal();
//     document.getElementById('pickup_address').dispatchEvent(new Event('blur')); // keep your mileage/price flow
//   });
//   $('#dropoff_options').addEventListener('change', (e)=>{
//     const opt = e.target.selectedOptions[0];
//     if (!opt) return;
//     $('#dropoff_address').value = `${opt.value} ${opt.dataset.postcode}`;
//     $('#dropoff_postcode').value = opt.dataset.postcode || '';
//     recalcFeesAndTotal();
//     document.getElementById('dropoff_address').dispatchEvent(new Event('blur'));
//   });
//   // When Taxibase fills the postcode, recompute fees
//   document.addEventListener('taxibase:select', () => recalcFeesAndTotal());
 
//   // Also try once after cache loads (edit mode)
//   preloadAllLocations().then(()=> setTimeout(recalcFeesAndTotal, 300));
// 



document.addEventListener('DOMContentLoaded', function() {
  const flightInput = document.querySelector('input[name="flight_no"]');
  const detailsDiv = document.getElementById('flight-details');

  // Add transition style
  detailsDiv.style.transition = 'opacity 0.5s ease';
  detailsDiv.style.opacity = 0;
  detailsDiv.style.display = 'none';

  flightInput.addEventListener('blur', async function() {
    const flightNo = this.value.trim();

    // ✅ If flight number is empty → clear and fade out
    if (!flightNo) {
      detailsDiv.style.opacity = 0;
      setTimeout(() => {
        detailsDiv.style.display = 'none';
        detailsDiv.innerHTML = ''; // clear content
      }, 500);
      return;
    }

    // Show loading
    detailsDiv.style.display = 'block';
    detailsDiv.style.opacity = 1;
    detailsDiv.innerHTML = `
      <div class="text-center p-2">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Loading...</span>
        </div>
      </div>
    `;

    try {
      const res = await fetch(`http://api.aviationstack.com/v1/flights?access_key=b314b241911f491f8e76da0c4a4e3cca&flight_iata=${flightNo}`);
      const data = await res.json();

      if (data.data && data.data.length > 0) {
        const flight = data.data[0];
        const dep = flight.departure || {};
        const arr = flight.arrival || {};
        const airline = flight.airline || {};
        const status = flight.flight_status || 'N/A';

        detailsDiv.innerHTML = `
          <h6 class="fw-bold mb-3">Flight Details</h6>
          <p><strong>Airline:</strong> ${airline.name ?? 'N/A'}</p>
          <p><strong>Flight Status:</strong> 
            <span class="${status === 'landed' ? 'text-success' : 'text-warning'}">
              ${status.toUpperCase()}
            </span>
          </p>

          <hr>
          <h6 class="text-primary">Departure</h6>
          <p><strong>Airport:</strong> ${dep.airport ?? 'N/A'} (${dep.iata ?? ''})</p>
          <p><strong>Terminal:</strong> ${dep.terminal ?? 'N/A'}</p>
          <p><strong>Gate:</strong> ${dep.gate ?? 'N/A'}</p>
          <p><strong>Scheduled:</strong> ${dep.scheduled ? new Date(dep.scheduled).toLocaleString('en-GB', { timeZone: 'Europe/London' }) : 'N/A'}</p>
          <p><strong>Actual:</strong> ${dep.actual ? new Date(dep.actual).toLocaleString('en-GB', { timeZone: 'Europe/London' }) : 'N/A'}</p>

          <hr>
          <h6 class="text-success">Arrival</h6>
          <p><strong>Airport:</strong> ${arr.airport ?? 'N/A'} (${arr.iata ?? ''})</p>
          <p><strong>Terminal:</strong> ${arr.terminal ?? 'N/A'}</p>
          <p><strong>Gate:</strong> ${arr.gate ?? 'N/A'}</p>
          <p><strong>Scheduled:</strong> ${arr.scheduled ? new Date(arr.scheduled).toLocaleString('en-GB', { timeZone: 'Europe/London' }) : 'N/A'}</p>
          <p><strong>Actual:</strong> ${arr.actual ? new Date(arr.actual).toLocaleString('en-GB', { timeZone: 'Europe/London' }) : 'N/A'}</p>
        `;
      } else {
        detailsDiv.innerHTML = `
          <div class="text-danger p-2">
            No flight details found for <strong>${flightNo}</strong>.
          </div>`;
      }
    } catch (err) {
      console.error(err);
      detailsDiv.innerHTML = `<div class="text-danger p-2">Error fetching flight details.</div>`;
    }
  });

  // Also clear on input change (optional)
  flightInput.addEventListener('input', function() {
    if (!this.value.trim()) {
      detailsDiv.style.opacity = 0;
      setTimeout(() => {
        detailsDiv.style.display = 'none';
        detailsDiv.innerHTML = '';
      }, 500);
    }
  });
});


</script>


<script type="module">
import { initializeApp } from "https://www.gstatic.com/firebasejs/10.11.0/firebase-app.js";
import { getDatabase, ref, get, child } from "https://www.gstatic.com/firebasejs/10.11.0/firebase-database.js";

const app = initializeApp({ databaseURL: "https://crown-carz-default-rtdb.firebaseio.com/" });
const db = getDatabase(app);

const firebaseLocations = { airports: {}, stations: {}, ports: {} };
const $ = (sel) => document.querySelector(sel);
const normPC = (pc) => (pc || "").toString().replace(/\s+/g, "").toUpperCase();

async function preloadAllLocations() {
  const cats = ["airports", "stations", "ports"];
  for (const type of cats) {
    try {
      const snap = await get(child(ref(db), type));
      firebaseLocations[type] = snap.exists() ? snap.val() : {};
    } catch (e) {
      console.error("Firebase load error", type, e);
    }
  }
}

// Populate datalist with Firebase IDs
function populateDatalist(type, listId) {
  const datalist = document.getElementById(listId);
  if (!datalist) return;
  datalist.innerHTML = "";
  Object.entries(firebaseLocations[type] || {}).forEach(([id, item]) => {
    const opt = document.createElement("option");
    opt.value = `${item.address || ""} ${item.post_code || ""}`;
    opt.dataset.id = id; // store Firebase ID
    opt.dataset.postcode = item.post_code || "";
    datalist.appendChild(opt);
  });
}

// Get Firebase ID of selected option
function getSelectedId(inputId, listId) {
  const el = $(`#${inputId}`);
  const datalist = $(`#${listId}`);
  if (!el || !datalist) return null;
  const val = el.value;
  const option = Array.from(datalist.options).find(opt => opt.value === val);
  return option ? option.dataset.id : null;
}

// Recalculate fees using selected Firebase IDs
function recalcFeesAndTotal(force = false) {
  if (window.IS_EDIT_MODE && !window.userHasInteracted && !force) {
    return;
  }

  const pickupType = $('input[name="pickup_type"]:checked')?.value;
  const dropoffType = $('input[name="dropoff_type"]:checked')?.value;

  const pickupId = getSelectedId('pickup_address', 'pickup_list');
  const dropoffId = getSelectedId('dropoff_address', 'dropoff_list');

  const pickupAddrId = $('#pickup_address_id');
  const dropoffAddrId = $('#dropoff_address_id');
  if (pickupAddrId) pickupAddrId.value = pickupId || '';
  if (dropoffAddrId) dropoffAddrId.value = dropoffId || '';

  let pickupFee = 0, dropoffFee = 0, locationExtra = 0;

  if (pickupId && pickupType && firebaseLocations[pickupType]) {
    const hit = firebaseLocations[pickupType][pickupId];
    if (hit) {
      pickupFee = parseFloat(hit.pickup_charge || 0);
      locationExtra = parseFloat(hit.extras || 0);
      const pPC = $('#pickup_postcode');
      if (pPC) pPC.value = hit.post_code || '';
    }
  }

  if (dropoffId && dropoffType && firebaseLocations[dropoffType]) {
    const hit = firebaseLocations[dropoffType][dropoffId];
    if (hit) {
      dropoffFee = parseFloat(hit.dropoff_charge || 0);
      locationExtra += parseFloat(hit.extras || 0);
      const dPC = $('#dropoff_postcode');
      if (dPC) dPC.value = hit.post_code || '';
    }
  }

  const parkingEl = $('#parking');
  const extraEl = $('#extra');
  if (parkingEl) parkingEl.value = (pickupFee + dropoffFee).toFixed(2);
  if (extraEl) extraEl.value = locationExtra.toFixed(2);

  if (typeof window.calculateTotal === 'function') {
    window.calculateTotal(true);
  }
}
window.recalcFeesAndTotal = recalcFeesAndTotal;

document.addEventListener('DOMContentLoaded', function() {
  const extractPostcodeFromAddress = (address) => {
    if (!address) return '';
    const postcodeRegex = /\b[A-Z]{1,2}\d{1,2}[A-Z]?\s*\d?[A-Z]{0,2}\b/i;
    const match = address.match(postcodeRegex);
    return match ? match[0].toUpperCase().trim() : '';
  };
  const pickupAddr = document.getElementById('pickup_address')?.value?.trim();
  if (pickupAddr) {
    const pickupPC = extractPostcodeFromAddress(pickupAddr);
    const pEl = document.getElementById('pickup_postcode');
    if (pEl) pEl.value = pickupPC;
  }
  const dropoffAddr = document.getElementById('dropoff_address')?.value?.trim();
  if (dropoffAddr) {
    const dropoffPC = extractPostcodeFromAddress(dropoffAddr);
    const dEl = document.getElementById('dropoff_postcode');
    if (dEl) dEl.value = dropoffPC;
  }

  preloadAllLocations().then(() => {
    const pickupTypeEl = $('input[name="pickup_type"]:checked');
    const dropoffTypeEl = $('input[name="dropoff_type"]:checked');
    if (pickupTypeEl) populateDatalist(pickupTypeEl.value, 'pickup_list');
    if (dropoffTypeEl) populateDatalist(dropoffTypeEl.value, 'dropoff_list');
    if (!window.IS_EDIT_MODE) {
      setTimeout(() => recalcFeesAndTotal(true), 300);
    }
  });

  document.querySelectorAll('input[name="pickup_type"]').forEach(r =>
    r.addEventListener('change', e => {
      window.markPricingInteraction?.();
      populateDatalist(e.target.value, 'pickup_list');
    })
  );
  document.querySelectorAll('input[name="dropoff_type"]').forEach(r =>
    r.addEventListener('change', e => {
      window.markPricingInteraction?.();
      populateDatalist(e.target.value, 'dropoff_list');
    })
  );

  $('#pickup_address')?.addEventListener('input', (e) => {
    const val = e.target.value;
    const type = $('input[name="pickup_type"]:checked')?.value;
    const match = Object.values(firebaseLocations[type] || {}).find(item =>
      val.includes(item.post_code) || val.includes(item.address)
    );
    if (match) {
      const pPC = $('#pickup_postcode');
      if (pPC) pPC.value = match.post_code || '';
      e.target._firebaseSelected = true;
      window.markPricingInteraction?.();
      recalcFeesAndTotal(true);
      if (typeof window.debouncedRecalculateAll === 'function') {
        window.debouncedRecalculateAll();
      } else {
        if (typeof window.fetchPrice === 'function') window.fetchPrice();
        if (typeof updateRoute === 'function') updateRoute();
      }
    } else {
      e.target._firebaseSelected = false;
    }
  });

  $('#dropoff_address')?.addEventListener('input', (e) => {
    const val = e.target.value;
    const type = $('input[name="dropoff_type"]:checked')?.value;
    const match = Object.values(firebaseLocations[type] || {}).find(item =>
      val.includes(item.post_code) || val.includes(item.address)
    );
    if (match) {
      const dPC = $('#dropoff_postcode');
      if (dPC) dPC.value = match.post_code || '';
      e.target._firebaseSelected = true;
      window.markPricingInteraction?.();
      recalcFeesAndTotal(true);
      if (typeof window.debouncedRecalculateAll === 'function') {
        window.debouncedRecalculateAll();
      } else {
        if (typeof window.fetchPrice === 'function') window.fetchPrice();
        if (typeof updateRoute === 'function') updateRoute();
      }
    } else {
      e.target._firebaseSelected = false;
    }
  });
});
// Add radio change listeners to recalc fees
document.querySelectorAll('input[name="pickup_type"], input[name="dropoff_type"]').forEach(r => {
  r.addEventListener('change', () => {
    window.markPricingInteraction?.();
    setTimeout(() => recalcFeesAndTotal(true), 100); // Delay to ensure checked state is updated
  });
});
document.addEventListener('DOMContentLoaded', function() {
  const swapBtn = document.getElementById('swap-btn');
 
  const pickupAddress = document.getElementById('pickup_address');
  const dropoffAddress = document.getElementById('dropoff_address');
 
  swapBtn.addEventListener('click', function() {
    // --- Pickup fields ---
    const pickupType = document.querySelector('input[name="pickup_type"]:checked');
    const pickupPostcode = document.getElementById('pickup_postcode');
    const pickupLat = document.getElementById('pickup_lat');
    const pickupLong = document.getElementById('pickup_long');
    // --- Dropoff fields ---
    const dropoffType = document.querySelector('input[name="dropoff_type"]:checked');
    const dropoffPostcode = document.getElementById('dropoff_postcode');
    const dropLat = document.getElementById('drop_lat');
    const dropLong = document.getElementById('drop_long');
    // --- Animate both fields ---
    pickupAddress.classList.add('slide-left');
    dropoffAddress.classList.add('slide-right');
    // Wait for animation, then swap values
    setTimeout(() => {
      // Swap address values
      const tempAddress = pickupAddress.value;
      pickupAddress.value = dropoffAddress.value;
      dropoffAddress.value = tempAddress;
      // Swap hidden fields
      const tempPostcode = pickupPostcode.value;
      const tempLat = pickupLat.value;
      const tempLong = pickupLong.value;
      pickupPostcode.value = dropoffPostcode.value;
      pickupLat.value = dropLat.value;
      pickupLong.value = dropLong.value;
      dropoffPostcode.value = tempPostcode;
      dropLat.value = tempLat;
      dropLong.value = tempLong;
      // Swap radio selections (no need to deselect explicitly; setting checked handles it)
      if (pickupType && dropoffType) {
        const originalPickupTypeValue = pickupType.value;
        const originalDropoffTypeValue = dropoffType.value;
        // Set new states
        const newPickupRadio = document.querySelector(`input[name="pickup_type"][value="${originalDropoffTypeValue}"]`);
        const newDropoffRadio = document.querySelector(`input[name="dropoff_type"][value="${originalPickupTypeValue}"]`);
        if (newPickupRadio) newPickupRadio.checked = true;
        if (newDropoffRadio) newDropoffRadio.checked = true;
        // Dispatch change events to trigger listeners (populate and recalc)
        if (newPickupRadio) newPickupRadio.dispatchEvent(new Event('change'));
        if (newDropoffRadio) newDropoffRadio.dispatchEvent(new Event('change'));
      }
      // Remove animations
      pickupAddress.classList.remove('slide-left');
      dropoffAddress.classList.remove('slide-right');
      // Highlight swapped inputs briefly
      pickupAddress.classList.add('bg-warning', 'bg-opacity-25');
      dropoffAddress.classList.add('bg-warning', 'bg-opacity-25');
      setTimeout(() => {
        pickupAddress.classList.remove('bg-warning', 'bg-opacity-25');
        dropoffAddress.classList.remove('bg-warning', 'bg-opacity-25');
      }, 1000);
      // ✅ Re-run price calculation function
      if (typeof window.fetchPrice === 'function') {
        window.markPricingInteraction?.();
        setTimeout(() => {
          window.fetchPrice(); // re-hit after animation
          // Extra delay for any async from radio changes
          setTimeout(() => {
            window.recalcFeesAndTotal(); // Use global
            if (typeof window.calculateTotal === 'function') window.calculateTotal();
          }, 200);
        }, 400); // slight delay to match animation timing
      }
    }, 250); // Match animation duration
  });
});
</script>

<script>
var map, directionsService, directionsRenderer;

function extractPostcodeFromAddress(address) {
  if (!address) return '';
  const postcodeRegex = /\b[A-Z]{1,2}\d{1,2}[A-Z]?\s*\d?[A-Z]{0,2}\b/i;
  const match = address.match(postcodeRegex);
  return match ? match[0].toUpperCase().trim() : '';
}
window.extractPostcodeFromAddress = extractPostcodeFromAddress;

function getMapWaypoints() {
  const vias = [];
  document.querySelectorAll('input[name="via_addresses[]"]').forEach(input => {
    const val = input.value.trim();
    if (val) {
      vias.push({ location: val, stopover: true });
    }
  });
  return vias;
}

window.initRouteMap = function() {
  const mapElement = document.getElementById("routeMap");
  if (!mapElement) return;
  if (!window.google || !window.google.maps) return;

  if (!map) {
    map = new google.maps.Map(mapElement, {
      zoom: 8,
      center: { lat: 51.5074, lng: -0.1278 }, // London
      mapTypeControl: true,
      streetViewControl: false,
    });
  }

  if (!directionsService) {
    directionsService = new google.maps.DirectionsService();
  }

  if (!directionsRenderer) {
    directionsRenderer = new google.maps.DirectionsRenderer({
      map: map,
      suppressMarkers: false,
    });
  } else {
    directionsRenderer.setMap(map);
  }

  // Draw initial route if addresses exist
  setTimeout(updateRoute, 200);
};

function updateRoute() {
  const pickupEl = document.getElementById('pickup_address');
  const dropoffEl = document.getElementById('dropoff_address');
  if (!pickupEl || !dropoffEl) return;

  const origin = pickupEl.value.trim();
  const destination = dropoffEl.value.trim();
  const waypoints = getMapWaypoints();

  if (!origin || !destination) {
    if (directionsRenderer) {
      directionsRenderer.set('directions', null);
    }
    return;
  }

  if (!directionsService || !directionsRenderer) {
    if (window.google && window.google.maps && typeof window.initRouteMap === 'function') {
      window.initRouteMap();
    }
    if (!directionsService || !directionsRenderer) {
      return;
    }
  }

  directionsService.route(
    {
      origin: origin,
      destination: destination,
      waypoints: waypoints,
      travelMode: google.maps.TravelMode.DRIVING,
      optimizeWaypoints: false,
    },
    function (response, status) {
      if (status === google.maps.DirectionsStatus.OK) {
        directionsRenderer.setDirections(response);
        if (map) google.maps.event.trigger(map, 'resize');
      } else {
        // Fallback: try routing with extracted postcodes if full text fails
        const originPC = extractPostcodeFromAddress(origin);
        const destPC = extractPostcodeFromAddress(destination);
        if (originPC && destPC && (originPC !== origin || destPC !== destination)) {
          directionsService.route(
            {
              origin: originPC,
              destination: destPC,
              waypoints: waypoints,
              travelMode: google.maps.TravelMode.DRIVING,
              optimizeWaypoints: false,
            },
            function (fallbackResponse, fallbackStatus) {
              if (fallbackStatus === google.maps.DirectionsStatus.OK) {
                directionsRenderer.setDirections(fallbackResponse);
                if (map) google.maps.event.trigger(map, 'resize');
              } else {
                console.warn("Directions fallback failed due to " + fallbackStatus);
              }
            }
          );
        } else {
          console.warn("Directions request failed due to " + status);
        }
      }
    }
  );
}

// ✅ Update route whenever address is selected (from TaxiBase)
document.addEventListener("taxibase:select", function () {
  updateRoute();
});

document.addEventListener('DOMContentLoaded', function() {
  if (window.google && window.google.maps) {
    window.initRouteMap();
  }
});
</script>
<!-- ✅ Load Google Maps JS API -->
<script async defer
  src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&callback=initRouteMap&libraries=places">
</script>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof flatpickr !== 'function') return;

    flatpickr('#pickup_date', {
        mode: 'single',
        dateFormat: 'Y-m-d',
        disableMobile: true,
        clickOpens: true
    });
});
</script>
<script>
    const IS_EDIT_MODE = @json(isset($booking));
    window.globalAutocompleteApiKey = '';
    window.viaFieldCounter = {{ isset($existingVias) ? count($existingVias) : 0 }};

function extractPostcodeFromAddress(address) {
  if (!address) return '';
  const postcodeRegex = /\b[A-Z]{1,2}\d{1,2}[A-Z]?\s*\d?[A-Z]{0,2}\b/i;
  const match = address.match(postcodeRegex);
  return match ? match[0].toUpperCase().trim() : '';
}

function getPricingViaPostcodes() {
    const viaInputs = document.querySelectorAll('input[name="via_addresses[]"]');
    const viaList = [];
    viaInputs.forEach((input) => {
        const val = input.value.trim();
        if (val) {
            const pc = extractPostcodeFromAddress(val);
            viaList.push(pc ? pc : val);
        }
    });
    return viaList;
}

document.addEventListener("DOMContentLoaded", function () {
    var vehicleSelect = document.querySelector('select[name="vehicle_id"]');
    var pickupInput = document.querySelector('input[name="pickup_address"]');
    var dropoffInput = document.querySelector('input[name="dropoff_address"]');
    var priceInput = document.querySelector('#fare');
    var mileageInput = document.querySelector('#mileage');
    const priceLoader = document.getElementById('price-loader-container');

    function debounce(fn, delay) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => fn.apply(this, args), delay);
        };
    }

    window.latestPriceRequestId = 0;
    let userHasInteracted = false;

    window.markPricingInteraction = function() {
        window.userHasInteracted = true;
        userHasInteracted = true;
    };

    window.calculateTotal = function(force = false) {
        if (window.IS_EDIT_MODE && !window.userHasInteracted && !force) {
            return;
        }
        const fareInput = document.getElementById("fare");
        const totalInput = document.getElementById("price");
        const parkingInput = document.getElementById("parking");
        const waitingInput = document.getElementById("waiting_fee");
        const extraInput = document.getElementById("extra");
        const childSeat = document.getElementById("child_seat");
        if (!fareInput || !totalInput) return;

        const fare = parseFloat(fareInput.value) || 0;
        const parking = parseFloat(parkingInput ? parkingInput.value : 0) || 0;
        const waiting = parseFloat(waitingInput ? waitingInput.value : 0) || 0;
        const extra = parseFloat(extraInput ? extraInput.value : 0) || 0;
        const seat = (childSeat && childSeat.checked) ? 5 : 0;
        const total = fare + parking + waiting + extra + seat;
        totalInput.value = Math.ceil(total);
    };

    window.priceClientCache = window.priceClientCache || new Map();
    let priceAbortController = null;

    function setPriceLoadingState(isLoading) {
        const pill = document.getElementById('pricing-status-pill');
        const loader = document.getElementById('price-loader-container');
        const submitBtn = document.querySelector('#booking-form button[type="submit"]');

        if (isLoading) {
            if (pill) pill.classList.remove('d-none');
            if (loader) loader.style.display = 'inline-flex';
            if (submitBtn) {
                submitBtn.dataset.originalHtml = submitBtn.dataset.originalHtml || submitBtn.innerHTML;
                submitBtn.disabled = true;
            }
        } else {
            if (pill) pill.classList.add('d-none');
            if (loader) loader.style.display = 'none';
            if (submitBtn && !window.formIsSubmitting) {
                submitBtn.disabled = false;
            }
        }
    }
    window.setPriceLoadingState = setPriceLoadingState;

    async function doFetchPrice() {
        const requestId = ++window.latestPriceRequestId;
        if (!vehicleSelect || !pickupInput || !dropoffInput) return;

        var vehicleId = vehicleSelect.value;
        var pickupAddress = pickupInput.value.trim();
        var dropoffAddress = dropoffInput.value.trim();
        var pickupPostcode = extractPostcodeFromAddress(pickupAddress) || pickupAddress;
        var dropoffPostcode = extractPostcodeFromAddress(dropoffAddress) || dropoffAddress;
        var vias = getPricingViaPostcodes();
        var selected = vehicleSelect.options[vehicleSelect.selectedIndex];
        var vehicleMake = selected ? selected.getAttribute("data-make") : null;

        var pickupDate = document.getElementById('pickup_date')?.value || '';
        var pickupTime = document.getElementById('pickup_time')?.value || '';

        if (priceAbortController) {
            priceAbortController.abort();
            priceAbortController = null;
        }

        if (vehicleId && pickupPostcode && dropoffPostcode && pickupAddress.length >= 3 && dropoffAddress.length >= 3) {
            let url = `/admin/booking/get-price?vehicle_id=${encodeURIComponent(vehicleMake)}&pickup=${encodeURIComponent(pickupPostcode)}&dropoff=${encodeURIComponent(dropoffPostcode)}&pickup_date=${encodeURIComponent(pickupDate)}&pickup_time=${encodeURIComponent(pickupTime)}`;
            vias.forEach(v => url += `&vias[]=${encodeURIComponent(v)}`);

            // Check client-side instant cache
            if (window.priceClientCache.has(url)) {
                const data = window.priceClientCache.get(url);
                if (data.success) {
                    if (priceInput) priceInput.value = data.price;
                    if (mileageInput) mileageInput.value = data.journey_distance;
                    window.calculateTotal(true);
                    setPriceLoadingState(false);
                    return;
                }
            }

            setPriceLoadingState(true);
            priceAbortController = new AbortController();

            try {
                const response = await fetch(url, { signal: priceAbortController.signal });
                const data = await response.json();

                if (requestId !== window.latestPriceRequestId) return;

                if (data.success) {
                    window.priceClientCache.set(url, data);
                    if (priceInput) priceInput.value = data.price;
                    if (mileageInput) mileageInput.value = data.journey_distance;
                    window.calculateTotal(true);
                } else {
                    console.error("Price calculation failed:", data.message);
                }
            } catch (error) {
                if (error.name !== 'AbortError' && requestId === window.latestPriceRequestId) {
                    console.error("Error fetching price:", error);
                }
            } finally {
                if (requestId === window.latestPriceRequestId) {
                    setPriceLoadingState(false);
                }
            }
        } else {
            setPriceLoadingState(false);
            if (priceInput) priceInput.value = '';
            if (mileageInput) mileageInput.value = '';
            window.calculateTotal(true);
        }
    }

    window.fetchPrice = async function(force = false) {
        if (window.IS_EDIT_MODE && !window.userHasInteracted && !force) {
            return;
        }
        return doFetchPrice();
    };

    function recalculateAll(force = false) {
        if (typeof updateRoute === 'function') updateRoute();
        if (typeof window.fetchPrice === 'function') window.fetchPrice(force);
        if (typeof window.recalcFeesAndTotal === 'function') window.recalcFeesAndTotal(force);
    }
    window.recalculateAll = recalculateAll;

    const debouncedRecalculateAll = debounce(function() {
        recalculateAll(true);
    }, 450);
    window.debouncedRecalculateAll = debouncedRecalculateAll;
    window.debouncedUpdateRoute = debouncedRecalculateAll;

    function handleAddressInput(e) {
        window.markPricingInteraction();
        const val = e.target.value.trim();
        const pc = extractPostcodeFromAddress(val);
        if (e.target.id === 'pickup_address') {
            const pPC = document.getElementById('pickup_postcode');
            if (pPC && pc) pPC.value = pc;
        } else if (e.target.id === 'dropoff_address') {
            const dPC = document.getElementById('dropoff_postcode');
            if (dPC && pc) dPC.value = pc;
        } else if (e.target.name === 'via_addresses[]') {
            const viaId = e.target.id;
            const viaPC = document.getElementById(`${viaId}_postcode`);
            if (viaPC && pc) viaPC.value = pc;
        }
        debouncedRecalculateAll();
    }

    function handleAddressBlur() {
        window.markPricingInteraction();
        recalculateAll(true);
    }

    // Attach listeners for pickup, dropoff, vehicle, date, time
    if (pickupInput) {
        pickupInput.addEventListener('input', handleAddressInput);
        pickupInput.addEventListener('blur', handleAddressBlur);
    }
    if (dropoffInput) {
        dropoffInput.addEventListener('input', handleAddressInput);
        dropoffInput.addEventListener('blur', handleAddressBlur);
    }
    if (vehicleSelect) {
        vehicleSelect.addEventListener('change', function() {
            window.markPricingInteraction();
            recalculateAll(true);
        });
    }

    document.getElementById('pickup_date')?.addEventListener('change', function() {
        window.markPricingInteraction();
        recalculateAll(true);
    });
    document.getElementById('pickup_time')?.addEventListener('change', function() {
        window.markPricingInteraction();
        recalculateAll(true);
    });

    // Helper to attach input & blur listeners to any via input
    window.attachViaEventListeners = function(inputEl) {
        if (!inputEl) return;
        inputEl.addEventListener('input', handleAddressInput);
        inputEl.addEventListener('blur', handleAddressBlur);
    };

    // Attach listeners to all pre-existing via inputs
    document.querySelectorAll('#via-container .via-field input[name="via_addresses[]"]').forEach(input => {
        window.attachViaEventListeners(input);
    });

    // Event delegation on viaContainer for remove buttons
    const viaContainer = document.getElementById("via-container");
    if (viaContainer) {
        viaContainer.addEventListener('click', function(e) {
            const removeBtn = e.target.closest('.remove-via');
            if (removeBtn) {
                const field = removeBtn.closest('.via-field');
                if (field) {
                    field.remove();
                    window.markPricingInteraction();
                    recalculateAll(true);
                }
            }
        });
    }

    // Function to add a new via field
    window.addNewViaField = function() {
        const container = document.getElementById("via-container");
        if (!container) return;

        window.viaFieldCounter = (window.viaFieldCounter || 0) + 1;
        const viaId = `via_${window.viaFieldCounter}_${Date.now()}`;
        const wrapper = document.createElement("div");
        wrapper.classList.add("via-field");
        wrapper.innerHTML = `
            <div class="position-relative">
              <input type="text" name="via_addresses[]" id="${viaId}"
                     class="form-control" placeholder="Type your address or postcode" autocomplete="off">
              <button type="button" class="remove-via" title="Remove">
                  <i class="bi bi-x"></i>
              </button>
            </div>
            <input type="hidden" id="${viaId}_postcode" name="${viaId}_postcode">
            <input type="hidden" id="${viaId}_lat" name="${viaId}_lat">
            <input type="hidden" id="${viaId}_long" name="${viaId}_long">
        `;
        container.appendChild(wrapper);

        const newViaInput = wrapper.querySelector('input[name="via_addresses[]"]');
        window.attachViaEventListeners(newViaInput);
        if (newViaInput) newViaInput.focus();

        if (typeof AddressAutocomplete !== 'undefined') {
            new AddressAutocomplete({
                fieldId: viaId,
            postcodeFieldId: `${viaId}_postcode`,
                latFieldId: `${viaId}_lat`,
                longFieldId: `${viaId}_long`,
                onSelect: function () {
                    document.dispatchEvent(new CustomEvent('taxibase:select', { detail: { fieldId: viaId } }));
                    window.markPricingInteraction();
                    recalculateAll(true);
                }
            });
        }
    };

    // Attach Add Via Button immediately
    const addViaBtn = document.getElementById("add-via");
    if (addViaBtn) {
        addViaBtn.addEventListener("click", function(e) {
            e.preventDefault();
            window.addNewViaField();
        });
    }

    // Initial calculation on load
    window.calculateTotal();
    setTimeout(updateRoute, 1000);
});
</script>
@endpush

{{-- ✅ TaxiBase Address Autocomplete Integration --}}
@push('scripts')
<script>
// Define the drop-in replacement class for AddressAutocomplete
class AddressAutocomplete {
    constructor(options) {
        this.field = document.getElementById(options.fieldId);
        this.searchUrl = @json(route('address.search'));
        this.postcodeField = document.getElementById(options.postcodeFieldId);
        this.latField = document.getElementById(options.latFieldId);
        this.longField = document.getElementById(options.longFieldId);
        this.onSelectCallback = options.onSelect;
        this.abortController = null;

        if (this.field) {
            this.init();
        }
    }

    init() {
        this.wrapper = document.createElement('div');
        this.wrapper.style.position = 'relative';
        this.field.parentNode.insertBefore(this.wrapper, this.field);
        this.wrapper.appendChild(this.field);

        this.listContainer = document.createElement('ul');
        this.listContainer.style.cssText = 'position:absolute; top:100%; left:0; right:0; background:var(--cc-bg-card); color:var(--cc-text-primary); border:1px solid var(--cc-input-border); border-radius:4px; z-index:1000; list-style:none; padding:0; margin:4px 0 0 0; display:none; max-height:250px; overflow-y:auto; box-shadow:0 4px 6px rgba(0,0,0,0.1);';
        this.wrapper.appendChild(this.listContainer);

        let debounceTimer;

        this.field.addEventListener('input', () => {
            clearTimeout(debounceTimer);

            if (this.field._firebaseSelected) {
                this.listContainer.style.display = 'none';
                this.field._firebaseSelected = false;
                return;
            }

            const query = this.field.value.trim();
            if (query.length < 3) {
                this.listContainer.style.display = 'none';
                if (this.abortController) {
                    this.abortController.abort();
                    this.abortController = null;
                }
                return;
            }

            debounceTimer = setTimeout(() => this.fetchOSPlaces(query), 350);
        });

        document.addEventListener('click', (e) => {
            if (!this.wrapper.contains(e.target)) {
                this.listContainer.style.display = 'none';
            }
        });
    }

    async fetchOSPlaces(query) {
        if (this.abortController) {
            this.abortController.abort();
        }
        this.abortController = new AbortController();

        const url = `${this.searchUrl}?query=${encodeURIComponent(query)}`;

        try {
            const response = await fetch(url, { signal: this.abortController.signal, headers: { Accept: 'application/json' } });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Address search is unavailable. Please try again.');
            this.renderDropdown(data.results || []);
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('Address search failed:', error);
                this.showError(error.message || 'Address search is unavailable. Please try again.');
            }
        }
    }

    showError(message) {
        this.listContainer.innerHTML = '';
        const item = document.createElement('li');
        item.textContent = message;
        item.setAttribute('role', 'status');
        item.style.cssText = 'padding:10px; color:var(--cc-autocomplete-error); font-size:13px;';
        this.listContainer.appendChild(item);
        this.listContainer.style.display = 'block';
    }

    renderDropdown(results) {
        this.listContainer.innerHTML = '';
        
        if (results.length === 0) {
            this.listContainer.style.display = 'none';
            return;
        }

        results.forEach(item => {
            const place = item.DPA || item.LPI;
            if (!place) return;

            const addressParts = [
                place.ORGANISATION_NAME,
                place.BUILDING_NAME,
                place.BUILDING_NUMBER,
                place.THOROUGHFARE_NAME,
                place.POST_TOWN,
                place.POSTCODE
            ].filter(Boolean);

            const fullAddress = place.ADDRESS || addressParts.join(', ');

            const li = document.createElement('li');
            li.style.cssText = 'padding: 10px; cursor: pointer; border-bottom: 1px solid var(--cc-border); color:var(--cc-text-primary); font-size: 14px;';
            li.textContent = fullAddress;

            li.addEventListener('mouseenter', () => li.style.backgroundColor = 'var(--cc-autocomplete-hover)');
            li.addEventListener('mouseleave', () => li.style.backgroundColor = 'transparent');

            li.addEventListener('mousedown', (e) => {
                e.preventDefault();
                
                this.field.value = fullAddress;
                if (this.postcodeField) this.postcodeField.value = place.POSTCODE || '';
                if (this.latField) this.latField.value = place.LAT || '';
                if (this.longField) this.longField.value = place.LNG || '';

                this.listContainer.style.display = 'none';
                window.markPricingInteraction?.();

                if (typeof this.onSelectCallback === 'function') {
                    this.onSelectCallback();
                } else if (typeof window.recalculateAll === 'function') {
                    window.recalculateAll(true);
                }
            });

            this.listContainer.appendChild(li);
        });

        this.listContainer.style.display = 'block';
    }
}

document.addEventListener('DOMContentLoaded', async function() {
    function notifyAddressSelected(fieldId) {
        document.dispatchEvent(new CustomEvent('taxibase:select', { detail: { fieldId } }));
    }

    // Pickup autocomplete
    new AddressAutocomplete({
        fieldId: 'pickup_address',
        postcodeFieldId: 'pickup_postcode',
        latFieldId: 'pickup_lat',
        longFieldId: 'pickup_long',
        onSelect: function () {
            notifyAddressSelected('pickup_address');
            window.markPricingInteraction?.();
            window.recalculateAll?.(true);
        }
    });

    // Dropoff autocomplete
    new AddressAutocomplete({
        fieldId: 'dropoff_address',
        postcodeFieldId: 'dropoff_postcode',
        latFieldId: 'drop_lat',
        longFieldId: 'drop_long',
        onSelect: function () {
            notifyAddressSelected('dropoff_address');
            window.markPricingInteraction?.();
            window.recalculateAll?.(true);
        }
    });

    // Initialize autocompletes for pre-existing via fields
    document.querySelectorAll('#via-container .via-field input[name="via_addresses[]"]').forEach((input, index) => {
        const viaId = input.id || `via_${index}`;
        new AddressAutocomplete({
            fieldId: viaId,
            postcodeFieldId: `${viaId}_postcode`,
            latFieldId: `${viaId}_lat`,
            longFieldId: `${viaId}_long`,
            onSelect: function () {
                notifyAddressSelected(viaId);
                window.markPricingInteraction?.();
                window.recalculateAll?.(true);
            }
        });
    });
});

window.applyFirebaseCharges = function() {
  window.markPricingInteraction?.();
  if (typeof window.recalcFeesAndTotal === 'function') {
    window.recalcFeesAndTotal(true);
  }
};

// after Taxibase setup
['pickup_postcode','dropoff_postcode'].forEach(id=>{
  const el = document.getElementById(id);
  if (el) {
    el.addEventListener('change', () => window.applyFirebaseCharges());
    el.addEventListener('blur', () => window.applyFirebaseCharges());
  }
});

document.querySelectorAll('input[name="pickup_type"], input[name="dropoff_type"]').forEach(r=>{
  r.addEventListener('change', () => window.applyFirebaseCharges());
});

document.getElementById('pickup_options')?.addEventListener('change', () => window.applyFirebaseCharges());
document.getElementById('dropoff_options')?.addEventListener('change', () => window.applyFirebaseCharges());
</script>
{{-- ✅ Total Price Calculation (INTEGRATED into fetchPrice script) --}}
<script>
document.addEventListener("DOMContentLoaded", function () {
    // ✅ Additional listeners for manual changes to fare/parking/etc.
    const fareInput = document.getElementById("fare");
    const parkingInput = document.getElementById("parking");
    const waitingInput = document.getElementById("waiting_fee");
    const extraInput = document.getElementById("extra");
    const childSeat = document.getElementById("child_seat");
    [fareInput, parkingInput, waitingInput, extraInput, childSeat].forEach(el => {
        if (el) {
            el.addEventListener("input", function() {
                window.markPricingInteraction?.();
                if (typeof window.calculateTotal === 'function') window.calculateTotal(true);
            });
            el.addEventListener("change", function() {
                window.markPricingInteraction?.();
                if (typeof window.calculateTotal === 'function') window.calculateTotal(true);
            });
        }
    });
    // Initial calculation on load only for new bookings (not edit mode)
    if (!window.IS_EDIT_MODE && typeof window.calculateTotal === 'function') {
        setTimeout(() => window.calculateTotal(true), 500);
    }
});
</script>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const storageKey = 'callswitch:booking-phone';

    const callerPhone =
        sessionStorage.getItem(storageKey);

    const phoneInput =
        document.querySelector(
            'input[name="phone_no"]'
        );

    if (callerPhone && phoneInput) {
        /*
         * Existing value overwrite nahi hogi.
         * Create screen par blank field auto-fill hogi.
         */
        if (phoneInput.value.trim() === '') {
            phoneInput.value = callerPhone;

            phoneInput.dispatchEvent(
                new Event('input', {
                    bubbles: true
                })
            );

            phoneInput.dispatchEvent(
                new Event('change', {
                    bubbles: true
                })
            );
        }

        sessionStorage.removeItem(storageKey);
    }
});
</script>
@endpush
