@php
  $routeName = Route::currentRouteName();
  $isPrivate = Route::is('customer.*', 'tracking.*', 'checkout.*', 'transfer.confirmation', 'tour_reviews.form', 'product_reviews.form');
  $has = fn (string $needle) => str_contains($metaHtml, $needle);
  $isPublicPage = in_array($routeName, \App\Support\LocalizedRoutes::PUBLIC_ROUTES, true);
  $isDetailPage = isset(\App\Support\LocalizedRoutes::DETAILS[$routeName]);
  preg_match('/<title>(.*?)<\/title>/s', $metaHtml, $titleMatch);
  preg_match('/<meta[^>]*name="description"[^>]*content="([^"]*)"|<meta[^>]*content="([^"]*)"[^>]*name="description"/s', $metaHtml, $descMatch);
  $fallbackTitle = trim($titleMatch[1] ?? config('app.name'));
  $fallbackDescription = trim(($descMatch[1] ?? '') ?: ($descMatch[2] ?? ''));
@endphp
@if ($isPrivate)
  <meta name="robots" content="noindex, nofollow">
@elseif ($isPublicPage)
  @unless ($has('rel="canonical"'))
    <link rel="canonical" href="{{ url()->current() }}">
  @endunless
  @if (!$isDetailPage && !$has('hreflang'))
    @foreach (\App\Support\LocalizedRoutes::LOCALES as $language)
      <link rel="alternate" hreflang="{{ $language }}" href="{{ route($routeName, ['locale' => $language]) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ route($routeName, ['locale' => 'en']) }}">
  @endif
  @unless ($has('og:title'))
    <meta property="og:title" content="{{ html_entity_decode($fallbackTitle) }}">
  @endunless
  @if ($fallbackDescription !== '' && !$has('og:description'))
    <meta property="og:description" content="{{ html_entity_decode($fallbackDescription) }}">
  @endif
  @unless ($has('og:type'))
    <meta property="og:type" content="website">
  @endunless
  @unless ($has('og:url'))
    <meta property="og:url" content="{{ url()->current() }}">
  @endunless
@endif
@unless ($isPrivate)
  <meta property="og:site_name" content="Bali Scenic">
  <meta property="og:locale" content="{{ app()->getLocale() === 'id' ? 'id_ID' : 'en_US' }}">
  @unless ($has('og:image'))
    <meta property="og:image" content="{{ asset('assets/img/travel/showcase-8.webp') }}">
  @endunless
  <meta name="twitter:card" content="summary_large_image">
@endunless
