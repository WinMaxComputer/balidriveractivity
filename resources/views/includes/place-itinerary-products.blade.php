@if ($products->isNotEmpty())
<div class="place-itinerary-products">
  <span class="place-itinerary-label">{{ $isId ? 'Ada di itinerary tur ini' : 'Featured in these tours' }}</span>
  <ul>
    @foreach ($products as $prd)
      <li>
        <div class="place-itinerary-card">
          @include('includes.product-photo-slider', ['prd' => $prd, 'isId' => $isId, 'lazy' => true])
          @include('includes.wishlist-button', [
            'itemType' => 'product',
            'itemCode' => $prd->code,
            'isSaved' => in_array($prd->code, $wishlistProductCodes ?? [], true),
            'isId' => $isId,
            'compact' => true,
            'overlay' => true,
          ])
          <a href="{{ route('mix_packages.detail', $prd->slug) }}" class="place-itinerary-info">
            <strong>{{ $prd->product_name }}</strong>
            @if (!empty($prd->tour_duration))
              <small><i class="bi bi-clock" aria-hidden="true"></i> {{ $prd->tour_duration }}</small>
            @endif
          </a>
        </div>
      </li>
    @endforeach
  </ul>
</div>
@endif
