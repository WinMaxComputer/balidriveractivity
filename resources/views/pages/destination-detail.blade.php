@php 
    $des = mediaContentUrls($destinationDetail[0]->deskripsi ?? '');
    $desk = explode("</p>", $des) ;
@endphp
@extends('layouts.default')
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
    @endphp

    <!-- Page Title -->
    <div class="page-title dark-background" data-aos="fade" style="background-image: url(/assets/img/travel/showcase-8.webp);">
      <div class="container position-relative">
        <h1>{{ $destinationDetail[0]->name }}</h1>
        @if ($areaLabel !== '')
          <p><i class="bi bi-geo-alt-fill"></i> {{ $areaLabel }}</p>
        @endif
        <nav class="breadcrumbs">
          <ol>
            <li><a href="{{ route('home') }}">Home</a></li>
            <li><a href="{{ route('destinations') }}">{{ $isId ? 'Destinasi' : 'Destinations' }}</a></li>
            <li class="current">{{ $destinationDetail[0]->name }}</li>
          </ol>
        </nav>
      </div>
    </div><!-- End Page Title -->
    

    <!-- ======= About Section ======= -->
    <section id="about" class="about">
        <div class="container" data-aos="fade-up">

            <!-- <div class="section-header"> -->
            <!-- <h2>About Us</h2> -->
            <!-- <p>Tour Detail </p> -->
            <!-- </div> -->
            <div class="row">
                <div class="col-lg-6 position-relative mt-0" data-aos="fade-up" data-aos-delay="150">
                    <p>{!! $desk[0] !!}</p>
                </div>
                <div class="col-lg-6 position-relative img-blog mt-0" data-aos="fade-up" data-aos-delay="150">
                    <div id="destinationCarousel" class="carousel slide" data-ride="carousel" data-bs-ride="carousel">
                        <ol class="carousel-indicators">

                        @php $gmbr = array_values(array_filter(explode(';', $destinationDetail[0]->foto ?? ''), 'strlen')); @endphp
                        @foreach($gmbr as $value)
                        <li data-target="#destinationCarousel" data-bs-target="#destinationCarousel" data-slide-to="{{ $loop->index }}" data-bs-slide-to="{{ $loop->index }}" class="{{ $loop->first ? 'active' : '' }}"></li>
                        @endforeach
                        </ol>
                        <div class="carousel-inner">
                        @foreach($gmbr as $key => $slider)
                        <div class="carousel-item {{$key == 0 ? 'active' : ''}}">
                            <img src="{{ mediaPhotoUrl('destinasi', $slider) }}" class="d-block w-100" alt="{{ $destinationDetail[0]->name }}">
                        </div>
                        @endforeach
                        </div>
                        <a class="carousel-control-prev" href="#destinationCarousel" role="button" data-slide="prev" data-bs-slide="prev" data-bs-target="#destinationCarousel">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="sr-only visually-hidden">Previous</span>
                        </a>
                        <a class="carousel-control-next" href="#destinationCarousel" role="button" data-slide="next" data-bs-slide="next" data-bs-target="#destinationCarousel">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="sr-only visually-hidden">Next</span>
                        </a>
                    </div>
                    
                </div>
                @php 
                $leng = count($desk) ;
                @endphp
                @for($i = 1;$i < $leng ;$i++)
                <div class="col-lg-12 position-relative mt-0" data-aos="fade-up" data-aos-delay="150">
                    <p>{!! $desk[$i] !!}</p>
                </div>
                @endfor
            </div>
            

        </div>
    </section><!-- End About Section -->

    @if ($relatedProducts->isNotEmpty())
    <section id="related-products" class="home-tour-list section">
      <div class="container" data-aos="fade-up">
        <h3 class="section-subtitle mb-4">{{ $isId ? 'Tur yang Mungkin Anda Suka' : 'You Might Also Like' }}</h3>
        <div class="row gy-4">
          @foreach ($relatedProducts as $prd)
            @php $productPhotos = array_values(array_filter(explode(';', $prd->product_foto ?? ''), 'strlen')); @endphp
            <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="200">
              <div class="tour-card">
                <div class="tour-image">
                  @if ($productPhotos)
                    <a href="{{ route('mix_packages.detail', $prd->slug) }}" class="tour-image-link" aria-label="{{ $prd->product_name }}"><img src="{{ mediaPhotoUrl('products', $productPhotos[0]) }}" alt="{{ $prd->product_name }}" class="img-fluid" loading="lazy"></a>
                  @endif
                  @include('includes.product-recommendation-badge', ['product' => $prd])
                  @include('includes.product-price', ['prd' => $prd])
                </div>
                <div class="tour-content">
                  <h5><a href="{{ route('mix_packages.detail', $prd->slug) }}" class="tour-title-link">{{ $prd->product_name }}</a></h5>
                  @if (!empty($prd->tour_duration))
                    <div class="tour-meta">
                      <span class="duration"><i class="bi bi-clock"></i> {{ $prd->tour_duration }}</span>
                    </div>
                  @endif
                  <div class="tour-action">
                    <a href="{{ route('mix_packages.detail', $prd->slug) }}" class="btn-book">{{ $isId ? 'Lihat Tur' : 'View Tour' }}</a>
                    @include('includes.rating-summary', ['rating' => $ratings->get($prd->code)])
                  </div>
                </div>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </section><!-- End Related Products -->
    @endif

@stop