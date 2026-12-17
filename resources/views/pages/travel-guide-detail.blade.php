@extends('layouts.default')

@section('meta')
  @php
    $seoTitle = $guide->meta_title ?: $guide->title.' | Travel Guide & Tips - Bali Scenic';
    $seoDescription = $guide->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($guide->content), 160);
    $translationByLanguage = $translations->keyBy('lang');
  @endphp
  <title>{{ $seoTitle }}</title>
  <meta name="description" content="{{ $seoDescription }}">
  <meta property="og:title" content="{{ $seoTitle }}">
  <meta property="og:description" content="{{ $seoDescription }}">
  <meta property="og:type" content="article">
  <meta property="og:url" content="{{ route('travel_guides.detail', ['slug' => $guide->slug]) }}">
  @if ($guide->meta_keywords)
    <meta name="keywords" content="{{ $guide->meta_keywords }}">
  @endif
  <link rel="canonical" href="{{ route('travel_guides.detail', ['slug' => $guide->slug]) }}">
  @php $guideFirstPhoto = collect(explode(';', $guide->photos ?? ''))->filter()->first(); @endphp
  @if ($guideFirstPhoto)
    <meta property="og:image" content="{{ mediaPhotoUrl('travel-guide', $guideFirstPhoto) }}">
  @endif
  <script type="application/ld+json">{!! json_encode(array_filter([
      "\x40context" => 'https://schema.org',
      '@type' => 'Article',
      'headline' => \Illuminate\Support\Str::limit($guide->title, 110, ''),
      'description' => $seoDescription,
      'image' => $guideFirstPhoto ? mediaPhotoUrl('travel-guide', $guideFirstPhoto) : null,
      'datePublished' => optional($guide->created_at)->toAtomString(),
      'dateModified' => optional($guide->updated_at)->toAtomString(),
      'inLanguage' => $guide->lang ?? app()->getLocale(),
      'mainEntityOfPage' => route('travel_guides.detail', ['slug' => $guide->slug]),
      'publisher' => ['@type' => 'Organization', 'name' => 'Bali Scenic', 'logo' => ['@type' => 'ImageObject', 'url' => asset('assets/img/logo.webp')]],
  ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
  @foreach (['en', 'id'] as $language)
    @if (isset($translationByLanguage[$language]))
      <link rel="alternate" hreflang="{{ $language }}" href="{{ route('travel_guides.detail', ['locale' => $language, 'slug' => $translationByLanguage[$language]->slug]) }}">
    @endif
  @endforeach
@endsection

@section('media')
  <link href="{{ asset('assets/css/travel-guide-detail.css') }}?v={{ filemtime(public_path('assets/css/travel-guide-detail.css')) }}" rel="stylesheet">
  <link href="{{ asset('assets/css/content-share.css') }}?v={{ filemtime(public_path('assets/css/content-share.css')) }}" rel="stylesheet">
@endsection

@section('content')
  @php
    $guidePhotos = array_values(array_filter(explode(';', $guide->photos ?? ''), 'strlen'));
    $guideContentParts = preg_split('/(?<=<\/p>)/i', mediaContentUrls($guide->content), -1, PREG_SPLIT_NO_EMPTY);
    $guideContentChunks = array_chunk($guideContentParts, max(1, (int) ceil(count($guideContentParts) / 3)));
    $guidePhotoSlots = min(3, count($guidePhotos));
    $guidePhotoCarouselId = 'travel-guide-photo-carousel-'.$guide->id;
    $guideShareUrl = route('travel_guides.detail', ['locale' => app()->getLocale(), 'slug' => $guide->slug]);
  @endphp
  <div class="page-title dark-background" data-aos="fade" style="background-image: url('{{ asset('assets/img/travel/showcase-8.webp') }}');">
    <div class="container position-relative">
      <h1>{{ $guide->title }}</h1>
      <nav class="breadcrumbs" aria-label="Breadcrumb">
        <ol>
          <li><a href="{{ route('home') }}">{{ app()->getLocale() === 'id' ? 'Beranda' : 'Home' }}</a></li>
          <li><a href="{{ route('travel_guides') }}">{{ __('Travel Guide & Tips') }}</a></li>
          <li class="current">{{ $guide->title }}</li>
        </ol>
      </nav>
    </div>
  </div>
  <article class="section">
    <div class="container travel-guide-article">
      <header class="travel-guide-header">
        <h2>{{ $guide->title }}</h2>
        <p class="text-muted small">
        {{ app()->getLocale() === 'id' ? $guide->reading_time_minutes.' menit baca · '.$guide->read_count.' kali dibaca' : $guide->reading_time_minutes.' min read · '.$guide->read_count.' reads' }}
        </p>
        @if ($guide->tags_list)
          <div class="d-flex flex-wrap gap-2">
            @foreach ($guide->tags_list as $tag)
              <a href="{{ route('travel_guides', ['tag' => $tag]) }}" class="badge text-bg-light text-decoration-none">{{ $tag }}</a>
            @endforeach
          </div>
        @endif
        @include('includes.content-share', ['shareTitle' => $guide->title, 'shareUrl' => $guideShareUrl, 'isId' => app()->getLocale() === 'id'])
      </header>
      <div class="travel-guide-content">
        @for ($sectionIndex = 0; $sectionIndex < max(count($guideContentChunks), $guidePhotoSlots); $sectionIndex++)
          @if ($sectionIndex < $guidePhotoSlots)
            <figure class="travel-guide-photo {{ $sectionIndex % 2 === 0 ? 'travel-guide-photo--left' : 'travel-guide-photo--right' }}">
              @if ($sectionIndex === 2 && count($guidePhotos) > 3)
                <div id="{{ $guidePhotoCarouselId }}" class="carousel slide travel-guide-photo-carousel">
                  <div class="carousel-inner">
                    @foreach (array_slice($guidePhotos, 2) as $photo)
                      <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                        <img src="{{ mediaPhotoUrl('travel-guide', $photo) }}" alt="{{ $guide->title }} - {{ app()->getLocale() === 'id' ? 'Foto' : 'Photo' }} {{ $loop->iteration + 2 }}" loading="lazy">
                      </div>
                    @endforeach
                  </div>
                  <button class="carousel-control-prev" type="button" data-bs-target="#{{ $guidePhotoCarouselId }}" data-bs-slide="prev" aria-label="{{ app()->getLocale() === 'id' ? 'Foto sebelumnya' : 'Previous photo' }}">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                  </button>
                  <button class="carousel-control-next" type="button" data-bs-target="#{{ $guidePhotoCarouselId }}" data-bs-slide="next" aria-label="{{ app()->getLocale() === 'id' ? 'Foto berikutnya' : 'Next photo' }}">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                  </button>
                </div>
              @else
                <img src="{{ mediaPhotoUrl('travel-guide', $guidePhotos[$sectionIndex]) }}" alt="{{ $guide->title }} - {{ app()->getLocale() === 'id' ? 'Foto' : 'Photo' }} {{ $sectionIndex + 1 }}" loading="lazy">
              @endif
              <figcaption>{{ $guide->title }} <span>{{ str_pad((string) ($sectionIndex + 1), 2, '0', STR_PAD_LEFT) }}</span></figcaption>
            </figure>
          @endif
          @if (isset($guideContentChunks[$sectionIndex]))
            {!! implode('', $guideContentChunks[$sectionIndex]) !!}
          @endif
        @endfor
      </div>
    </div>
  </article>
@endsection
