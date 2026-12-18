@extends('layouts.default')

@section('meta')
    <title>Booking received</title>
@endsection

@section('media')
    <link rel="stylesheet" href="{{ asset('assets/css/checkout.css') }}?v={{ filemtime(public_path('assets/css/checkout.css')) }}">
@endsection

@section('content')
@php $isId = app()->getLocale() === 'id'; @endphp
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
<section class="section checkout-page">
    <div class="container">
        <div class="checkout-result">
            <span class="checkout-result-icon"><i class="bi bi-check-circle-fill" aria-hidden="true"></i></span>
            <span class="checkout-eyebrow">{{ $isId ? 'TERIMA KASIH' : 'THANK YOU' }}</span>
            <h2>{{ $isId ? 'Pemesanan diterima' : 'Booking received' }}</h2>
            <p>{{ $isId ? 'Simpan nomor pemesanan Anda untuk melihat status perjalanan.' : 'Please keep your booking number to track your trip.' }}</p>
            <div class="checkout-reference">
                <span>{{ $isId ? 'Nomor pemesanan' : 'Your booking number' }}</span>
                <strong>{{ session('checkout_number') }}</strong>
            </div>
            <div class="checkout-notice"><i class="bi bi-clock-history" aria-hidden="true"></i><span>{{ $isId ? 'Pemesanan Anda masih menunggu konfirmasi dan belum dibayar.' : 'Your booking is pending and unpaid. Please keep this number for your records.' }}</span></div>
            <div class="checkout-result-actions">
                <a class="checkout-primary" href="{{ route('tracking.form') }}">{{ $isId ? 'Lacak Pemesanan' : 'Track booking' }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                <a class="checkout-secondary" href="{{ route('tour_packages') }}">{{ $isId ? 'Jelajahi Tur' : 'Browse tours' }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
