@if ($products->isNotEmpty())
<section id="related-products" class="featured-tours section">
  <div class="container section-title" data-aos="fade-up">
    <h2>{{ $isId ? 'Mix Tur' : 'Mix Tours' }}</h2>
    <div><span>{{ $isId ? 'Tur Lain di' : 'More Tours in' }}</span> <span class="description-title">{{ $isId ? 'Area Ini' : 'This Area' }}</span></div>
  </div>
  <div class="container" data-aos="fade-up" data-aos-delay="100">
    <div class="place-area-slider" id="placeAreaSlider">
      <button type="button" class="place-area-nav place-area-prev" aria-label="{{ $isId ? 'Sebelumnya' : 'Previous' }}"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
      <div class="place-area-track" tabindex="0">
      @foreach ($products as $prd)
        <div class="place-area-item">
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
                @foreach ($prd->highlights as $highlight)
                  <a href="{{ route('mix_packages.detail', $prd->slug) }}"><span>{{ $highlight }}</span></a>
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
      <button type="button" class="place-area-nav place-area-next" aria-label="{{ $isId ? 'Berikutnya' : 'Next' }}"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
    </div>
  </div>
</section><!-- End Area Products -->
<script>
  (function () {
    var slider = document.getElementById('placeAreaSlider');
    if (!slider) return;
    var track = slider.querySelector('.place-area-track');
    var prev = slider.querySelector('.place-area-prev');
    var next = slider.querySelector('.place-area-next');
    function update() {
      var max = track.scrollWidth - track.clientWidth - 2;
      prev.disabled = track.scrollLeft <= 2;
      next.disabled = track.scrollLeft >= max;
      slider.classList.toggle('is-static', max <= 0);
    }
    function move(direction) {
      track.scrollBy({ left: direction * track.clientWidth * 0.9, behavior: 'smooth' });
    }
    prev.addEventListener('click', function () { move(-1); });
    next.addEventListener('click', function () { move(1); });
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
  })();
</script>
@endif
