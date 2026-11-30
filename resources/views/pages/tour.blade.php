@extends('layouts.default')
@section('meta')
    <title>Bali Tour Packages with Private Driver - Bali Scenic</title>
    <meta content="Browse Bali tour packages with a private driver service. Customisable itineraries, fixed prices and friendly local guides." name="description">
    <meta content="tour bali, package tour, bali driver, private driver" name="keywords">
@endsection
@section('content')

    <!-- Page Title -->
    <div class="page-title dark-background" data-aos="fade" style="background-image: url(/assets/img/banner/{{ $banner ?? 'act.webp' }});">
      <div class="container position-relative">
        <h1>Find Your Perfect Tour</h1>
        <p>{{ app()->getLocale() === 'id' ? 'Pilih paket tur Bali dengan driver pribadi sesuai minat Anda.' : 'Choose a Bali tour package with a private driver that matches your interests.' }}</p>
        <nav class="breadcrumbs">
          <ol>
            <li><a href="{{ route('home') }}">Home</a></li>
            <li class="current">Tours</li>
          </ol>
        </nav>
      </div>
    </div><!-- End Page Title -->
    
    <!-- Travel Tours Section -->
    <section id="travel-tours" class="travel-tours section">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <!-- <div class="row">
          <div class="col-lg-8 mx-auto text-center mb-5">
            <h2>Find Your Perfect Tour</h2>
            <p>Discover unforgettable travel experiences with our curated collection of tours. Explore by destination, travel style, or date to find the adventure that's perfect for you.</p>
          </div>
        </div> -->

        <!-- Tour Filters -->
        <!-- <div class="row mb-5" data-aos="fade-up" data-aos-delay="200">
          <div class="col-12">
            <div class="tour-filters">
              <div class="row">
                <div class="col-lg-3 col-md-6 mb-3">
                  <select class="form-select">
                    <option value="">Select Destination</option>
                    <option value="paris">Paris</option>
                    <option value="bali">Bali</option>
                    <option value="tokyo">Tokyo</option>
                    <option value="rome">Rome</option>
                    <option value="thailand">Thailand</option>
                  </select>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                  <select class="form-select">
                    <option value="">Tour Type</option>
                    <option value="adventure">Adventure</option>
                    <option value="luxury">Luxury</option>
                    <option value="family">Family</option>
                    <option value="cultural">Cultural</option>
                    <option value="beach">Beach</option>
                  </select>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                  <select class="form-select">
                    <option value="">Duration</option>
                    <option value="1-3">1-3 Days</option>
                    <option value="4-7">4-7 Days</option>
                    <option value="8-14">8-14 Days</option>
                    <option value="15+">15+ Days</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
        </div> -->

        @if ($searchTerm !== '')
          <div class="alert alert-info" role="status">
            Search results for <strong>{{ $searchTerm }}</strong>
            @if ($product->isEmpty() && $tour->isEmpty())
              — no matching tours or packages found.
            @endif
          </div>
        @endif

        @if ($searchTerm === '' && count($availableTags))
        <!-- Tour Categories (from product tags) -->
        <div class="row mb-5" data-aos="fade-up" data-aos-delay="300">
          <div class="col-12">
            <h3 class="section-subtitle mb-4">{{ app()->getLocale() === 'id' ? 'Kategori Tur' : 'Tour Categories' }}</h3>
            <div class="tour-categories d-flex flex-wrap gap-3">
              <a href="{{ route('tour_packages') }}" class="tour-category {{ $activeTag === '' ? 'active' : '' }}">{{ app()->getLocale() === 'id' ? 'Semua' : 'All' }}</a>
              @foreach ($availableTags as $tag)
                <a href="{{ route('tour_packages', ['tag' => $tag]) }}" class="tour-category {{ mb_strtolower($activeTag) === mb_strtolower($tag) ? 'active' : '' }}" @if (mb_strtolower($activeTag) === mb_strtolower($tag)) aria-current="true" @endif>{{ $tag }}</a>
              @endforeach
            </div>
          </div>
        </div>
        @endif

        <section class="home-tour-list">
          <h3 class="section-subtitle mb-4">{{ $searchTerm !== '' ? 'Matching Mix Tours and Products' : 'All Mix Tours' }}</h3>
          <div class="row gy-6">
              @foreach ($product as $prd)
              <div class="col-lg-3 col-md-3" data-aos="fade-up" data-aos-delay="200">
                <div class="tour-card">
                  <div class="tour-image">
                    @php $gmbr = explode(";",$prd->product_foto) ; @endphp
                    <a href="{{ route('mix_packages.detail', $prd->slug) }}" class="tour-image-link" aria-label="{{ $prd->product_name }}"><img src="{{ asset('assets/img/products/'.$gmbr[0]) }}" alt="{{ $prd->product_name }}" class="img-fluid" loading="lazy"></a>
                    @include('includes.product-recommendation-badge', ['product' => $prd])
                    @include('includes.product-price', ['prd' => $prd])
                  </div>
                  <div class="tour-content">
                    <h5><a href="{{ route('mix_packages.detail', $prd->slug) }}" class="tour-title-link">{{ $prd->product_name }}</a></h5>
                    <div class="tour-meta">
                      @if (!empty($prd->tour_duration))
                        <span class="duration"><i class="bi bi-clock"></i> {{ $prd->tour_duration }}</span>
                      @endif
                    </div>
                    <div class="tour-highlights">
                      @php $parentTypes = explode(';', $prd->parent_type); @endphp
                      @foreach ($activities as $activity)
                        @if (in_array($activity->code, $parentTypes))
                          <a href="{{ route('mix_packages.detail', $prd->slug) }}"><span>{{ $activity->name }}</span></a>
                        @endif
                      @endforeach
                    </div>
                    <div class="tour-action">
                      @include('includes.rating-summary', ['rating' => $ratings->get($prd->code)])
                    </div>
                  </div>
                </div>
              </div>
              @endforeach
              @if ($product->isEmpty() && ($searchTerm !== '' || $activeTag !== ''))
                <p>No matching mix tours or products found.</p>
              @endif
          </div>
        </section>
        
        <!-- Pagination 2 Section -->
        <section >
          <div class="container">
              {{ $product->links('pagination::bootstrap-5') }}
          </div>
        </section><!-- /Pagination 2 Section -->



      </div>

    </section><!-- /Travel Tours Section -->

    

@stop