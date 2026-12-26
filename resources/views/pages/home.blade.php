@extends('layouts.default')
@section('media')
    <link rel="stylesheet" href="{{ asset('assets/css/place-detail.css') }}?v={{ filemtime(public_path('assets/css/place-detail.css')) }}">
@endsection
@section('meta')
    <title>Bali Scenic - Private Driver, Airport Transfer & Tours in Bali</title>
    <meta name="description" content="Discover and book unique travel experiences in Bali with bali scenic. From cultural tours to adventure activities, find authentic local experiences at the best prices.">
    <meta name="keywords" content="Bali tours, Indonesia travel, activities Bali, tour booking, travel experiences, adventure tours, cultural tours, Bali activities">
    <script type="application/ld+json">{!! json_encode([
        "\x40context" => 'https://schema.org',
        '@graph' => [
            ['@type' => 'TravelAgency', 'name' => 'Bali Scenic', 'url' => url('/'), 'logo' => asset('assets/img/logo.webp'), 'image' => asset('assets/img/travel/showcase-8.webp'), 'areaServed' => 'Bali, Indonesia'],
            ['@type' => 'WebSite', 'name' => 'Bali Scenic', 'url' => url('/'), 'inLanguage' => app()->getLocale()],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endsection

@section('content')
    

    <!-- Why Us Section -->
    <section id="why-us" class="why-us section">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        

        <!-- Featured Tours Section -->
        <section id="featured-tours" class="featured-tours section">

          <!-- Section Title -->
          <div class="container section-title" data-aos="fade-up">
            <h2>Mix Tours</h2>
            <div><span>Check Our</span> <span class="description-title">Custom Tour and Activity</span></div>
          </div><!-- End Section Title -->

          <div class="container" data-aos="fade-up" data-aos-delay="100">

            <div class="row gy-6 row-cols-2 row-cols-md-3 row-cols-lg-5 product-row">
              @foreach ($product as $prd)
              <div class="col" data-aos="fade-up" data-aos-delay="200">
                <div class="tour-card">
                  <div class="tour-image">
                    @include('includes.product-photo-slider', ['prd' => $prd, 'isId' => app()->getLocale() === 'id', 'lazy' => true])
                    @include('includes.product-recommendation-badge', ['product' => $prd])
                    @include('includes.product-price', ['prd' => $prd])
                    @include('includes.wishlist-button', [
                      'itemType' => 'product',
                      'itemCode' => $prd->code,
                      'isSaved' => in_array($prd->code, $wishlistProductCodes ?? [], true),
                      'isId' => app()->getLocale() === 'id',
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
                    
                    <!-- @php $convertedPrice = round($prd->price * session('currency_rate', 1), 2); @endphp -->
                    
                    <!-- <x-money amount="{{ $convertedPrice }}" currency="{{ session('currency', 'USD') }}" convert /> -->
                    <div class="tour-highlights">

                     
                      @foreach ($activities as $activity)
                      @php $parentTypes = explode(';', $prd->parent_type); @endphp
                        @if (in_array($activity->code, $parentTypes))
                          <a href="{{ route('mix_packages.detail', $prd->slug) }}" ><span>{{ $activity->name }}</span></a>
                        @endif
                      @endforeach
                    </div>
                    <div class="tour-action">
                      <!-- <a href="booking.html" class="btn-book">Book Now</a> -->
                      @include('includes.rating-summary', ['rating' => $ratings->get($prd->code)])
                    </div>
                  </div>
                </div>
              </div><!-- End Tour Item -->
              @endforeach

              

            </div>

            <div class="text-center mt-5" data-aos="fade-up" data-aos-delay="500">
              <a href="{{ route('tour_packages') }}" class="btn-view-all">View All Tours</a>
            </div>

          </div>

        </section><!-- /Featured Tours Section -->

        <!-- Why Choose Us -->
        <div class="why-choose-section">
          <div class="row justify-content-center">
            <div class="col-lg-10 mb-5" data-aos="fade-up" data-aos-delay="100">
              <h3 class="text-center">{{ __('whyus.why') }}</h3>
              <div class="row align-items-center gy-4 mt-2">
                <div class="col-md-6">
                  <ul class="why-points">
                    @foreach (__('whyus.points') as $point)
                      <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> <span>{{ $point }}</span></li>
                    @endforeach
                  </ul>
                </div>
                <div class="col-md-6 why-description">
                  <p>{{ __('whyus.why_desc') }}</p>
                  <p>{{ __('whyus.why_desc_closing') }}</p>
                </div>
              </div>
            </div>
          </div>

          <div class="why-benefits-grid">
            <div class="why-benefit-item" data-aos="fade-up" data-aos-delay="200">
              <div class="feature-card">
                <div class="feature-icon">
                  <i class="bi bi-people-fill"></i>
                </div>
                <h4>Local Experts</h4>
                <p>{{ app()->getLocale() === 'id' ? 'Para ahli lokal kami memiliki pengetahuan mendalam tentang Bali, memastikan Anda mendapatkan pengalaman dan wawasan terbaik selama perjalanan Anda.' : 'Our local experts have in-depth knowledge of Bali, ensuring you get the best experiences and insights during your trip.' }}</p>
              </div>
            </div>

            <div class="why-benefit-item" data-aos="fade-up" data-aos-delay="250">
              <div class="feature-card">
                <div class="feature-icon">
                  <i class="bi bi-shield-check"></i>
                </div>
                <h4>Safe &amp; Secure</h4>
                <p>{{ app()->getLocale() === 'id' ? 'Kami memprioritaskan keselamatan dan keamanan Anda, memastikan pengalaman perjalanan yang bebas khawatir selama petualangan Anda di Bali.' : 'We prioritize your safety and security, ensuring a worry-free travel experience throughout your Bali adventure.' }}</p>
              </div>
            </div>

            <div class="why-benefit-item" data-aos="fade-up" data-aos-delay="300">
              <div class="feature-card">
                <div class="feature-icon">
                  <i class="bi bi-tags-fill"></i>
                </div>
                <h4>Best Prices</h4>
                <p>{{ app()->getLocale() === 'id' ? 'Kami menawarkan harga terbaik untuk tur kami, memberikan nilai yang luar biasa tanpa mengorbankan kualitas.' : 'We offer the best prices for our tours, providing excellent value without compromising on quality.' }}</p>
              </div>
            </div>

            <div class="why-benefit-item" data-aos="fade-up" data-aos-delay="350">
              <div class="feature-card">
                <div class="feature-icon">
                  <i class="bi bi-headset"></i>
                </div>
                <h4>24/7 Support</h4>
                <p>{{ app()->getLocale() === 'id' ? 'Tim dukungan kami yang berdedikasi tersedia 24/7 untuk membantu Anda dengan pertanyaan atau masalah selama perjalanan Anda.' : 'Our dedicated support team is available 24/7 to assist you with any inquiries or issues during your trip.' }}</p>
              </div>
            </div>

            <div class="why-benefit-item" data-aos="fade-up" data-aos-delay="400">
              <div class="feature-card">
                <div class="feature-icon">
                  <i class="bi bi-wallet2"></i>
                </div>
                <h4>Low Price</h4>
                <p>{{ app()->getLocale() === 'id' ? 'Kami menawarkan harga yang kompetitif untuk memastikan Anda mendapatkan pengalaman terbaik di Bali tanpa menguras kantong.' : 'We offer competitive pricing to ensure you get the most out of your Bali experience without breaking the bank.' }}</p>
              </div>
            </div>

            
          </div><!-- End Features Grid -->
        </div><!-- End Why Choose Us -->

      </div>

    </section><!-- /Why Us Section -->

    @if ($featuredDestination || $destination->isNotEmpty())
      <section id="featured-destinations" class="featured-destinations section">
        <div class="container section-title" data-aos="fade-up">
          <h2>{{ app()->getLocale() === 'id' ? 'Destinasi Unggulan' : 'Featured Destinations' }}</h2>
          <div><span>{{ app()->getLocale() === 'id' ? 'Jelajahi' : 'Explore' }}</span> <span class="description-title">{{ app()->getLocale() === 'id' ? 'Destinasi Bali' : 'Bali Destinations' }}</span></div>
        </div>

        <div class="container" data-aos="fade-up" data-aos-delay="100">
          <div class="row">
            @if ($featuredDestination)
              @php $featuredPhotos = array_values(array_filter(explode(';', $featuredDestination->foto ?? ''), 'strlen')); @endphp
              <div class="{{ $destination->isNotEmpty() ? 'col-lg-6' : 'col-12' }}" data-aos="zoom-in" data-aos-delay="200">
                <div class="featured-destination">
                  <div class="destination-overlay">
                    @if ($featuredPhotos)
                      <img src="{{ mediaPhotoUrl('destinasi', $featuredPhotos[0]) }}" alt="{{ $featuredDestination->name }}" class="img-fluid" loading="lazy" decoding="async">
                    @endif
                    <div class="destination-info">
                      <span class="destination-tag">{{ app()->getLocale() === 'id' ? 'Destinasi utama' : 'Main destination' }}</span>
                      <h3>{{ $featuredDestination->name }}</h3>
                      <p class="location"><i class="bi bi-geo-alt-fill"></i> {{ \App\Support\DestinationAreas::labels($featuredDestination->type, \App\Support\DestinationAreas::options()) }}</p>
                      <p class="description">{{ \Illuminate\Support\Str::limit(strip_tags($featuredDestination->deskripsi ?? ''), 220) }}</p>
                      @include('includes.wishlist-button', [
                        'itemType' => 'destination',
                        'itemCode' => $featuredDestination->code,
                        'isSaved' => in_array($featuredDestination->code, $wishlistDestinationCodes ?? [], true),
                        'isId' => app()->getLocale() === 'id',
                        'compact' => true,
                      ])
                      <a href="{{ route('destinations.detail', ['slug' => $featuredDestination->slug]) }}" class="explore-btn">
                        <span>{{ app()->getLocale() === 'id' ? 'Jelajahi' : ' View details' }}</span>
                        <i class="bi bi-arrow-right"></i>
                      </a>
                      <a href="{{ route('destinations') }}" class="explore-btn">
                        <span>{{ app()->getLocale() === 'id' ? 'Jelajahi' : 'Explore now' }}</span>
                        <i class="bi bi-arrow-right"></i>
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            @endif

            @if ($destination->isNotEmpty())
              <div class="{{ $featuredDestination ? 'col-lg-6' : 'col-12' }}">
                <div class="additional-destinations {{ $featuredDestination ? '' : 'no-featured' }}">
                  @foreach ($destination as $dst)
                    @php $destinationPhotos = array_values(array_filter(explode(';', $dst->foto ?? ''), 'strlen')); @endphp
                    <div class="additional-destination-item" data-aos="fade-left" data-aos-delay="300">
                      <div class="compact-destination">
                        @if ($destinationPhotos)
                          <div class="destination-image">
                            <img src="{{ mediaPhotoUrl('destinasi', $destinationPhotos[0]) }}" alt="{{ $dst->name }}" class="img-fluid" loading="lazy">
                          </div>
                        @endif
                        <div class="destination-details">
                          <h4>{{ $dst->name }}</h4>
                          <p class="location"><i class="bi bi-geo-alt"></i> {{ \App\Support\DestinationAreas::labels($dst->type, \App\Support\DestinationAreas::options()) }}</p>
                          <p class="brief">{{ \Illuminate\Support\Str::limit(strip_tags($dst->deskripsi ?? ''), 120) }}</p>
                          <a href="{{ route('destinations.detail', ['slug' => $dst->slug]) }}" class="quick-link">
                            {{ app()->getLocale() === 'id' ? 'Lihat detail' : 'View details' }} <i class="bi bi-chevron-right"></i>
                          </a>
                          @include('includes.wishlist-button', [
                            'itemType' => 'destination',
                            'itemCode' => $dst->code,
                            'isSaved' => in_array($dst->code, $wishlistDestinationCodes ?? [], true),
                            'isId' => app()->getLocale() === 'id',
                            'compact' => true,
                          ])
                        </div>
                      </div>
                    </div>
                  @endforeach
                </div>
              </div>
            @endif
          </div>
        </div>
      </section>
    @endif

    <section id="featured-activities" class="home-activities section">
      <div class="container">
        <div class="activities-heading" data-aos="fade-up">
          <div>
            <span class="activities-eyebrow">MADE FOR YOUR BALI STORY</span>
            <h2>Find Your Next <span>Adventure</span></h2>
          </div>
          <p>Explore local experiences, from ocean adventures to cultural discoveries.</p>
        </div>

        <div class="row g-4">
          @forelse (($activities ?? collect())->take(6) as $activity)
            @php
              $activityPhotos = explode(';', (string) ($activity->foto ?? ''));
              $activityImage = trim($activityPhotos[0] ?? '');
              $activityType = trim((string) ($activity->type ?? 'Experience'));
            @endphp
            <div class="col-lg-2 col-md-4 col-6" data-aos="fade-up" data-aos-delay="{{ 100 + ($loop->index * 100) }}">
              <a href="{{ route('activities.detail', $activity->slug) }}" class="home-activity-card">
                <img
                  src="{{ $activityImage !== '' ? mediaPhotoUrl('activity', $activityImage) : asset('assets/img/banner/act.webp') }}"
                  alt="{{ $activity->name }}"
                  class="home-activity-image"
                  loading="lazy">
                <span class="home-activity-number">{{ sprintf('%02d', $loop->iteration) }}</span>
                <div class="home-activity-content">
                  <span class="home-activity-type">{{ $activityType }}</span>
                  <h3>{{ $activity->name }}</h3>
                  <p>{{ \Illuminate\Support\Str::limit(strip_tags($activity->deskripsi ?? ''), 125) }}</p>
                  <span class="home-activity-link">Explore activity <i class="bi bi-arrow-up-right"></i></span>
                </div>
              </a>
            </div>
          @empty
            <div class="col-12">
              <p class="text-center mb-0">Activities are coming soon.</p>
            </div>
          @endforelse
        </div>

        <div class="text-center mt-5" data-aos="fade-up">
          <a href="{{ route('activities') }}" class="home-activities-all">View all activities <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
    </section>

    <section id="home-travel-guides" class="home-travel-guides section">
      <div class="container">
        <div class="activities-heading" data-aos="fade-up">
          <div>
            <span class="activities-eyebrow">{{ app()->getLocale() === 'id' ? 'PERJALANAN BALI YANG LEBIH BERARTI' : 'MADE FOR YOUR BALI STORY' }}</span>
            <h2>{{ app()->getLocale() === 'id' ? 'Temukan' : 'Find Your' }} <span>{{ app()->getLocale() === 'id' ? 'Panduan Perjalanan' : 'Travel Guide' }}</span></h2>
          </div>
          <p>{{ app()->getLocale() === 'id' ? 'Dapatkan tips praktis dan wawasan lokal untuk liburan Bali yang lebih berkesan.' : 'Get practical tips and local insights for a more memorable Bali trip.' }}</p>
        </div>

        <div class="special-offers">
          <div class="row gy-4">
            @forelse (($travelGuides ?? collect()) as $guide)
            @php
              $guidePhotos = array_values(array_filter(explode(';', $guide->photos ?? ''), 'strlen'));
              $guideImage = $guidePhotos[0] ?? null;
              $guideExcerpt = \Illuminate\Support\Str::limit($guide->meta_description ?: strip_tags($guide->content), 90);
            @endphp
            <article class="col-lg-3 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="{{ 100 + ($loop->index * 100) }}">
              <div class="offer-banner">
                <div class="offer-content">
                  <div class="discount-badge">{{ app()->getLocale() === 'id' ? 'Panduan Perjalanan' : 'Travel Guide' }}</div>
                  <h4>{{ $guide->title }}</h4>
                  <p>{{ $guideExcerpt }}</p>
                  <a href="{{ route('travel_guides.detail', ['slug' => $guide->slug]) }}" class="btn btn-accent">
                    {{ app()->getLocale() === 'id' ? 'Baca artikel' : 'Read article' }}
                  </a>
                </div>
                <a href="{{ route('travel_guides.detail', ['slug' => $guide->slug]) }}" class="offer-image">
                  <img
                    src="{{ $guideImage ? mediaPhotoUrl('travel-guide', $guideImage) : asset('assets/img/travel/showcase-8.webp') }}"
                    alt="{{ $guide->title }}"
                    loading="lazy">
                </a>
              </div>
            </article>
            @empty
              <div class="col-12">
                <p class="text-center mb-0">{{ app()->getLocale() === 'id' ? 'Belum ada artikel panduan perjalanan.' : 'No travel guides are available yet.' }}</p>
              </div>
            @endforelse
          </div>
        </div>

        <div class="text-center mt-5" data-aos="fade-up">
          <a href="{{ route('travel_guides') }}" class="home-activities-all">
            {{ app()->getLocale() === 'id' ? 'Lihat semua panduan' : 'View all travel guides' }}
            <i class="bi bi-arrow-right"></i>
          </a>
        </div>
      </div>
    </section>

    <!-- Testimonials Home Section -->
    <!-- <section id="testimonials-home" class="testimonials-home section">

      
      <div class="container section-title" data-aos="fade-up">
        <h2>Testimonials</h2>
        <div><span>What Our Customers</span> <span class="description-title">Are Saying</span></div>
      </div>

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="swiper init-swiper">
          <script type="application/json" class="swiper-config">
            {
              "loop": true,
              "speed": 600,
              "autoplay": {
                "delay": 5000
              },
              "slidesPerView": "auto",
              "pagination": {
                "el": ".swiper-pagination",
                "type": "bullets",
                "clickable": true
              },
              "breakpoints": {
                "320": {
                  "slidesPerView": 1,
                  "spaceBetween": 40
                },
                "1200": {
                  "slidesPerView": 3,
                  "spaceBetween": 1
                }
              }
            }
          </script>
          <div class="swiper-wrapper">

            <div class="swiper-slide">
              <div class="testimonial-item">
                <p>
                  <i class="bi bi-quote quote-icon-left"></i>
                  <span>Proin iaculis purus consequat sem cure digni ssim donec porttitora entum suscipit rhoncus. Accusantium quam, ultricies eget id, aliquam eget nibh et. Maecen aliquam, risus at semper.</span>
                  <i class="bi bi-quote quote-icon-right"></i>
                </p>
                <img src="/assets/img/person/person-m-9.webp" class="testimonial-img" alt="" loading="lazy" decoding="async">
                <h3>Saul Goodman</h3>
                <h4>Ceo &amp; Founder</h4>
              </div>
            </div>

            <div class="swiper-slide">
              <div class="testimonial-item">
                <p>
                  <i class="bi bi-quote quote-icon-left"></i>
                  <span>Export tempor illum tamen malis malis eram quae irure esse labore quem cillum quid malis quorum velit fore eram velit sunt aliqua noster fugiat irure amet legam anim culpa.</span>
                  <i class="bi bi-quote quote-icon-right"></i>
                </p>
                <img src="/assets/img/person/person-f-5.webp" class="testimonial-img" alt="" loading="lazy" decoding="async">
                <h3>Sara Wilsson</h3>
                <h4>Designer</h4>
              </div>
            </div>

            <div class="swiper-slide">
              <div class="testimonial-item">
                <p>
                  <i class="bi bi-quote quote-icon-left"></i>
                  <span>Enim nisi quem export duis labore cillum quae magna enim sint quorum nulla quem veniam duis minim tempor labore quem eram duis noster aute amet eram fore quis sint minim.</span>
                  <i class="bi bi-quote quote-icon-right"></i>
                </p>
                <img src="/assets/img/person/person-f-12.webp" class="testimonial-img" alt="" loading="lazy" decoding="async">
                <h3>Jena Karlis</h3>
                <h4>Store Owner</h4>
              </div>
            </div>

            <div class="swiper-slide">
              <div class="testimonial-item">
                <p>
                  <i class="bi bi-quote quote-icon-left"></i>
                  <span>Fugiat enim eram quae cillum dolore dolor amet nulla culpa multos export minim fugiat dolor enim duis veniam ipsum anim magna sunt elit fore quem dolore labore illum veniam.</span>
                  <i class="bi bi-quote quote-icon-right"></i>
                </p>
                <img src="/assets/img/person/person-m-12.webp" class="testimonial-img" alt="" loading="lazy" decoding="async">
                <h3>Matt Brandon</h3>
                <h4>Freelancer</h4>
              </div>
            </div>

            <div class="swiper-slide">
              <div class="testimonial-item">
                <p>
                  <i class="bi bi-quote quote-icon-left"></i>
                  <span>Quis quorum aliqua sint quem legam fore sunt eram irure aliqua veniam tempor noster veniam sunt culpa nulla illum cillum fugiat legam esse veniam culpa fore nisi cillum quid.</span>
                  <i class="bi bi-quote quote-icon-right"></i>
                </p>
                <img src="/assets/img/person/person-m-13.webp" class="testimonial-img" alt="" loading="lazy" decoding="async">
                <h3>John Larson</h3>
                <h4>Entrepreneur</h4>
              </div>
            </div>

          </div>
          <div class="swiper-pagination"></div>
        </div>

      </div>

    </section> -->
    <!-- /Testimonials Home Section -->

    
   

@stop