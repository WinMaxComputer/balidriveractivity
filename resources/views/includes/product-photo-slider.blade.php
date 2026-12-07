@php
  $photoNames = array_values(array_filter(array_map('trim', explode(';', $prd->product_foto ?? '')), 'strlen'));
  $tourUrl = route('mix_packages.detail', $prd->slug);
@endphp
@if ($photoNames)
<div class="product-photo-slider" data-photo-slider>
  <div class="product-photo-track">
    @foreach ($photoNames as $photoName)
      <a href="{{ $tourUrl }}" class="tour-image-link product-photo-slide" @if ($loop->first) aria-label="{{ $prd->product_name }}" @else tabindex="-1" aria-hidden="true" @endif>
        <img src="{{ mediaPhotoUrl('products', $photoName) }}" alt="{{ $loop->first ? $prd->product_name : '' }}" @if (!$loop->first || !empty($lazy)) loading="lazy" @endif decoding="async" draggable="false">
      </a>
    @endforeach
  </div>
  @if (count($photoNames) > 1)
    <button type="button" class="product-photo-nav product-photo-prev" data-dir="-1" aria-label="{{ $isId ? 'Foto sebelumnya' : 'Previous photo' }}"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
    <button type="button" class="product-photo-nav product-photo-next" data-dir="1" aria-label="{{ $isId ? 'Foto berikutnya' : 'Next photo' }}"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
    <span class="product-photo-count" aria-hidden="true">1 / {{ count($photoNames) }}</span>
  @endif
</div>
@endif
@once
<script>
  (function () {
    function slider(el) { return el.closest('[data-photo-slider]'); }
    function sync(root) {
      var track = root.querySelector('.product-photo-track');
      var total = track.children.length;
      var index = Math.round(track.scrollLeft / track.clientWidth);
      var count = root.querySelector('.product-photo-count');
      if (count) count.textContent = (Math.min(index, total - 1) + 1) + ' / ' + total;
    }
    document.addEventListener('click', function (event) {
      var button = event.target.closest('.product-photo-nav');
      if (!button) return;
      event.preventDefault();
      var track = slider(button).querySelector('.product-photo-track');
      var total = track.children.length;
      var index = Math.round(track.scrollLeft / track.clientWidth) + Number(button.dataset.dir);
      index = (index + total) % total;
      track.scrollTo({ left: index * track.clientWidth, behavior: 'smooth' });
    });
    document.addEventListener('scroll', function (event) {
      if (event.target.classList && event.target.classList.contains('product-photo-track')) sync(slider(event.target));
    }, true);
  })();
</script>
@endonce
