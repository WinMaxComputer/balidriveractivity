@extends('layouts.default')

@section('meta')
    <title>Booking unavailable</title>
@endsection

@section('media')
    <link rel="stylesheet" href="{{ asset('assets/css/checkout.css') }}?v={{ filemtime(public_path('assets/css/checkout.css')) }}">
@endsection

@section('content')
<section class="section checkout-page">
    <div class="container">
        <div class="checkout-result">
            <span class="checkout-result-icon checkout-result-icon-warning"><i class="bi bi-exclamation-circle" aria-hidden="true"></i></span>
            <h2>{{ app()->getLocale() === 'id' ? 'Pemesanan tidak tersedia' : 'Booking unavailable' }}</h2>
            <p>{{ $message }}</p>
            <div class="checkout-result-actions">
                <a class="checkout-primary" href="{{ route('tour_packages') }}">{{ app()->getLocale() === 'id' ? 'Jelajahi Tur' : 'Browse tours' }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>
</section>
@endsection
