@extends('layouts.default')
@section('meta')
    <title>{{ $title ?? 'Airport Transfer' }} - {{ config('app.name') }}</title>
    <meta content="Book a private Bali airport transfer or a private car charter with driver and fuel." name="description">
    <meta content="tour bali, package tour, bali driver, private driver" name="keywords">
@endsection
@section('content')

    <!-- Page Title -->
    <div class="page-title dark-background" data-aos="fade" style="background-image: url(/assets/img/banner/{{ $banner ?? 'act.webp' }});">
      <div class="container position-relative">
        <h1>AIRPORT TRANSFER &amp; CAR CHARTER</h1>
        <p>Looking for a comfortable and reliable airport transfer or private car charter in Bali?</p>
        <nav class="breadcrumbs">
          <ol>
            <li><a href="{{ route('home') }}">Home</a></li>
            <li class="current">Airport Transfer</li>
          </ol>
        </nav>
      </div>
    </div><!-- End Page Title -->
    
    <!-- Travel Tours Section -->
    <section id="travel-tours" class="travel-tours section">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        @php $charterActive = old('booking_type') === 'charter'; @endphp
        <ul class="nav nav-tabs justify-content-center mb-4" id="transport-tabs" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link {{ $charterActive ? '' : 'active' }}" id="airport-tab" data-bs-toggle="tab" data-bs-target="#airport-panel" type="button" role="tab" aria-controls="airport-panel" aria-selected="{{ $charterActive ? 'false' : 'true' }}">Airport Transfer</button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link {{ $charterActive ? 'active' : '' }}" id="charter-tab" data-bs-toggle="tab" data-bs-target="#charter-panel" type="button" role="tab" aria-controls="charter-panel" aria-selected="{{ $charterActive ? 'true' : 'false' }}">Bali Private Car Charter with Driver &amp; Fuel</button>
          </li>
        </ul>
        <div class="tab-content">
        <div class="tab-pane fade {{ $charterActive ? '' : 'show active' }}" id="airport-panel" role="tabpanel" aria-labelledby="airport-tab" tabindex="0">
        <div class="row gy-4" data-aos="fade-up" data-aos-delay="200">
          <div class="col-lg-7 mb-4 mb-lg-0">
            <h2>Airport Transfer</h2>
            <p>Start from IDR 0K</p>
            <p>Enjoy a convenient, safe, and comfortable airport transfer service with Bali Scenic Tour. Our friendly professional drivers will be ready to welcome you at Ngurah Rai International Airport and take you directly to your hotel, villa, or preferred destination.</p>
            <p>Whether you're traveling solo, as a couple, with family, or in a group, we make your arrival in Bali smooth, easy and comfortable.</p>
            <h3>Our Service Includes</h3>
            <ul>
              <li>Private airport pick-up and drop-off</li>
              <li>Friendly and professional local drivers</li>
              <li>Comfortable and clean vehicles</li>
              <li>Direct transfer to your hotel or villa</li>
              <li>Flight arrival monitoring</li>
              <li>Personalized pick-up service</li>
            </ul>
            <p>PRICE STARTS FROM IDR 0K / CAR</p>
            <p>Final price depends on your destination, vehicle type, and number of passengers.</p>
            <p>Bali Scenic<br>Explore Bali Your Way.</p>
            <p>Book your airport transfer with us and start your Bali holiday the right way!</p>
            <div class="table-responsive">
              @php $currency = session('currency', 'USD'); @endphp
              <table class="table table-striped table-bordered align-middle">
                <caption class="caption-top">Airport transfer prices ({{ $currency }} per vehicle)</caption>
                <thead class="table-light">
                  <tr>
                    <th scope="col">Destination</th>
                    <th scope="col">One-way price</th>
                    <th scope="col">Return price</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse (($transferAreas ?? collect()) as $area)
                    <tr>
                      <td>{{ ucwords($area->name) }}</td>
                      <td>{{ $area->trf_oneway > 0 ? $currency.' '.number_format(convertPrice($area->trf_oneway, $currency), 0) : 'Please enquire' }}</td>
                      <td>{{ $area->trf_return > 0 ? $currency.' '.number_format(convertPrice($area->trf_return, $currency), 0) : 'Please enquire' }}</td>
                    </tr>
                  @empty
                    <tr><td colspan="3" class="text-center">Transfer prices are not available yet. Please enquire.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            <div class="alert alert-warning small mb-0" role="note"><strong>Remark:</strong> Prices are per vehicle and may vary by pickup time, exact destination, and passenger or luggage requirements. Please enquire for return-trip pricing and confirm the final fare when booking.</div>
          </div>

          <div class="col-lg-5">
            <div class="card h-100">
              <div class="card-body">
                <h3 class="card-title mb-4">Book Your Transfer</h3>
                @if (!$charterActive && $errors->any())
                  <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                  </div>
                @endif
                <form method="POST" action="{{ route('transfer.store') }}">
                  @csrf
                  <input type="hidden" name="token" value="{{ $charterActive ? $token : old('token', $token) }}">
                  <div class="mb-3">
                    <label for="transfer-name" class="form-label">Full name</label>
                    <input type="text" class="form-control" id="transfer-name" name="name" value="{{ old('name') }}" maxlength="255" autocomplete="name" required>
                  </div>
                  <div class="mb-3">
                    <label for="transfer-email" class="form-label">Email address</label>
                    <input type="email" class="form-control" id="transfer-email" name="email" value="{{ old('email') }}" maxlength="100" autocomplete="email" required>
                  </div>
                  <div class="mb-3">
                    <label for="transfer-mobile" class="form-label">Mobile number</label>
                    <input type="tel" class="form-control" id="transfer-mobile" name="mobile" value="{{ old('mobile') }}" maxlength="50" autocomplete="tel" required>
                  </div>
                  <div class="mb-3">
                    <label for="transfer-booking-type" class="form-label">Booking type</label>
                    <select class="form-select" id="transfer-booking-type" name="booking_type" required>
                      <option value="" @selected(!old('booking_type')) disabled>Select a booking type</option>
                      <option value="arrival" @selected(old('booking_type') === 'arrival')>Airport arrival (pickup)</option>
                      <option value="departure" @selected(old('booking_type') === 'departure')>Airport departure (drop-off)</option>
                    </select>
                  </div>
                  <div class="mb-3">
                    <label for="transfer-destination" class="form-label">Destination</label>
                    <input type="text" class="form-control" id="transfer-destination" name="destination" value="{{ old('destination') }}" maxlength="2000" placeholder="e.g. Kuta, Seminyak, Ubud" autocomplete="off" required>
                    <small id="transfer-destination-message" class="text-danger" role="status" aria-live="polite" hidden></small>
                  </div>
                  <div class="mb-3">
                    <label for="transfer-date" class="form-label">Pickup date</label>
                    <input type="date" class="form-control" id="transfer-date" name="pickup_date" value="{{ old('pickup_date') }}" min="{{ now()->toDateString() }}" required>
                  </div>
                  <div class="mb-3">
                    <label for="transfer-flight-number" class="form-label">Flight number</label>
                    <input type="text" class="form-control" id="transfer-flight-number" name="flight_number" value="{{ old('flight_number') }}" maxlength="50" placeholder="e.g. GA410">
                  </div>
                  <div class="mb-3">
                    <label for="transfer-arrival-time" class="form-label">Arrival time</label>
                    <input type="time" class="form-control" id="transfer-arrival-time" name="arrival_time" value="{{ old('arrival_time') }}">
                  </div>
                  <div class="mb-3">
                    <label for="transfer-passengers" class="form-label">Passengers</label>
                    <input type="number" class="form-control" id="transfer-passengers" name="passengers" min="1" max="99999" value="{{ old('passengers', 1) }}" required>
                  </div>
                  <button type="submit" class="btn btn-primary w-100">Request Booking</button>
                </form>
              </div>
            </div>
          </div>
        </div>
        </div>
        <div class="tab-pane fade {{ $charterActive ? 'show active' : '' }}" id="charter-panel" role="tabpanel" aria-labelledby="charter-tab" tabindex="0">
          <div class="row gy-4">
            <div class="col-lg-7">
              <h2>Bali Private Car Charter with Driver &amp; Fuel</h2>
              <p>Explore Bali at your own pace with our private car charter service by Bali Scenic Tour. Enjoy a comfortable and flexible journey with your own private vehicle and professional driver.</p>
              <p>Whether you want to explore Bali's famous temples, stunning waterfalls, scenic rice terraces, traditional villages, beautiful beaches or adventure activities, you can customize your own itinerary based on your interests and travel preferences.</p>
              <p>Our service includes a private air-conditioned vehicle, English-speaking driver, and fuel for your journey. Your driver will assist you throughout the trip and help make your Bali experience comfortable, convenient, and enjoyable.</p>
              <h3>What's Included</h3>
              <ul>
                <li>Private air-conditioned vehicle</li>
                <li>English-speaking driver</li>
                <li>Fuel for the entire trip</li>
                <li>Hotel pickup and drop-off within the agreed service area</li>
                <li>Flexible and customizable itinerary</li>
                <li>Private transportation, not shared with other guests</li>
              </ul>
              <h3>What's Excluded</h3>
              <ul>
                <li>Entrance tickets to tourist attractions</li>
                <li>Meals and drinks</li>
                <li>Parking fees</li>
                <li>Personal expenses</li>
                <li>Optional activities and attraction fees</li>
              </ul>
              <h3>Why Choose Bali Scenic Tour?</h3>
              <ul>
                <li>Explore Bali at your own pace</li>
                <li>Flexible destinations and sightseeing stops</li>
                <li>Comfortable and private transportation</li>
                <li>Friendly and experienced local driver</li>
                <li>No hidden fuel charges</li>
              </ul>
              <p>Book your private Bali journey today and discover the beauty of Bali with Bali Scenic Tour!</p>
            </div>
            <div class="col-lg-5">
              <div class="card">
                <div class="card-body">
                  <h3 class="card-title mb-4">Book Your Car Charter</h3>
                  @if ($charterActive && $errors->any())
                    <div class="alert alert-danger" role="alert">
                      <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                  @endif
                  <form method="POST" action="{{ route('transfer.store') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $charterActive ? old('token', $charterToken) : $charterToken }}">
                    <input type="hidden" name="booking_type" value="charter">
                    <div class="mb-3">
                      <label for="charter-name" class="form-label">Full name</label>
                      <input type="text" class="form-control" id="charter-name" name="name" value="{{ $charterActive ? old('name') : '' }}" maxlength="255" autocomplete="name" required>
                    </div>
                    <div class="mb-3">
                      <label for="charter-email" class="form-label">Email address</label>
                      <input type="email" class="form-control" id="charter-email" name="email" value="{{ $charterActive ? old('email') : '' }}" maxlength="100" autocomplete="email" required>
                    </div>
                    <div class="mb-3">
                      <label for="charter-mobile" class="form-label">Mobile number</label>
                      <input type="tel" class="form-control" id="charter-mobile" name="mobile" value="{{ $charterActive ? old('mobile') : '' }}" maxlength="50" autocomplete="tel" required>
                    </div>
                    <div class="mb-3">
                      <label for="charter-destination" class="form-label">Pickup location and planned destinations</label>
                      <textarea class="form-control" id="charter-destination" name="destination" maxlength="2000" rows="3" required>{{ $charterActive ? old('destination') : '' }}</textarea>
                    </div>
                    <div class="mb-3">
                      <label for="charter-date" class="form-label">Pickup date</label>
                      <input type="date" class="form-control" id="charter-date" name="pickup_date" value="{{ $charterActive ? old('pickup_date') : '' }}" min="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="mb-3">
                      <label for="charter-passengers" class="form-label">Passengers</label>
                      <input type="number" class="form-control" id="charter-passengers" name="passengers" min="1" max="99999" value="{{ $charterActive ? old('passengers', 1) : 1 }}" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Request Booking</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </div>
        </div>

      </div>

    </section><!-- /Travel Tours Section -->

    @if (config('services.google_maps.key'))
        <style>
            #transfer-destination {
                display: block;
                width: 100%;
                min-height: 38px;
                box-sizing: border-box;
                border: 1px solid color-mix(in srgb, var(--default-color), transparent 82%);
                border-radius: var(--bs-border-radius, 0.375rem);
                background-color: var(--surface-color);
                color: var(--default-color);
                font-family: var(--default-font);
                font-size: 1rem;
                line-height: 1.5;
                transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
            }

            #transfer-destination:focus-within {
                border-color: var(--accent-color);
                box-shadow: 0 0 0 0.25rem color-mix(in srgb, var(--accent-color), transparent 80%);
            }

            #transfer-destination::part(input) {
                box-sizing: border-box;
                min-height: 36px;
                padding: 0.375rem 0.75rem;
                border: 0;
                outline: 0;
                background: transparent;
                color: inherit;
                font: inherit;
            }

            #transfer-destination::part(prediction-list) {
                overflow: hidden;
                border: 1px solid color-mix(in srgb, var(--default-color), transparent 85%);
                border-radius: 0.5rem;
                background-color: var(--surface-color);
                box-shadow: 0 0.5rem 1rem rgba(5, 30, 35, 0.15);
                color: var(--default-color);
                font-family: var(--default-font);
            }

            #transfer-destination::part(prediction-item):hover,
            #transfer-destination::part(prediction-item-selected) {
                background-color: color-mix(in srgb, var(--accent-color), transparent 90%);
            }

            #transfer-destination::part(prediction-item-match) {
                color: var(--accent-color);
            }
        </style>
        <script>
            async function initTransferDestinationAutocomplete() {
                const { PlaceAutocompleteElement } = await google.maps.importLibrary('places');
                const destinationInput = document.getElementById('transfer-destination');
                const autocomplete = new PlaceAutocompleteElement({
                    includedRegionCodes: ['id'],
                });

                autocomplete.id = destinationInput.id;
                autocomplete.className = destinationInput.className;
                autocomplete.placeholder = destinationInput.placeholder;
                autocomplete.value = destinationInput.value;
                autocomplete.maxlength = destinationInput.maxLength;
                autocomplete.style.width = '100%';
                autocomplete.setAttribute('aria-required', 'true');
                const message = document.getElementById('transfer-destination-message');
                let detailsPending = false;

                autocomplete.addEventListener('gmp-select', async function (event) {
                    detailsPending = true;
                    autocomplete.disabled = true;
                    message.hidden = true;
                    try {
                        const place = event.placePrediction.toPlace();
                        await place.fetchFields({ fields: ['formattedAddress', 'displayName'] });
                        const name = (place.displayName || '').trim();
                        const address = (place.formattedAddress || '').trim();
                        if (!name || !address) {
                            message.textContent = 'Place details are incomplete. Please enter the name and full address manually.';
                            message.hidden = false;
                            return;
                        }
                        const addressLower = address.toLocaleLowerCase();
                        const nameLower = name.toLocaleLowerCase();
                        autocomplete.value = addressLower === nameLower || addressLower.startsWith(nameLower + ',')
                            ? address : name + ', ' + address;
                        autocomplete.removeAttribute('aria-invalid');
                        message.hidden = true;
                    } catch (error) {
                        console.error('Unable to retrieve place details.', error);
                        message.textContent = 'Unable to retrieve place details. Please enter the name and full address manually.';
                        message.hidden = false;
                    } finally {
                        detailsPending = false;
                        autocomplete.disabled = false;
                    }
                });

                autocomplete.addEventListener('gmp-error', function (event) {
                    console.error('Google Places autocomplete request failed.', event);
                    message.textContent = 'Place search is unavailable. Please enter the name and full address manually.';
                    message.hidden = false;
                });

                destinationInput.closest('form').addEventListener('submit', function (event) {
                    if (detailsPending) {
                        event.preventDefault();
                        message.textContent = 'Please wait for the place details to load.';
                        message.hidden = false;
                    } else if (!autocomplete.value.trim()) {
                        event.preventDefault();
                        autocomplete.setAttribute('aria-invalid', 'true');
                        autocomplete.focus();
                    } else if (Array.from(autocomplete.value.trim()).length > 2000) {
                        event.preventDefault();
                        message.textContent = 'The destination must not exceed 2000 characters.';
                        message.hidden = false;
                        autocomplete.focus();
                    } else {
                        destinationInput.value = autocomplete.value.trim();
                    }
                });

                destinationInput.id = 'transfer-destination-value';
                destinationInput.type = 'hidden';
                destinationInput.required = false;
                destinationInput.before(autocomplete);
            }
        </script>
        <script async defer
            src="https://maps.googleapis.com/maps/api/js?key={{ urlencode(config('services.google_maps.key')) }}&loading=async&callback=initTransferDestinationAutocomplete">
        </script>
    @endif

@stop