@extends('layouts.default')

@section('meta')
  @php $isIndonesian = app()->getLocale() === 'id'; @endphp
  <title>Sitemap | Bali Scenic</title>
  <meta name="description" content="{{ $isIndonesian ? 'Jelajahi halaman, destinasi, aktivitas, dan panduan wisata Bali Scenic.' : 'Explore Bali Scenic pages, destinations, activities, and travel guides.' }}">
@endsection

@section('media')
  <link rel="stylesheet" href="{{ asset('assets/css/sitemap-page.css') }}?v={{ filemtime(public_path('assets/css/sitemap-page.css')) }}">
@endsection

@section('content')
  <div class="page-title dark-background" style="background-image: url('{{ asset('assets/img/travel/showcase-8.webp') }}');">
    <div class="container position-relative">
      <h1>Sitemap</h1>
      <nav class="breadcrumbs" aria-label="Breadcrumb">
        <ol><li><a href="{{ route('home') }}">{{ $isIndonesian ? 'Beranda' : 'Home' }}</a></li><li class="current">Sitemap</li></ol>
      </nav>
    </div>
  </div>

  <section class="section sitemap-section">
    <div class="container">
      <div class="sitemap-intro">
        <span class="sitemap-eyebrow"><i class="bi bi-compass" aria-hidden="true"></i> BALI SCENIC</span>
        <h2>{{ $isIndonesian ? 'Temukan perjalanan Anda' : 'Find your way around' }}</h2>
        <p>{{ $isIndonesian ? 'Jelajahi seluruh halaman Bali Scenic, dari inspirasi perjalanan hingga aktivitas dan destinasi di Bali.' : 'Explore Bali Scenic, from travel inspiration to activities and destinations across the island.' }}</p>
        <a href="{{ asset('sitemap.xml') }}" class="sitemap-xml">{{ $isIndonesian ? 'Lihat sitemap XML' : 'View XML sitemap' }} <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
      </div>

      @php
        $sectionNames = [
          'pages' => $isIndonesian ? 'Halaman Utama' : 'Main Pages',
          'mix-detail' => $isIndonesian ? 'Tur & Aktivitas' : 'Tours & Activities',
          'destinations' => $isIndonesian ? 'Destinasi' : 'Destinations',
          'activities' => $isIndonesian ? 'Aktivitas' : 'Activities',
          'travel-guide' => $isIndonesian ? 'Panduan Wisata' : 'Travel Guides',
        ];
        $languageNames = ['en' => 'English', 'id' => 'Bahasa Indonesia', 'other' => $isIndonesian ? 'Lainnya' : 'Other'];
      @endphp
      @forelse ($groups as $language => $sections)
        <div class="sitemap-language">
          <div class="sitemap-language-heading">
            <div><span class="sitemap-language-label">{{ $isIndonesian ? 'BAHASA' : 'LANGUAGE' }}</span><h2>{{ $languageNames[$language] }}</h2></div>
            <span class="sitemap-count">{{ array_sum(array_map('count', $sections)) }} {{ $isIndonesian ? 'halaman' : 'pages' }}</span>
          </div>
          <div class="sitemap-grid">
            @foreach ($sections as $section => $links)
              <section class="sitemap-card">
                <h3><span><i class="bi bi-grid-1x2" aria-hidden="true"></i></span>{{ $sectionNames[$section] ?? \Illuminate\Support\Str::headline($section) }}</h3>
                <ul>
                  @foreach ($links as $link)
                    <li><a href="{{ $link['url'] }}"><span>{{ $link['label'] }}</span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></li>
                  @endforeach
                </ul>
              </section>
            @endforeach
          </div>
        </div>
      @empty
        <p>{{ $isIndonesian ? 'Belum ada halaman di sitemap.' : 'There are no pages in the sitemap yet.' }}</p>
      @endforelse
    </div>
  </section>
@endsection
