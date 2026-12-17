@extends('layouts.default')

@section('meta')
  <title>My Account - Bali Scenic</title>
@endsection

@section('media')
  <link rel="stylesheet" href="{{ asset('assets/css/customer-dashboard.css') }}?v={{ filemtime(public_path('assets/css/customer-dashboard.css')) }}">
@endsection

@section('content')
@php
  $isId = app()->getLocale() === 'id';
  $customer = auth()->user();
@endphp
<div class="account-hero" style="background-image: url('{{ asset('assets/img/travel/showcase-8.webp') }}');">
  <div class="container account-hero-content">
    <span class="account-eyebrow"><i class="bi bi-compass" aria-hidden="true"></i> BALI SCENIC</span>
    <h1>My Account</h1>
    <p>{{ $isId ? 'Semua rencana perjalanan dan inspirasi favorit Anda, di satu tempat.' : 'Your travel plans and favorite inspirations, all in one place.' }}</p>
  </div>
</div>
<section class="account-dashboard section">
  <div class="container">
    @if (session('customer_message'))
      <div class="alert alert-success" role="status">{{ session('customer_message') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <div class="account-welcome">
      <div>
        <span class="account-section-label">{{ $isId ? 'SELAMAT DATANG KEMBALI' : 'WELCOME BACK' }}</span>
        <h2>{{ $isId ? 'Halo' : 'Hello' }}, {{ $customer->name }}</h2>
        <p>{{ $isId ? 'Siap untuk petualangan berikutnya?' : 'Ready for your next adventure?' }}</p>
      </div>
      <div class="account-summary" aria-label="{{ $isId ? 'Ringkasan akun' : 'Account summary' }}">
        <div><i class="bi bi-suitcase-lg" aria-hidden="true"></i><span><strong>{{ $bookings->total() }}</strong>{{ $isId ? 'Pemesanan' : 'Bookings' }}</span></div>
        <div><i class="bi bi-heart" aria-hidden="true"></i><span><strong>{{ $wishlistItems->count() }}</strong>{{ $isId ? 'Wishlist' : 'Saved items' }}</span></div>
      </div>
    </div>
    <div class="row g-4 align-items-start">
      <div class="col-lg-8">
    <section class="account-panel account-wishlist" aria-labelledby="customer-wishlist-title">
      <div class="account-panel-heading">
        <div>
          <span class="account-section-label">{{ $isId ? 'INSPIRASI PERJALANAN' : 'TRAVEL INSPIRATION' }}</span>
          <h2 id="customer-wishlist-title">{{ $isId ? 'Wishlist Saya' : 'My Wishlist' }}</h2>
          <p>{{ $isId ? 'Tempat dan pengalaman yang ingin Anda kunjungi.' : 'Places and experiences you would love to explore.' }}</p>
        </div>
        <span class="account-heading-icon"><i class="bi bi-heart" aria-hidden="true"></i></span>
      </div>
      @if ($wishlistItems->isEmpty())
        <div class="account-empty">
          <i class="bi bi-heart" aria-hidden="true"></i>
          <p>{{ $isId ? 'Belum ada produk atau destinasi yang disimpan.' : 'You have not saved any products or destinations yet.' }}</p>
          <a href="{{ route('tour_packages') }}">{{ $isId ? 'Jelajahi tur' : 'Explore tours' }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
      @else
        <div class="row g-3 wishlist-grid">
          @foreach ($wishlistItems as $item)
            @php
              $target = $item->item_type === 'product'
                ? ($wishlistProducts[$item->item_code] ?? null)
                : ($wishlistDestinations[$item->item_code] ?? null);
              $targetAvailable = $target
                && in_array($target->lang, ['en', 'id'], true)
                && !empty($target->slug)
                && ($item->item_type !== 'product' || $target->is_visible);
              $targetUrl = $targetAvailable
                ? ($item->item_type === 'product'
                  ? route('mix_packages.detail', ['locale' => $target->lang, 'slug' => $target->slug])
                  : route('destinations.detail', ['locale' => $target->lang, 'slug' => $target->slug]))
                : null;
              $targetName = $target
                ? ($item->item_type === 'product' ? $target->product_name : $target->name)
                : $item->item_code;
              $photoNames = array_values(array_filter(array_map('trim', explode(';', $item->item_type === 'product' ? ($target->product_foto ?? '') : ($target->foto ?? ''))), 'strlen'));
            @endphp
            <div class="col-md-6">
              <article class="wishlist-card">
                <div class="account-thumbnail wishlist-thumbnail">
                  @if ($photoNames)
                    <img src="{{ mediaPhotoUrl($item->item_type === 'product' ? 'products' : 'destinasi', $photoNames[0]) }}" alt="" loading="lazy" decoding="async">
                  @else
                    <i class="bi bi-image" aria-hidden="true"></i>
                  @endif
                </div>
                <div class="wishlist-card-content">
                  @if ($targetUrl)
                    <a class="wishlist-card-title" href="{{ $targetUrl }}">{{ $targetName }}</a>
                  @else
                    <span class="wishlist-card-title">{{ $targetName }}</span>
                    <div class="wishlist-card-unavailable">{{ $isId ? 'Saat ini tidak tersedia' : 'Currently unavailable' }}</div>
                  @endif
                  <span class="wishlist-card-type">{{ $item->item_type === 'product' ? ($isId ? 'Produk' : 'Product') : ($isId ? 'Destinasi' : 'Destination') }}</span>
                </div>
                @include('includes.wishlist-button', [
                  'itemType' => $item->item_type,
                  'itemCode' => $item->item_code,
                  'isSaved' => true,
                  'isId' => $isId,
                  'compact' => true,
                ])
              </article>
            </div>
          @endforeach
        </div>
      @endif
    </section>
    <section class="account-panel account-bookings" aria-labelledby="account-bookings-title">
      <div class="account-panel-heading">
        <div>
        <span class="account-section-label">{{ $isId ? 'PERJALANAN ANDA' : 'YOUR JOURNEYS' }}</span>
        <h2 id="account-bookings-title">Booking history</h2>
        <p>Bookings for {{ $customer->email }}</p>
        </div>
        <span class="account-heading-icon"><i class="bi bi-journal-check" aria-hidden="true"></i></span>
      </div>
        @include('includes.customer-booking-list', ['collapsible' => true])
        {{ $bookings->links() }}
    </section>
      </div>
      <div class="col-lg-4">
        <aside class="account-panel account-settings" aria-labelledby="account-settings-title">
        <div class="account-profile">
          <span class="account-profile-icon"><i class="bi bi-person" aria-hidden="true"></i></span>
          <div><strong>{{ $customer->name }}</strong><span>{{ $customer->email }}</span></div>
        </div>
        <span class="account-section-label">{{ $isId ? 'KEAMANAN AKUN' : 'ACCOUNT SECURITY' }}</span>
        <h2 id="account-settings-title">{{ $customer->has_local_password === false ? 'Set a password' : 'Change password' }}</h2>
        <p class="account-settings-description">{{ $isId ? 'Jaga keamanan akun Anda dengan kata sandi yang kuat.' : 'Keep your account secure with a strong password.' }}</p>
        <form method="POST" action="{{ route('customer.password.change') }}">
          @csrf
          @method('PUT')
          @if ($customer->has_local_password !== false)
            <div class="mb-3">
              <label for="current-password" class="form-label">Current password</label>
              <input id="current-password" type="password" name="current_password" class="form-control" autocomplete="current-password" required>
            </div>
          @endif
          <div class="mb-3">
            <label for="new-password" class="form-label">New password</label>
            <input id="new-password" type="password" name="password" class="form-control" minlength="8" autocomplete="new-password" required>
          </div>
          <div class="mb-3">
            <label for="new-password-confirmation" class="form-label">Confirm password</label>
            <input id="new-password-confirmation" type="password" name="password_confirmation" class="form-control" minlength="8" autocomplete="new-password" required>
          </div>
          <button type="submit" class="account-save-button">Save password <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="account-signout">
          @csrf
          <button type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sign out</button>
        </form>
        </aside>
      </div>
    </div>
  </div>
</section>
@endsection
