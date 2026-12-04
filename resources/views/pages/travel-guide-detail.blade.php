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

@section('content')
  @php $guidePhotos = array_values(array_filter(explode(';', $guide->photos ?? ''), 'strlen')); @endphp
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
    <div class="container" style="max-width: 900px;">
      <h2 class="mb-4">{{ $guide->title }}</h2>
      <p class="text-muted small mb-4">
        {{ app()->getLocale() === 'id' ? $guide->reading_time_minutes.' menit baca · '.$guide->read_count.' kali dibaca' : $guide->reading_time_minutes.' min read · '.$guide->read_count.' reads' }}
      </p>
      @if ($guide->tags_list)
        <div class="d-flex flex-wrap gap-2 mb-4">
          @foreach ($guide->tags_list as $tag)
            <a href="{{ route('travel_guides', ['tag' => $tag]) }}" class="badge text-bg-light text-decoration-none">{{ $tag }}</a>
          @endforeach
        </div>
      @endif
      @if ($guidePhotos)
        <div class="row g-3 mb-4">
          @foreach ($guidePhotos as $photo)
            <div class="col-md-6">
              <img src="{{ mediaPhotoUrl('travel-guide', $photo) }}" alt="{{ $guide->title }}" class="img-fluid rounded" loading="lazy">
            </div>
          @endforeach
        </div>
      @endif
      <div class="travel-guide-content">{!! mediaContentUrls($guide->content) !!}</div>
    </div>
  </article>
@endsection
