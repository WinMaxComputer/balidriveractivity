@php 
    $des = mediaContentUrls($destinationDetail[0]->deskripsi ?? '');
@endphp
@extends('layouts.default')
@section('media')
    <link rel="stylesheet" href="{{ asset('assets/css/place-detail.css') }}?v={{ filemtime(public_path('assets/css/place-detail.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/content-share.css') }}?v={{ filemtime(public_path('assets/css/content-share.css')) }}">
@endsection
@section('meta')
    @php
        $destination = $destinationDetail[0];
        $seoTitle = ($destination->meta_title ?? '') ?: $destination->name.' | Bali Destinations - Bali Scenic';
        $seoDescription = ($destination->meta_description ?? '') ?: \Illuminate\Support\Str::limit(strip_tags($destination->deskripsi ?? ''), 160);
        $translationsByLanguage = ($destinationTranslations ?? collect())->keyBy('lang');
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    @if (!empty($destination->meta_keyword))
      <meta name="keywords" content="{{ $destination->meta_keyword }}">
    @endif
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ route('destinations.detail', ['slug' => $destination->slug]) }}">
    <link rel="canonical" href="{{ route('destinations.detail', ['slug' => $destination->slug]) }}">
    @php
        $destFirstPhoto = optional($destinationDetail->first())->foto;
        $destOgImage = $destFirstPhoto ? mediaPhotoUrl('destinasi', explode(';', $destFirstPhoto)[0]) : null;
    @endphp
    @if ($destOgImage)
      <meta property="og:image" content="{{ $destOgImage }}">
    @endif
    <script type="application/ld+json">{!! json_encode(array_filter([
        "\x40context" => 'https://schema.org',
        '@type' => 'TouristDestination',
        'name' => $destination->name,
        'description' => $seoDescription,
        'url' => route('destinations.detail', ['slug' => $destination->slug]),
        'image' => $destOgImage,
        'inLanguage' => app()->getLocale(),
    ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @foreach (['en', 'id'] as $language)
      @if (isset($translationsByLanguage[$language]))
        <link rel="alternate" hreflang="{{ $language }}" href="{{ route('destinations.detail', ['locale' => $language, 'slug' => $translationsByLanguage[$language]->slug]) }}">
      @endif
    @endforeach
@endsection
@section('content')
    @php
        $isId = app()->getLocale() === 'id';
        $areaLabel = \App\Support\DestinationAreas::labels($destinationDetail[0]->type, $areaNames->all());
        $destinationShareUrl = route('destinations.detail', ['locale' => app()->getLocale(), 'slug' => $destinationDetail[0]->slug]);
    @endphp

    <!-- Page Title -->
    <div class="page-title place-detail-hero dark-background" data-aos="fade" style="background-image: url('{{ asset('assets/img/travel/showcase-8.webp') }}');">
      <div class="container position-relative">
        <span class="place-detail-eyebrow">{{ $isId ? 'Jelajahi Bali' : 'Explore Bali' }}</span>
        <h1>{{ $destinationDetail[0]->name }}</h1>
        @if ($areaLabel !== '')
          <p><i class="bi bi-geo-alt-fill"></i> {{ $areaLabel }}</p>
        @endif
        <nav class="breadcrumbs" aria-label="Breadcrumb">
          <ol>
            <li><a href="{{ route('home') }}">{{ $isId ? 'Beranda' : 'Home' }}</a></li>
            <li><a href="{{ route('destinations') }}">{{ $isId ? 'Destinasi' : 'Destinations' }}</a></li>
            <li class="current">{{ $destinationDetail[0]->name }}</li>
          </ol>
        </nav>
      </div>
    </div><!-- End Page Title -->
    

    @php $gmbr = array_values(array_filter(explode(';', $destinationDetail[0]->foto ?? ''), 'strlen')); @endphp
    <section id="about" class="place-detail">
        <div class="container">
            <div class="place-detail-layout {{ !$gmbr ? 'place-detail-layout--no-gallery' : '' }}">
                @if ($gmbr)
                <div class="place-detail-gallery">
                    <div id="destinationCarousel" class="carousel slide" data-ride="carousel" data-bs-ride="carousel">
                        @if (count($gmbr) > 1)
                        <ol class="carousel-indicators">
                        @foreach($gmbr as $value)
                        <li data-target="#destinationCarousel" data-bs-target="#destinationCarousel" data-slide-to="{{ $loop->index }}" data-bs-slide-to="{{ $loop->index }}" class="{{ $loop->first ? 'active' : '' }}" aria-label="{{ $isId ? 'Foto' : 'Photo' }} {{ $loop->iteration }}"></li>
                        @endforeach
                        </ol>
                        @endif
                        <div class="carousel-inner">
                        @foreach($gmbr as $key => $slider)
                        <div class="carousel-item {{$key == 0 ? 'active' : ''}}">
                            <img src="{{ mediaPhotoUrl('destinasi', $slider) }}" class="d-block w-100" alt="{{ $destinationDetail[0]->name }} - {{ $isId ? 'Foto' : 'Photo' }} {{ $loop->iteration }}" @if (!$loop->first) loading="lazy" @endif>
                        </div>
                        @endforeach
                        </div>
                        @if (count($gmbr) > 1)
                        <a class="carousel-control-prev" href="#destinationCarousel" role="button" data-slide="prev" data-bs-slide="prev" data-bs-target="#destinationCarousel">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="sr-only visually-hidden">{{ $isId ? 'Foto sebelumnya' : 'Previous photo' }}</span>
                        </a>
                        <a class="carousel-control-next" href="#destinationCarousel" role="button" data-slide="next" data-bs-slide="next" data-bs-target="#destinationCarousel">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="sr-only visually-hidden">{{ $isId ? 'Foto berikutnya' : 'Next photo' }}</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif
                <article class="place-detail-copy">
                    <span class="place-detail-kicker">{{ $isId ? 'Tentang destinasi' : 'About this destination' }}</span>
                    <h2>{{ $destinationDetail[0]->name }}</h2>
                    @include('includes.wishlist-button', [
                        'itemType' => 'destination',
                        'itemCode' => $destinationDetail[0]->code,
                        'isSaved' => in_array($destinationDetail[0]->code, $wishlistDestinationCodes ?? [], true),
                        'isId' => $isId,
                    ])
                    @if ($areaLabel !== '')
                        <p class="place-detail-location"><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $areaLabel }}</p>
                    @endif
                    @include('includes.content-share', ['shareTitle' => $destinationDetail[0]->name, 'shareUrl' => $destinationShareUrl, 'isId' => $isId])
                    @include('includes.place-itinerary-products', ['products' => $itineraryProducts, 'isId' => $isId, 'wishlistProductCodes' => $wishlistProductCodes ?? []])
                    <div class="place-detail-content">{!! $des !!}</div>
                </article>
            </div>
        </div>
    </section>

    @include('includes.place-area-products', ['products' => $areaProducts, 'isId' => $isId, 'ratings' => $ratings, 'wishlistProductCodes' => $wishlistProductCodes ?? []])

@stop