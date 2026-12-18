@extends('layouts.default')

@section('meta')
    <title>Checkout - {{ $service->name }}</title>
@endsection

@section('media')
    <link rel="stylesheet" href="{{ asset('assets/css/checkout.css') }}?v={{ filemtime(public_path('assets/css/checkout.css')) }}">
@endsection

@section('content')
@php $isId = app()->getLocale() === 'id'; @endphp
<div class="page-title dark-background" style="background-image: url('{{ asset('assets/img/travel/showcase-8.webp') }}');">
    <div class="container position-relative">
        <h1>Checkout</h1>
        <p>{{ $isId ? 'Selangkah lagi menuju perjalanan Anda.' : 'You are one step away from your next adventure.' }}</p>
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <ol>
                <li><a href="{{ route('home') }}">Home</a></li>
                <li class="current">Checkout</li>
            </ol>
        </nav>
    </div>
</div>
<section class="section checkout-page">
    <div class="container">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form class="checkout-layout" method="POST" action="{{ route('checkout.store', ['type' => $type, 'id' => $id]) }}">
            @csrf
            <input type="hidden" name="token" value="{{ old('token', $token) }}">
            <input type="hidden" id="checkout-unit-price-value" name="unit_price" value="{{ old('unit_price', $service->price) }}">
            <div class="checkout-fields">
                <div class="checkout-panel">
                    <div class="checkout-panel-heading">
                        <span class="checkout-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
                        <div>
                            <span class="checkout-eyebrow">{{ $isId ? 'DETAIL TAMU' : 'GUEST DETAILS' }}</span>
                            <h2>{{ $isId ? 'Ceritakan tentang Anda' : 'Tell us about yourself' }}</h2>
                            <p>{{ $isId ? 'Isi data kontak untuk pemesanan Anda.' : 'Enter your contact details for this booking.' }}</p>
                        </div>
                    </div>
                    <div class="checkout-field-grid">
                        <div>
                            <label for="checkout-name" class="form-label">{{ $isId ? 'Nama lengkap' : 'Full name' }}</label>
                            <input id="checkout-name" name="name" class="form-control" value="{{ old('name') }}" maxlength="255" autocomplete="name" required>
                        </div>
                        <div>
                            <label for="checkout-email" class="form-label">Email</label>
                            <input type="email" id="checkout-email" name="email" class="form-control" value="{{ old('email') }}" maxlength="100" autocomplete="email" required>
                        </div>
                        <div>
                            <label for="checkout-phone" class="form-label">{{ $isId ? 'Nomor WhatsApp / telepon' : 'WhatsApp / Phone number' }}</label>
                            <input type="tel" id="checkout-phone" name="phone" class="form-control" value="{{ old('phone') }}" maxlength="30" placeholder="+62 812 3456 7890" autocomplete="tel" required>
                        </div>
                        <div>
                            <label for="checkout-nationality" class="form-label">{{ $isId ? 'Kewarganegaraan' : 'Nationality' }} <span class="text-muted">({{ $isId ? 'opsional' : 'optional' }})</span></label>
                            <input id="checkout-nationality" name="nationality" class="form-control" value="{{ old('nationality') }}" maxlength="100" autocomplete="country-name">
                        </div>
                    </div>
                </div>
                <div class="checkout-panel">
                    <div class="checkout-panel-heading">
                        <span class="checkout-icon"><i class="bi bi-calendar2-check" aria-hidden="true"></i></span>
                        <div>
                            <span class="checkout-eyebrow">{{ $isId ? 'RENCANA PERJALANAN' : 'YOUR TRIP' }}</span>
                            <h2>{{ $isId ? 'Detail perjalanan' : 'Trip details' }}</h2>
                            <p>{{ $isId ? 'Sesuaikan rencana perjalanan Anda.' : 'Let us know the details of your trip.' }}</p>
                        </div>
                    </div>
                    <div class="checkout-field-grid">
                        <div>
                            <label for="checkout-date" class="form-label">{{ $isId ? 'Tanggal perjalanan' : 'Travel date' }}</label>
                            <input type="date" id="checkout-date" name="travel_date" class="form-control" min="{{ now()->toDateString() }}" value="{{ old('travel_date', $initial['travel_date'] ?? '') }}" required>
                        </div>
                        <div>
                            <label for="checkout-travelers" class="form-label">{{ $isId ? 'Jumlah peserta' : 'Number of travelers' }}</label>
                            <input type="number" id="checkout-travelers" name="travelers" class="form-control" min="1" max="99999" value="{{ old('travelers', $initial['travelers'] ?? 1) }}" required>
                        </div>
                        <div class="checkout-field-wide">
                            <label for="checkout-pickup" class="form-label">{{ $isId ? 'Lokasi penjemputan' : 'Pickup location' }} <span class="text-muted">({{ $isId ? 'jika diperlukan' : 'if required' }})</span></label>
                            <input id="checkout-pickup" name="pickup_location" class="form-control" value="{{ old('pickup_location') }}" maxlength="255" placeholder="{{ $isId ? 'Nama hotel, alamat, atau titik temu' : 'Hotel name, address, or meeting point' }}">
                        </div>
                        <div class="checkout-field-wide">
                            <label for="checkout-notes" class="form-label">{{ $isId ? 'Permintaan khusus atau catatan' : 'Special requests or notes' }} <span class="text-muted">({{ $isId ? 'opsional' : 'optional' }})</span></label>
                            <textarea id="checkout-notes" name="customer_notes" class="form-control" rows="3" maxlength="2000" placeholder="{{ $isId ? 'Kebutuhan makanan, detail penjemputan, usia anak, atau permintaan lain' : 'Dietary requirements, pickup details, children ages, or other requests' }}">{{ old('customer_notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
            <aside class="checkout-panel checkout-summary" aria-labelledby="checkout-summary-title">
                <span class="checkout-eyebrow">{{ $isId ? 'RINGKASAN PEMESANAN' : 'BOOKING SUMMARY' }}</span>
                <h2 id="checkout-summary-title">{{ $isId ? 'Perjalanan Anda' : 'Your experience' }}</h2>
                <div class="checkout-service">
                    <span class="checkout-icon"><i class="bi bi-compass" aria-hidden="true"></i></span>
                    <div>
                        <span>{{ $isId ? 'Tur pilihan Anda' : 'Your selected tour' }}</span>
                        <strong>{{ $service->name }}</strong>
                    </div>
                </div>
                <div class="checkout-price-row">
                    <span>{{ $isId ? 'Harga' : 'Price' }}</span>
                    <strong id="checkout-unit-price">{{ $currency }} {{ number_format($displayPrice, $currency === 'USD' ? 2 : 0) }} {{ $isId ? 'per orang' : 'per person' }}</strong>
                </div>
                <div class="checkout-price-row checkout-price-total">
                    <span>{{ $isId ? 'Perkiraan total' : 'Total' }}</span>
                    <strong id="checkout-total" aria-live="polite">{{ $currency }} {{ number_format($displayPrice * (int) old('travelers', $initial['travelers'] ?? 1), $currency === 'USD' ? 2 : 0) }}</strong>
                </div>
                @if ($currencyUnavailable)
                    <div class="alert alert-warning" role="alert">{{ $isId ? 'Kurs mata uang pilihan tidak tersedia. Harga ditampilkan dalam USD; silakan pilih kembali mata uang.' : "The selected currency's exchange rate is unavailable. Prices are shown in USD; please select a currency again." }}</div>
                @elseif ($currency !== 'USD')
                    <p class="checkout-currency-note">{{ $isId ? 'Harga dalam '.$currency.' adalah perkiraan. Total pemesanan dicatat dalam USD.' : 'Prices in '.$currency.' are estimates. Your reservation total is recorded in USD.' }}</p>
                @endif
                <div class="checkout-notice"><i class="bi bi-shield-check" aria-hidden="true"></i><span>{{ $isId ? 'Tidak perlu pembayaran online. Pemesanan Anda akan berstatus belum dibayar.' : 'Available for booking. No online payment is required; your booking will be marked unpaid.' }}</span></div>
                <button type="submit" class="checkout-primary">{{ $isId ? 'Buat Pemesanan' : 'Place Booking' }} <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </aside>
        </form>
    </div>
</section>
@endsection

@section('scripts')
<script>
    const travelers = document.getElementById('checkout-travelers');
    const total = document.getElementById('checkout-total');
    const unitPrice = document.getElementById('checkout-unit-price');
    const unitPriceValue = document.getElementById('checkout-unit-price-value');
    const priceSegments = @json($priceSegments);
    const currency = @json($currency);
    const perPerson = @json($isId ? ' per orang' : ' per person');
    const invalidTravelers = @json($isId ? 'Masukkan jumlah peserta yang valid' : 'Enter a valid number of travelers');
    const formatter = new Intl.NumberFormat('en-US', {
        minimumFractionDigits: currency === 'USD' ? 2 : 0,
        maximumFractionDigits: currency === 'USD' ? 2 : 0,
    });
    function updateTotal() {
        const count = Number(travelers.value);
        if (Number.isInteger(count) && count >= 1 && count <= 99999) {
            const tier = priceSegments.find(segment => count >= segment.min && count <= segment.max);
            const price = Number(tier.display);
            unitPrice.textContent = currency + ' ' + formatter.format(price) + perPerson;
            unitPriceValue.value = tier.unit;
            total.textContent = currency + ' ' + formatter.format(price * count);
        } else {
            total.textContent = invalidTravelers;
        }
    }
    travelers.addEventListener('input', updateTotal);
    updateTotal();
</script>
@endsection
