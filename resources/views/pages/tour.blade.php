@extends('layouts.default')
@section('media')
    <link rel="stylesheet" href="{{ asset('assets/css/place-detail.css') }}?v={{ filemtime(public_path('assets/css/place-detail.css')) }}">
@endsection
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
    <section id="travel-tours" class="featured-tours section">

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

        <section class="home-tour-list tour-filterable" id="tourList" data-page-size="12">
          <h3 class="section-subtitle mb-4">{{ $searchTerm !== '' ? 'Matching Mix Tours and Products' : 'All Mix Tours' }}</h3>
          @php $isId = app()->getLocale() === 'id'; $areaOptions ??= []; $productAreas ??= []; @endphp
          <div class="tour-sort-bar" role="toolbar" aria-label="{{ $isId ? 'Filter tur' : 'Filter tours' }}">
            <button type="button" class="tour-sort-btn active" data-filter="featured">{{ $isId ? 'Unggulan' : 'Featured' }}</button>
            <button type="button" class="tour-sort-btn" data-filter="popular">{{ $isId ? 'Populer' : 'Popular' }}</button>
            <button type="button" class="tour-sort-btn" data-filter="best">{{ $isId ? 'Pilihan Terbaik' : 'Best Choice' }}</button>
            <button type="button" class="tour-sort-btn" data-filter="offer">{{ $isId ? 'Penawaran Spesial' : 'Special Offer' }}</button>
            <button type="button" class="tour-sort-btn" data-filter="low">{{ $isId ? 'Harga Terendah' : 'Low Price' }}</button>
            @if (count($areaOptions))
              <select class="tour-sort-area" aria-label="Area">
                <option value="">{{ $isId ? 'Semua Area' : 'All Areas' }}</option>
                @foreach ($areaOptions as $areaKey => $areaLabel)
                  <option value="{{ $areaKey }}">{{ $areaLabel }}</option>
                @endforeach
              </select>
            @endif
          </div>
          <div class="row gy-6 row-cols-2 row-cols-md-3 row-cols-lg-5 tour-grid" id="tourGrid">
              @foreach ($product as $prd)
              @php
                $discountPercent = max(0, min(100, (int) ($prd->discount_percent ?? 0)), min(100, (int) ($prd->discount_percent_2_3 ?? 0)), min(100, (int) ($prd->discount_percent_4_plus ?? 0)));
                $badge = $prd->recommendation_badge ?? '';
              @endphp
              <div class="col tour-item" data-order="{{ $loop->index }}" data-badge="{{ $badge }}" data-offer="{{ $discountPercent > 0 ? 1 : 0 }}" data-price="{{ discountedPrice($prd->price, $discountPercent) }}" data-areas="{{ implode(' ', $productAreas[$prd->id] ?? []) }}">
                <div class="tour-card">
                  <div class="tour-image">
                    @include('includes.product-photo-slider', ['prd' => $prd, 'isId' => $isId, 'lazy' => true])
                    @include('includes.product-recommendation-badge', ['product' => $prd])
                    @include('includes.product-price', ['prd' => $prd])
                    @include('includes.wishlist-button', [
                      'itemType' => 'product',
                      'itemCode' => $prd->code,
                      'isSaved' => in_array($prd->code, $wishlistProductCodes ?? [], true),
                      'isId' => $isId,
                      'compact' => true,
                      'overlay' => true,
                    ])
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
          </div>
          <p class="tour-empty" id="tourEmpty" @if ($product->isNotEmpty()) hidden @endif>{{ $isId ? 'Tidak ada tur yang cocok.' : 'No matching mix tours or products found.' }}</p>
          <div class="text-center mt-5">
            <button type="button" class="btn-view-all tour-load-more" id="tourLoadMore" hidden>{{ $isId ? 'Muat Lebih Banyak' : 'Load More' }}</button>
          </div>
        </section>

        <script>
          (function () {
            var root = document.getElementById('tourList');
            var grid = document.getElementById('tourGrid');
            var more = document.getElementById('tourLoadMore');
            var empty = document.getElementById('tourEmpty');
            var select = root.querySelector('.tour-sort-area');
            var size = Number(root.dataset.pageSize);
            var items = Array.prototype.slice.call(grid.children);
            var filter = 'featured';
            var shown = size;

            function matches(item) {
              var d = item.dataset;
              if (select && select.value && d.areas.split(' ').indexOf(select.value) === -1) return false;
              if (filter === 'popular') return d.badge === 'popular';
              if (filter === 'best') return d.badge === 'top_pick' || d.badge === 'best_value';
              if (filter === 'offer') return d.offer === '1';
              return true;
            }

            function render() {
              var list = items.slice().sort(function (a, b) {
                return filter === 'low' ? a.dataset.price - b.dataset.price : a.dataset.order - b.dataset.order;
              });
              var visible = 0, total = 0;
              list.forEach(function (item) {
                grid.appendChild(item);
                var ok = matches(item);
                if (ok) total++;
                item.hidden = !(ok && visible < shown);
                if (!item.hidden) visible++;
              });
              more.hidden = visible >= total;
              empty.hidden = total > 0;
            }

            root.querySelectorAll('.tour-sort-btn').forEach(function (button) {
              button.addEventListener('click', function () {
                root.querySelectorAll('.tour-sort-btn').forEach(function (b) { b.classList.toggle('active', b === button); });
                filter = button.dataset.filter;
                shown = size;
                render();
              });
            });
            if (select) select.addEventListener('change', function () { shown = size; render(); });
            more.addEventListener('click', function () { shown += size; render(); });
            render();
          })();
        </script>
        
        <!-- Pagination 2 Section -->
        <section >
          <div class="container">
              {{ $product->links('pagination::bootstrap-5') }}
          </div>
        </section><!-- /Pagination 2 Section -->



      </div>

    </section><!-- /Travel Tours Section -->

    

@stop