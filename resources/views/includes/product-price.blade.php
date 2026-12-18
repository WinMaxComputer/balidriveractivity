@php
  $priceCurrency = session('currency', 'USD');
  $lowestPrice = \App\Support\ProductPricing::lowest($prd);
  $pricePercent = $lowestPrice['discount'];
  $priceFrom = app()->getLocale() === 'id' ? 'Mulai' : 'From';
@endphp
<div class="tour-price {{ $pricePercent > 0 ? 'has-discount' : '' }}">
  @if ($pricePercent > 0)
    <span class="discount-badge">-{{ $pricePercent }}%</span>
    <span class="price-old">{{ $priceCurrency }} {{ number_format(convertPrice($lowestPrice['base'], $priceCurrency), 0) }}</span>
    <span class="price-line"><small class="price-from">{{ $priceFrom }}</small> <span class="price-new">{{ $priceCurrency }} {{ number_format(convertPrice($lowestPrice['unit'], $priceCurrency), 0) }}</span></span>
  @else
    <small class="price-from">{{ $priceFrom }}</small> {{ $priceCurrency }} {{ number_format(convertPrice($lowestPrice['unit'], $priceCurrency), 0) }}
  @endif
  / Pax
</div>
