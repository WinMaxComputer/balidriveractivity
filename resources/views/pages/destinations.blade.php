@extends('layouts.default')
@section('meta')
    <title>Best Bali Destinations by Area - Bali Scenic</title>
    <meta content="Explore the best destinations in Bali by area: Ubud, Uluwatu, Seminyak, Canggu, Nusa Dua and more." name="description">
    <meta content="bali good tour, car rental bali, ubud tour, bali tour" name="keywords">
@endsection
@section('content')
    @php $isId = app()->getLocale() === 'id'; @endphp
    
    <!-- Page Title -->
    <div class="page-title dark-background" data-aos="fade" style="background-image: url(/assets/img/banner/{{ $banner ?? 'ubud.webp' }});">
      <div class="container position-relative">
        <h1>{{ $isId ? 'Destinasi' : 'Destinations' }}</h1>
        <p>{{ $isId ? 'Jelajahi destinasi terbaik di Bali berdasarkan area.' : 'Explore the best destinations in Bali by area.' }}</p>
        <nav class="breadcrumbs">
          <ol>
            <li><a href="{{ route('home') }}">Home</a></li>
            <li class="current">{{ $isId ? 'Destinasi' : 'Destinations' }}</li>
          </ol>
        </nav>
      </div>
    </div><!-- End Page Title -->

    <!-- Travel Destinations Section -->
    <section id="travel-destinations" class="travel-destinations section">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <!-- <div class="row">
          <div class="col-lg-8 mx-auto text-center">
            <h2>Uncover Captivating Travel Experiences</h2>
            <p class="mb-5">From the bustling energy of cosmopolitan cities to the serene embrace of untouched wilderness, embark on incredible journeys to the planet's most enchanting destinations. We're here to help you craft memories that will last a lifetime.</p>
          </div>
        </div> -->

        <div class="isotope-layout" data-default-filter="*" data-layout="masonry" data-sort="original-order">
          <ul class="destination-filters isotope-filters" data-aos="fade-up" data-aos-delay="200">
            <li data-filter="*" class="filter-active">{{ $isId ? 'Semua Area' : 'All Areas' }}</li>
            @foreach ($areas as $area)
              <li data-filter=".filter-{{ $area->key }}">{{ ucfirst($area->name) }}</li>
            @endforeach
          </ul><!-- End Destination Filters -->

          <div class="row gy-4 isotope-container" data-aos="fade-up" data-aos-delay="300">

          @forelse ($destination as $dst)
            @php
              $gmbr = array_values(array_filter(explode(';', $dst->foto ?? ''), 'strlen'));
              $typeKeys = \App\Support\DestinationAreas::parse($dst->type);
              $areaLabel = \App\Support\DestinationAreas::labels($dst->type, $areaNames->all());
            @endphp
            <div class="col-lg-4 col-md-6 destination-item isotope-item {{ implode(' ', array_map(fn ($key) => 'filter-'.$key, $typeKeys)) }}">
              <div class="destination-tile-wrapper">
              <a href="{{ route('destinations.detail', ['slug' => $dst->slug]) }}" class="destination-tile">
                <div class="tile-image">
                  @if ($gmbr)
                    <img src="{{ mediaPhotoUrl('destinasi', $gmbr[0]) }}" alt="{{ $dst->name }}" class="img-fluid" loading="lazy">
                  @endif
                  <div class="overlay-content">
                    <span class="destination-tag luxury">{{ strtoupper($typeKeys ? ($areaNames[$typeKeys[0]] ?? $typeKeys[0]) : '') }}</span>
                    <div class="destination-info">
                      <h4>{{ $dst->name }}</h4>
                      <p>{{ \Illuminate\Support\Str::limit(strip_tags($dst->deskripsi ?? ''), 100) }}</p>
                      <div class="destination-stats">
                        <span class="tours-available"><i class="bi bi-geo-alt"></i> {{ $areaLabel }}</span>
                        <span class="starting-price">{{ $isId ? 'Lihat detail' : 'View details' }} <i class="bi bi-arrow-right"></i></span>
                      </div>
                    </div>
                  </div>
                </div>
              </a>
              @include('includes.wishlist-button', [
                'itemType' => 'destination',
                'itemCode' => $dst->code,
                'isSaved' => in_array($dst->code, $wishlistDestinationCodes ?? [], true),
                'isId' => $isId,
                'compact' => true,
                'overlay' => true,
              ])
              </div>
            </div><!-- End Destination Item -->
          @empty
            <p class="text-center">{{ $isId ? 'Belum ada destinasi.' : 'No destinations yet.' }}</p>
          @endforelse
            

          </div><!-- End Destinations Container -->

        </div>

        <div class="row mt-5">
          <div class="col-lg-10 mx-auto text-center" data-aos="fade-up" data-aos-delay="400">
            <div class="planning-assistance">
              <div class="assistance-content">
                <h3>Let Our Team Help Curate Your Perfect Expedition</h3>
                <p>Unsure which destination aligns with your travel aspirations? Our seasoned travel advisors are poised to design a bespoke itinerary tailored just for you.</p>
                <div class="assistance-actions">
                  <a href="#" class="btn btn-primary">Receive Complimentary Consultation</a>
                  <a href="#" class="btn btn-outline">Explore All Available Tours</a>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>

    </section><!-- /Travel Destinations Section -->

    

@stop