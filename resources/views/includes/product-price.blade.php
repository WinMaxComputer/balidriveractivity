@php
  $priceCurrency = session('currency', 'USD');
  $pricePercent = max(
    0,
    min(100, (int) ($prd->discount_percent ?? 0)),
    min(100, (int) ($prd->discount_percent_2_3 ?? 0)),
    min(100, (int) ($prd->discount_percent_4_plus ?? 0))
  );
  $priceFrom = app()->getLocale() === 'id' ? 'Mulai' : 'From';
@endphp
<div class="tour-price {{ $pricePercent > 0 ? 'has-discount' : '' }}">
  @if ($pricePercent > 0)
    <span class="discount-badge">-{{ $pricePercent }}%</span>
    <span class="price-old">{{ $priceCurrency }} {{ number_format(convertPrice($prd->price, $priceCurrency), 0) }}</span>
    <span class="price-line"><small class="price-from">{{ $priceFrom }}</small> <span class="price-new">{{ $priceCurrency }} {{ number_format(convertPrice(discountedPrice($prd->price, $pricePercent), $priceCurrency), 0) }}</span></span>
  @else
    <small class="price-from">{{ $priceFrom }}</small> {{ $priceCurrency }} {{ number_format(convertPrice($prd->price, $priceCurrency), 0) }}
  @endif
  / Pax
</div>
