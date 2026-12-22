@extends('layouts.default')
@section('media')
    <link rel="stylesheet" href="{{ asset('assets/css/place-detail.css') }}?v={{ filemtime(public_path('assets/css/place-detail.css')) }}">
@endsection
@section('meta')
    @php
        $mixSeoDescription = ($mixDetail[0]->meta_description ?? '') ?: \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($mixDetail[0]->product_des ?? '')))), 160);
        $mixShareUrl = route('mix_packages.detail', ['locale' => app()->getLocale(), 'slug' => $mixDetail[0]->slug]);
        $mixPhotos = array_values(array_filter(array_map('trim', explode(';', $mixDetail[0]->product_foto ?? '')), 'strlen'));
        $mixShareImage = $mixPhotos
            ? route('product.share-image', ['id' => $mixDetail[0]->id, 'version' => substr(hash('sha256', $mixPhotos[0]), 0, 16)])
            : asset('assets/img/social-fallback.jpg');
        $mixIsId = app()->getLocale() === 'id';
    @endphp
    <title>{{ ($mixDetail[0]->meta_title ?? '') ?: $mixDetail[0]->product_name.' | Bali Tour Packages - Bali Scenic' }}</title>
    <meta name="description" content="{{ $mixSeoDescription }}">
    <meta property="og:title" content="{{ ($mixDetail[0]->meta_title ?? '') ?: $mixDetail[0]->product_name.' | Bali Tour Packages - Bali Scenic' }}">
    <meta property="og:description" content="{{ $mixSeoDescription }}">
    <meta property="og:url" content="{{ $mixShareUrl }}">
    <meta property="og:image" content="{{ $mixShareImage }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="{{ $mixPhotos ? 1200 : 512 }}">
    <meta property="og:image:height" content="{{ $mixPhotos ? 630 : 512 }}">
    <meta property="og:image:alt" content="{{ $mixDetail[0]->product_name }}">
    <meta name="twitter:image" content="{{ $mixShareImage }}">
    <link rel="canonical" href="{{ $mixShareUrl }}">
    @foreach (['en', 'id'] as $language)
      @if (isset($mixTranslations) && isset($mixTranslations[$language]))
        <link rel="alternate" hreflang="{{ $language }}" href="{{ route('mix_packages.detail', ['locale' => $language, 'slug' => $mixTranslations[$language]->slug]) }}">
      @endif
    @endforeach
    <meta content="{{ $mixDetail[0]->meta_keyword ?: 'bali good tour, car rental bali, ubud tour, bali tour '.$mixDetail[0]->slug }}" name="keywords">

@endsection
@section('content')
    
    <!-- Page Title -->
    <div class="page-title dark-background" data-aos="fade" style="background-image: url('{{ asset('assets/img/travel/showcase-8.webp') }}');">
      <div class="container position-relative">
        <h1>{{ $mixDetail[0]->product_name }}</h1>
        <div class="product-detail-meta">
          @if (!empty($mixDetail[0]->tour_duration))
            <span class="product-detail-duration"><i class="bi bi-clock"></i> Estimated tour: {{ $mixDetail[0]->tour_duration }}</span>
          @endif
          @include('includes.product-recommendation-badge', ['product' => $mixDetail[0], 'inline' => true])
        </div>
        @include('includes.wishlist-button', [
          'itemType' => 'product',
          'itemCode' => $mixDetail[0]->code,
          'isSaved' => in_array($mixDetail[0]->code, $wishlistProductCodes ?? [], true),
          'isId' => $mixIsId,
        ])
        <nav class="breadcrumbs">
          <ol>
            <li><a href="{{ route('home') }}">Home</a></li>
            <li class="current">Tour Details</li>
          </ol>
        </nav>
      </div>
    </div><!-- End Page Title -->

      <!-- Gallery Slider Section -->
      <section id="about" class="about">
        <div class="container">


          @php
            $galleryPhotos = $mixPhotos;
            if (empty($galleryPhotos)) {
                $galleryPhotos = ['1.webp', '2.webp', '3.webp', '4.webp', '5.webp'];
            }
            $featuredPhotos = array_slice($galleryPhotos, 0, 5);
            $galleryPhotoUrls = array_map(function ($photo) {
                return mediaPhotoUrl('products', $photo);
            }, $galleryPhotos);
          @endphp

          <style>
            .gallery-showcase {
              display: grid;
              grid-template-columns: 1.8fr 1fr 1fr;
              grid-template-rows: repeat(2, 160px);
              gap: 12px;
              max-width: 980px;
              margin: 0 auto 28px;
            }

            .gallery-showcase-item {
              position: relative;
              overflow: hidden;
              border-radius: 22px;
              box-shadow: 0 18px 35px rgba(17, 24, 39, 0.12);
              background: #f2f2f2;
              cursor: pointer;
            }

            .gallery-showcase-item img {
              width: 100%;
              height: 100%;
              object-fit: cover;
              display: block;
              transition: transform 0.35s ease;
            }

            .gallery-showcase-item:hover img {
              transform: scale(1.05);
            }

            .gallery-showcase-item.featured {
              grid-row: span 2;
            }

            .gallery-overlay {
              position: absolute;
              inset: 0;
              display: flex;
              align-items: center;
              justify-content: center;
              background: rgba(15, 23, 42, 0.45);
              color: #fff;
              font-size: 1.2rem;
              font-weight: 700;
              letter-spacing: 0.04em;
            }

            .gallery-lightbox {
              position: fixed;
              inset: 0;
              background: rgba(15, 23, 42, 0.85);
              display: none;
              align-items: center;
              justify-content: center;
              z-index: 9999;
              padding: 24px;
            }

            .gallery-lightbox.active {
              display: flex;
            }

            .gallery-lightbox img {
              max-width: 90vw;
              max-height: 85vh;
              border-radius: 18px;
              object-fit: contain;
              box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35);
              background: #fff;
            }

            .gallery-lightbox-close {
              position: absolute;
              top: 18px;
              right: 22px;
              font-size: 2.2rem;
              color: #fff;
              cursor: pointer;
              line-height: 1;
            }

            .gallery-nav-btn {
              position: absolute;
              top: 50%;
              transform: translateY(-50%);
              width: 48px;
              height: 48px;
              border: none;
              border-radius: 50%;
              background: rgba(255, 255, 255, 0.2);
              color: #fff;
              font-size: 2rem;
              display: flex;
              align-items: center;
              justify-content: center;
              cursor: pointer;
              backdrop-filter: blur(4px);
              transition: background 0.2s ease;
            }

            .gallery-nav-btn:hover {
              background: rgba(255, 255, 255, 0.35);
            }

            .gallery-nav-prev {
              left: 24px;
            }

            .gallery-nav-next {
              right: 24px;
            }

            @media (max-width: 768px) {
              .gallery-showcase {
                grid-template-columns: repeat(4, 1fr);
                grid-template-rows: auto;
                gap: 8px;
              }

              .gallery-showcase-item {
                border-radius: 12px;
                aspect-ratio: 1 / 1;
                box-shadow: 0 6px 14px rgba(17, 24, 39, 0.12);
              }

              .gallery-showcase-item.featured {
                grid-column: 1 / -1;
                grid-row: auto;
                aspect-ratio: 16 / 10;
                border-radius: 16px;
              }

              .gallery-overlay {
                font-size: 0.85rem;
              }

              .gallery-nav-btn {
                width: 42px;
                height: 42px;
                font-size: 1.5rem;
              }
            }
          </style>

          <div class="gallery-showcase" id="galleryShowcase">
            @foreach ($featuredPhotos as $index => $photo)
              @php
                $photoPath = mediaPhotoUrl('products', $photo);
                $isFeatured = $index === 0;
                $showOverlay = $index === 4 && count($galleryPhotos) > 5;
              @endphp

              <div class="gallery-showcase-item {{ $isFeatured ? 'featured' : '' }}" data-index="{{ $index }}" aria-label="Open photo {{ $index + 1 }}">
                <img src="{{ $photoPath }}" alt="Tour photo {{ $index + 1 }}">
                @if ($showOverlay)
                  <div class="gallery-overlay">+{{ count($galleryPhotos) - 5 }} Foto</div>
                @endif
              </div>
            @endforeach
          </div>

          <div class="gallery-lightbox" id="galleryLightbox" aria-label="Photo preview">
            <span class="gallery-lightbox-close" id="galleryLightboxClose" aria-label="Close gallery">&times;</span>
            <button class="gallery-nav-btn gallery-nav-prev" id="galleryPrevBtn" type="button" aria-label="Previous photo">&#8249;</button>
            <img id="galleryLightboxImage" src="" alt="Full size gallery image">
            <button class="gallery-nav-btn gallery-nav-next" id="galleryNextBtn" type="button" aria-label="Next photo">&#8250;</button>
          </div>

          <script>
            document.addEventListener('DOMContentLoaded', function () {
              const modal = document.getElementById('galleryLightbox');
              const modalImage = document.getElementById('galleryLightboxImage');
              const closeBtn = document.getElementById('galleryLightboxClose');
              const prevBtn = document.getElementById('galleryPrevBtn');
              const nextBtn = document.getElementById('galleryNextBtn');
              const photos = @json($galleryPhotoUrls);
              const items = Array.from(document.querySelectorAll('.gallery-showcase-item'));
              let currentIndex = 0;

              function openLightbox(index) {
                if (photos.length === 0) return;
                currentIndex = index;
                modalImage.src = photos[currentIndex];
                modal.classList.add('active');
              }

              function closeLightbox() {
                modal.classList.remove('active');
                modalImage.src = '';
              }

              function showNext() {
                if (photos.length === 0) return;
                currentIndex = (currentIndex + 1) % photos.length;
                modalImage.src = photos[currentIndex];
              }

              function showPrev() {
                if (photos.length === 0) return;
                currentIndex = (currentIndex - 1 + photos.length) % photos.length;
                modalImage.src = photos[currentIndex];
              }

              items.forEach(function (item) {
                item.addEventListener('click', function () {
                  openLightbox(Number(item.getAttribute('data-index')));
                });
              });

              closeBtn.addEventListener('click', closeLightbox);
              prevBtn.addEventListener('click', showPrev);
              nextBtn.addEventListener('click', showNext);

              modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                  closeLightbox();
                }
              });

              document.addEventListener('keydown', function (event) {
                if (!modal.classList.contains('active')) return;

                if (event.key === 'Escape') {
                  closeLightbox();
                }

                if (event.key === 'ArrowRight') {
                  showNext();
                }

                if (event.key === 'ArrowLeft') {
                  showPrev();
                }
              });
            });
          </script>
        </div>
      </section><!-- End Gallery Slider Section -->

    <!-- Travel Tour Details Section -->
    <section id="travel-tour-details" class="travel-tour-details section">

      <div class="container">

        <details class="toc" id="pageToc" data-toc-scope="#travel-tour-details" data-toc-exclude=".booking-sidebar, .tour-pricing" hidden open>
          <summary>{{ app()->getLocale() === 'id' ? 'Daftar Isi' : 'Table of Contents' }}</summary>
          <div class="toc-body"></div>
        </details>

      



        <!-- Tour Overview -->
        <div class="tour-overview">
          <div class="row">


            <div class="col-lg-8">
              @include('includes.rating-summary', ['rating' => $ratings->get($mixDetail[0]->code)])
              <div class="mix-share" aria-label="{{ $mixIsId ? 'Bagikan paket ini' : 'Share this tour' }}">
                <span>{{ $mixIsId ? 'Bagikan:' : 'Share:' }}</span>
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($mixShareUrl) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $mixIsId ? 'Bagikan ke Facebook' : 'Share on Facebook' }}"><i class="bi bi-facebook" aria-hidden="true"></i> Facebook</a>
                <button type="button" class="mix-share-native" aria-label="{{ $mixIsId ? 'Bagikan ke Instagram melalui perangkat' : 'Share to Instagram using your device' }}"><i class="bi bi-instagram" aria-hidden="true"></i> Instagram</button>
                <button type="button" class="mix-share-native" aria-label="{{ $mixIsId ? 'Bagikan ke TikTok melalui perangkat' : 'Share to TikTok using your device' }}"><i class="bi bi-tiktok" aria-hidden="true"></i> TikTok</button>
                <a href="https://api.whatsapp.com/send?text={{ rawurlencode($mixDetail[0]->product_name.' '.$mixShareUrl) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $mixIsId ? 'Bagikan ke WhatsApp' : 'Share on WhatsApp' }}"><i class="bi bi-whatsapp" aria-hidden="true"></i> WhatsApp</a>
                <a href="https://twitter.com/intent/tweet?url={{ rawurlencode($mixShareUrl) }}&amp;text={{ rawurlencode($mixDetail[0]->product_name) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $mixIsId ? 'Bagikan ke X' : 'Share on X' }}"><i class="bi bi-twitter-x" aria-hidden="true"></i> </a>
                <p class="mix-share-hint">{{ $mixIsId ? 'Untuk Instagram dan TikTok, pilih aplikasinya di menu berbagi jika tersedia. Tampilan tautan bergantung pada aplikasi.' : 'For Instagram and TikTok, choose the app from your device’s share menu if available. Link previews depend on the app.' }}</p>
                <p class="mix-share-status" role="status" hidden><span></span> <a href="{{ $mixShareUrl }}">{{ $mixShareUrl }}</a></p>
              </div>
              {!! mediaContentUrls($mixDetail[0]->product_des) !!}
              <div class="tour-pricing" data-aos="fade-up" data-aos-delay="500">
                  <div class="available-dates">
                    <h3></h3>
                    <div class="tour-benefits-grid">
                      <div class="date-option benefit-low-price">
                        <i class="bi bi-tags-fill" aria-hidden="true"></i>
                        <div class="date">always low price</div>
                        <div class="availability">Best value</div>
                      </div>
                      <div class="date-option benefit-local-guide">
                        <i class="bi bi-person-vcard-fill" aria-hidden="true"></i>
                        <div class="date">local guide</div>
                        <div class="availability">Local expertise</div>
                      </div>
                      <div class="date-option benefit-flexible">
                        <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                        <div class="date">free cancel anytime</div>
                        <div class="availability">Flexible booking</div>
                      </div>
                      <div class="date-option benefit-cancellation">
                        <i class="bi bi-shield-check-fill" aria-hidden="true"></i>
                        <div class="date">full refund</div>
                        <div class="availability">book with confidence</div>
                      </div>
                    </div>
                  </div>
              </div>
            </div>
            <div class="col-lg-4 booking-sidebar">
              <div class="tour-highlights ">
                <div class="booking-widget ">
                  <div class="booking-card-compact">
                    <div class="booking-card-heading">
                      <div>
                        <span class="booking-eyebrow">{{ $mixIsId ? 'Rencanakan perjalanan' : 'Plan your trip' }}</span>
                        <h4>{{ $mixIsId ? 'Pesan Tur' : 'Book your tour' }}</h4>
                        <p class="booking-intro">{{ $mixIsId ? 'Pilih tanggal dan jumlah peserta untuk memulai.' : 'Choose your date and travelers to get started.' }}</p>
                      </div>
                      <i class="bi bi-calendar2-check-fill booking-card-icon" aria-hidden="true"></i>
                    </div>

                    @php
                      $bookingIsId = app()->getLocale() === 'id';
                      $bookingCurrency = session('currency', 'USD');
                      $bookingPrice = \App\Support\ProductPricing::forTravelers($mixDetail[0], 1);
                      $bookingPercent = $bookingPrice['discount'];
                      $bookingOriginalPrice = convertPrice($bookingPrice['base'], $bookingCurrency);
                      $bookingUnitPrice = convertPrice($bookingPrice['unit'], $bookingCurrency);
                      $bookingSegments = array_map(fn ($segment) => [
                        'min' => $segment['min'], 'max' => $segment['max'],
                        'base' => convertPrice($segment['base'], $bookingCurrency),
                        'unit' => convertPrice($segment['unit'], $bookingCurrency),
                        'discount' => $segment['discount'],
                      ], \App\Support\ProductPricing::segments($mixDetail[0]));
                    @endphp
                    <div class="mobile-booking-price">
                      <span>{{ $bookingIsId ? 'Harga per orang' : 'Price per person' }}</span>
                      <strong id="mix-mobile-price">@if ($bookingPercent > 0)<s class="price-old">{{ number_format($bookingOriginalPrice, 0) }}</s> @endif{{ $bookingCurrency }} {{ number_format($bookingUnitPrice, 0) }}</strong>
                    </div>
                    <form class="booking-form-compact" id="mixBookingForm" method="GET" action="{{ route('checkout.show', ['type' => 'product', 'id' => $mixDetail[0]->id]) }}">
                      @if ($errors->any())
                        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                      @endif
                      <div class="form-group mb-3">
                        <label class="form-label small" for="mix-travel-date">{{ $bookingIsId ? 'Tanggal Perjalanan' : 'Travel Date' }}</label>

                        <div class="date-picker-field">
                          <i class="bi bi-calendar-heart-fill date-picker-icon" aria-hidden="true"></i>
                          <input type="text" name="travel_date" id="mix-travel-date" class="form-control form-control-sm" data-datepicker placeholder="{{ $bookingIsId ? 'Pilih tanggal' : 'Choose a date' }}" autocomplete="off" required>
                        </div>
                      </div>
                      <div class="form-group mb-3">
                        <label class="form-label small" for="mix-travelers">{{ $bookingIsId ? 'Jumlah Peserta' : 'Travelers' }}</label>
                        <div class="traveler-stepper">
                          <button type="button" class="traveler-step" data-step="-1" aria-label="{{ $bookingIsId ? 'Kurangi peserta' : 'Decrease travelers' }}">&minus;</button>
                          <input type="number" id="mix-travelers" name="travelers" class="form-control form-control-sm" min="1" max="99999" value="1" inputmode="numeric" required>
                          <button type="button" class="traveler-step" data-step="1" aria-label="{{ $bookingIsId ? 'Tambah peserta' : 'Increase travelers' }}">+</button>
                        </div>
                      </div>
                      <div class="price-display price-breakdown mb-3">
                        <div>
                          <span>{{ $bookingIsId ? 'Harga per orang' : 'Price per person' }}</span>
                          <b id="mix-unit-price">@if ($bookingPercent > 0)<s class="price-old">{{ number_format($bookingOriginalPrice, 0) }}</s> <span class="discount-badge">-{{ $bookingPercent }}%</span> @endif{{ $bookingCurrency }} {{ number_format($bookingUnitPrice, 0) }}</b>
                        </div>
                        <div class="price-total">
                          <span>{{ $bookingIsId ? 'Perkiraan total' : 'Estimated total' }}</span>
                          <strong id="mix-total">{{ $bookingCurrency }} {{ number_format($bookingUnitPrice, 0) }}</strong>
                        </div>
                      </div>
                      <button type="submit" class="btn booking-check-btn btn-sm w-100">
                        <i class="bi bi-search me-1" aria-hidden="true"></i> {{ $bookingIsId ? 'Cek Ketersediaan' : 'Check Availability' }}
                      </button>
                    </form>

                    <button type="button" class="booking-mobile-toggle" id="bookingMobileToggle" aria-controls="mixBookingForm" aria-expanded="false">
                      <i class="bi bi-calendar-check me-2" aria-hidden="true"></i>
                      {{ $bookingIsId ? 'Cek Ketersediaan' : 'Check Availability' }} · <span id="mix-mobile-cta-price">{{ $bookingCurrency }} {{ number_format($bookingUnitPrice, 0) }}</span>
                    </button>

                    <a href="https://api.whatsapp.com/send?phone={{ config('contact.whatsapp') }}&amp;text=Hello%20Bali%20Scenic%20-%20I%20am%20interested%20in%20{{ $mixDetail[0]->product_name }}" class="booking-whatsapp-btn" target="_blank" rel="noopener">
                      <i class="bi bi-whatsapp me-2" aria-hidden="true"></i>
                      {{ $bookingIsId ? 'Tanya via WhatsApp' : 'Chat via WhatsApp' }}
                    </a>
                  </div>
                </div>
                @if (count($availableTags))
                  <div class="tour-category-card">
                    <div class="booking-card-heading">
                      <div>
                        <span class="booking-eyebrow">{{ $mixIsId ? 'Jelajahi' : 'Explore' }}</span>
                        <h4>{{ $mixIsId ? 'Kategori Tur' : 'Tour Categories' }}</h4>
                      </div>
                      <i class="bi bi-compass-fill booking-card-icon" aria-hidden="true"></i>
                    </div>
                    <div class="tour-keyword-tags" aria-label="{{ $mixIsId ? 'Kategori Tur' : 'Tour Categories' }}">
                      @foreach ($availableTags as $tag)
                        <a href="{{ route('tour_packages', ['tag' => $tag]) }}"><i class="bi bi-tag-fill" aria-hidden="true"></i> {{ $tag }}</a>
                      @endforeach
                    </div>
                  </div>
                @endif
              </div>

            </div>

            
            <div class="col-lg-8">
            @if(count($itineraryItems))
              <!-- Itinerary -->
              <div class="tour-itinerary itinerary-section" data-aos="fade-up" data-aos-delay="300">
                <h2>Itinerary</h2>
                <div class="itinerary-timeline">

                @foreach($itineraryItems as $key => $item)
                    <div class="itinerary-item">
                      <div class="day-number">{{ $key + 1 }}</div>
                      <div class="day-content">
                        @if ($item['reference'] !== '')
                          @if ($item['place'] && $item['place']->slug)
                            <h4><a href="{{ route($item['type'] === 'activity' ? 'activities.detail' : 'destinations.detail', $item['place']->slug) }}">{{ $item['place']->name }}</a></h4>
                          @elseif ($item['place'])
                            <h4>{{ $item['place']->name }} (detail unavailable)</h4>
                          @else
                            <h4>{{ ucfirst($item['type']) }} unavailable</h4>
                          @endif
                          @if ($item['photos'])
                            <div class="itinerary-gallery">
                              @foreach ($item['photos'] as $photo)
                                @php $photoUrl = mediaPhotoUrl($item['type'] === 'activity' ? 'activity' : 'destinasi', $photo); @endphp
                                <a href="{{ $photoUrl }}" class="glightbox" data-gallery="itinerary-{{ $key }}" aria-label="View photo {{ $loop->iteration }} of {{ $item['place']->name }}">
                                  <img src="{{ $photoUrl }}" alt="{{ $item['place']->name }}" loading="lazy">
                                </a>
                              @endforeach
                            </div>
                          @endif
                        @endif
                        @if ($item['note'] !== '')
                          @if ($item['legacy_html'])
                            <div>{!! mediaContentUrls($item['note']) !!}</div>
                          @else
                            <p>{!! nl2br(e($item['note'])) !!}</p>
                          @endif
                        @endif
                      </div>
                    </div>
                @endforeach
                  
                </div>
              </div>
            @endif
              <!-- Inclusions -->
              <div class="tour-inclusions" data-aos="fade-up" data-aos-delay="400">
                <div class="row">
                  <div class="col-lg-6">
                    <div class="included-section inclusion-panel">
                      <h3><i class="bi bi-check-circle-fill"></i> What's Included</h3>
                      <div class="inclusion-content">{!! mediaContentUrls($mixDetail[0]->product_included) !!}</div>
                    </div>
                  </div>
                  <div class="col-lg-6">
                    <div class="excluded-section inclusion-panel">
                      <h3><i class="bi bi-x-circle-fill"></i> What's Not Included</h3>
                      <div class="inclusion-content">{!! mediaContentUrls($mixDetail[0]->product_excluded) !!}</div>
                        
                    </div>
                  </div>
                </div>
              </div>

              <!-- Pricing -->
              
              
            </div>
          </div>
        </div>

        <style>
          .mix-share{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:12px 0 20px}
          .mix-share>a,.mix-share>button{display:inline-flex;align-items:center;gap:6px;padding:7px 10px;border:1px solid #e5d9cf;border-radius:8px;background:#fff;color:#444;font:inherit;font-size:14px;text-decoration:none;cursor:pointer}
          .mix-share>a:hover,.mix-share>button:hover{background:#fff3ea;color:#a64812}
          .mix-share-hint,.mix-share-status{flex-basis:100%;margin:0;color:#555;font-size:13px}
        </style>
        <script>
          document.addEventListener('DOMContentLoaded', function () {
            const shareUrl = @json($mixShareUrl);
            const shareTitle = @json($mixDetail[0]->product_name);
            const status = document.querySelector('.mix-share-status');
            const statusText = status.querySelector('span');

            document.querySelectorAll('.mix-share-native').forEach(function (button) {
              button.addEventListener('click', async function () {
                status.hidden = true;
                if (!navigator.share) {
                  statusText.textContent = @json($mixIsId ? 'Menu berbagi tidak tersedia. Salin tautan ini secara manual:' : 'The share menu is unavailable. Copy this link manually:');
                  status.hidden = false;
                  return;
                }
                try {
                  await navigator.share({ title: shareTitle, url: shareUrl });
                } catch (error) {
                  if (error.name !== 'AbortError') {
                    statusText.textContent = @json($mixIsId ? 'Gagal membuka menu berbagi. Salin tautan ini secara manual:' : 'Could not open the share menu. Copy this link manually:');
                    status.hidden = false;
                  }
                }
              });
            });
          });
        </script>
        <script>
          document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('mixBookingForm');
            if (!form) return;
            const input = document.getElementById('mix-travelers');
            const total = document.getElementById('mix-total');
            const unitPrice = document.getElementById('mix-unit-price');
            const mobilePrice = document.getElementById('mix-mobile-price');
            const mobileCtaPrice = document.getElementById('mix-mobile-cta-price');
            const currency = @json($bookingCurrency);
            const prices = @json($bookingSegments);
            const render = () => {
              let n = parseInt(input.value, 10);
              if (isNaN(n) || n < 1) n = 1;
              if (n > 99999) n = 99999;
              const tier = prices.find(segment => n >= segment.min && n <= segment.max);
              const unit = Number(tier.unit);
              const discount = Number(tier.discount);
              const originalPrice = Number(tier.base);
              unitPrice.innerHTML = (discount > 0
                ? '<s class="price-old">' + Math.round(originalPrice).toLocaleString('en-US') + '</s> <span class="discount-badge">-' + discount + '%</span> '
                : '') + currency + ' ' + Math.round(unit).toLocaleString('en-US');
              mobilePrice.innerHTML = (discount > 0
                ? '<s class="price-old">' + Math.round(originalPrice).toLocaleString('en-US') + '</s> '
                : '') + currency + ' ' + Math.round(unit).toLocaleString('en-US');
              mobileCtaPrice.textContent = currency + ' ' + Math.round(unit).toLocaleString('en-US');
              total.textContent = currency + ' ' + Math.round(unit * n).toLocaleString('en-US');
            };
            form.querySelectorAll('.traveler-step').forEach(function (b) {
              b.addEventListener('click', function () {
                const n = Math.min(99999, Math.max(1, (parseInt(input.value, 10) || 1) + parseInt(b.dataset.step, 10)));
                input.value = n;
                render();
              });
            });
            input.addEventListener('input', render);
            input.addEventListener('change', render);
            render();
          });
        </script>

        <script>
          
          document.addEventListener('DOMContentLoaded', function () {
            const bookingToggle = document.getElementById('bookingMobileToggle');
            const bookingForm = document.getElementById('mixBookingForm');
            const bookingCard = bookingToggle ? bookingToggle.closest('.booking-card-compact') : null;

            if (!bookingToggle || !bookingForm || !bookingCard) return;

            function updateMobileBookingButton() {
              if (window.innerWidth >= 992 || !bookingForm.classList.contains('is-visible')) return;

              const formRect = bookingForm.getBoundingClientRect();
              const hasPassedForm = formRect.bottom < 80;
              bookingToggle.classList.toggle('is-hidden', !hasPassedForm);
            }

            bookingToggle.addEventListener('click', function () {
              bookingToggle.setAttribute('aria-expanded', 'true');
              bookingToggle.classList.add('is-hidden');
              bookingCard.classList.add('is-open');
              bookingForm.classList.add('is-visible');

              window.setTimeout(function () {
                const targetTop = bookingCard.getBoundingClientRect().top + window.scrollY - 110;
                window.scrollTo({ top: targetTop, behavior: 'smooth' });
                updateMobileBookingButton();
              }, 50);
            });

            window.addEventListener('scroll', updateMobileBookingButton, { passive: true });
            window.addEventListener('resize', updateMobileBookingButton);
            
          });
        </script>

        

        

        

      </div>

    </section><!-- /Travel Tour Details Section --><!-- Page Title -->
    <script src="{{ asset('assets/js/toc.js') }}?v={{ filemtime(public_path('assets/js/toc.js')) }}"></script>

    @include('includes.service-reviews')

    @if ($recommendedProducts->isNotEmpty())
      <section class="featured-tours section mix-recommendations" aria-labelledby="mix-recommendations-title">
        <div class="container">
          <div class="mix-recommendations-heading">
            <div>
              <span class="mix-recommendations-eyebrow">{{ $mixIsId ? 'Jelajahi lebih banyak' : 'Keep exploring' }}</span>
              <h2 id="mix-recommendations-title">{{ $mixIsId ? 'Tour Lainnya untuk Anda' : 'More Tours for You' }}</h2>
              <p>{{ $mixIsId ? 'Temukan pengalaman Bali berikutnya untuk perjalanan Anda.' : 'Find your next unforgettable Bali experience.' }}</p>
            </div>
            <a class="mix-recommendations-all" href="{{ route('tour_packages') }}">{{ $mixIsId ? 'Lihat semua tour' : 'View all tours' }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
          </div>
          <div class="mix-recommendations-grid" tabindex="0" aria-label="{{ $mixIsId ? 'Rekomendasi tour' : 'Recommended tours' }}">
            @foreach ($recommendedProducts as $prd)
              <article class="tour-card mix-recommendation-card">
                <div class="tour-image">
                  @include('includes.product-photo-slider', ['prd' => $prd, 'isId' => $mixIsId, 'lazy' => true])
                  @include('includes.product-recommendation-badge', ['product' => $prd])
                  @include('includes.product-price', ['prd' => $prd])
                  @include('includes.wishlist-button', [
                    'itemType' => 'product', 'itemCode' => $prd->code,
                    'isSaved' => in_array($prd->code, $wishlistProductCodes, true),
                    'isId' => $mixIsId, 'compact' => true, 'overlay' => true,
                  ])
                </div>
                <div class="tour-content">
                  <h3><a href="{{ route('mix_packages.detail', $prd->slug) }}" class="tour-title-link">{{ $prd->product_name }}</a></h3>
                  @if (!empty($prd->tour_duration))
                    <div class="tour-meta"><span><i class="bi bi-clock" aria-hidden="true"></i> {{ $prd->tour_duration }}</span></div>
                  @endif
                  <div class="tour-action">
                    @include('includes.rating-summary', ['rating' => $ratings->get($prd->code)])
                  </div>
                </div>
              </article>
            @endforeach
          </div>
        </div>
      </section>
    @endif

@stop