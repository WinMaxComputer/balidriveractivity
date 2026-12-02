@extends('layouts.default')

@section('meta')
    <title>Checkout - {{ $service->name }}</title>
@endsection

@section('content')
<div class="page-title dark-background" style="background-image: url('{{ asset('assets/img/travel/showcase-8.webp') }}');">
    <div class="container position-relative">
        <h1>Checkout</h1>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <ol>
                <li><a href="{{ route('home') }}">Home</a></li>
                <li class="current">Checkout</li>
            </ol>
        </nav>
    </div>
</div>
<section class="section py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <h2>Checkout</h2>
                <p><strong>{{ $service->name }}</strong> — <span id="checkout-unit-price">{{ $currency }} {{ number_format($displayPrice, $currency === 'USD' ? 2 : 0) }} per person</span></p>
                @if ($currencyUnavailable)
                    <div class="alert alert-warning" role="alert">The selected currency's exchange rate is unavailable. Prices are shown in USD; please select a currency again.</div>
                @elseif ($currency !== 'USD')
                    <p>Prices in {{ $currency }} are estimates. Your reservation total is recorded in USD.</p>
                @endif
                <p>Available for booking. No online payment is required; your booking will be marked unpaid.</p>
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                <form method="POST" action="{{ route('checkout.store', ['type' => $type, 'id' => $id]) }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ old('token', $token) }}">
                    <input type="hidden" id="checkout-unit-price-value" name="unit_price" value="{{ old('unit_price', $service->price) }}">
                    <div class="mb-3">
                        <label for="checkout-name" class="form-label">Full name</label>
                        <input id="checkout-name" name="name" class="form-control" value="{{ old('name') }}" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                        <label for="checkout-email" class="form-label">Email</label>
                        <input type="email" id="checkout-email" name="email" class="form-control" value="{{ old('email') }}" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label for="checkout-phone" class="form-label">WhatsApp / Phone number</label>
                        <input type="tel" id="checkout-phone" name="phone" class="form-control" value="{{ old('phone') }}" maxlength="30" placeholder="+62 812 3456 7890" autocomplete="tel" required>
                    </div>
                    <div class="mb-3">
                        <label for="checkout-nationality" class="form-label">Nationality <span class="text-muted">(optional)</span></label>
                        <input id="checkout-nationality" name="nationality" class="form-control" value="{{ old('nationality') }}" maxlength="100" autocomplete="country-name">
                    </div>
                    <div class="mb-3">
                        <label for="checkout-date" class="form-label">Travel date</label>
                        <input type="date" id="checkout-date" name="travel_date" class="form-control" min="{{ now()->toDateString() }}" value="{{ old('travel_date', $initial['travel_date'] ?? '') }}" required>
                    </div>
                    <div class="mb-3">
                        <label for="checkout-travelers" class="form-label">Number of travelers</label>
                        <input type="number" id="checkout-travelers" name="travelers" class="form-control" min="1" max="99999" value="{{ old('travelers', $initial['travelers'] ?? 1) }}" required>
                    </div>
                    <div class="mb-3">
                        <label for="checkout-pickup" class="form-label">Pickup location <span class="text-muted">(if required)</span></label>
                        <input id="checkout-pickup" name="pickup_location" class="form-control" value="{{ old('pickup_location') }}" maxlength="255" placeholder="Hotel name, address, or meeting point">
                    </div>
                    <div class="mb-3">
                        <label for="checkout-notes" class="form-label">Special requests or notes <span class="text-muted">(optional)</span></label>
                        <textarea id="checkout-notes" name="customer_notes" class="form-control" rows="3" maxlength="2000" placeholder="Dietary requirements, pickup details, children ages, or other requests">{{ old('customer_notes') }}</textarea>
                    </div>
                    <p>Total: <strong id="checkout-total">{{ $currency }} {{ number_format($displayPrice * (int) old('travelers', $initial['travelers'] ?? 1), $currency === 'USD' ? 2 : 0) }}</strong></p>
                    <button type="submit" class="btn btn-primary">Place Booking</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
    const travelers = document.getElementById('checkout-travelers');
    const total = document.getElementById('checkout-total');
    const unitPrice = document.getElementById('checkout-unit-price');
    const unitPriceValue = document.getElementById('checkout-unit-price-value');
    const prices = @json($displayUnitPrices);
    const bookingPrices = @json($unitPrices);
    const currency = @json($currency);
    const formatter = new Intl.NumberFormat('en-US', {
        minimumFractionDigits: currency === 'USD' ? 2 : 0,
        maximumFractionDigits: currency === 'USD' ? 2 : 0,
    });
    function tierFor(count) {
        return count >= 4 ? '4' : count >= 2 ? '2' : '1';
    }
    function updateTotal() {
        const count = Number(travelers.value);
        if (Number.isInteger(count) && count >= 1 && count <= 99999) {
            const tier = tierFor(count);
            const price = Number(prices[tier]);
            unitPrice.textContent = currency + ' ' + formatter.format(price) + ' per person';
            unitPriceValue.value = bookingPrices[tier];
            total.textContent = currency + ' ' + formatter.format(price * count);
        } else {
            total.textContent = 'Enter a valid number of travelers';
        }
    }
    travelers.addEventListener('input', updateTotal);
    updateTotal();
</script>
@endsection
