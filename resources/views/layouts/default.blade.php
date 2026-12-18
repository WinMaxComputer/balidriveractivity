<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
@include('includes.head')
@php $metaHtml = $__env->yieldContent('meta'); @endphp
{!! $metaHtml !!}
@include('includes.seo-fallback', ['metaHtml' => $metaHtml])
@yield('media')
</head>

@unless (Route::is('tour_reviews.form') || Route::is('product_reviews.form') || Route::is('customer.*') || Route::is('tracking.*') || Route::is('transfer.confirmation'))
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-YGQ91MNY00"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-YGQ91MNY00');
</script>
@endunless
<body>

  <!-- ======= Header ======= -->
  @if (Route::is('home'))
    @include('includes.headmenu')
  @elseif (Route::is('blog', 'blog.detail', 'products', 'product.detail', 'about-us', 'service', 'destinations', 'destinations.detail', 'activities', 'activities.detail', 'travel_guides', 'travel_guides.detail', 'sitemap.page', 'tour_packages', 'tour_packages.detail', 'tour_reviews.form', 'mix_packages', 'mix_packages.detail', 'product_reviews.form', 'events', 'transport', 'transfer', 'transfer.*', 'checkout.*', 'customer.*', 'tracking.*'))
    @include('includes.headmenudetail')
  @endif 


  <main id="main">
    @include('pages.notification')
    @if (session('locale_message'))
      <div class="container"><div class="alert alert-info" role="status">{{ session('locale_message') }}</div></div>
    @endif
    <!-- ======= About Section ======= -->
    @yield('content')
    @yield('scripts')
    <!-- End About Section -->
      <div class="popup-container" id="popupContainer">
          <a href="https://api.whatsapp.com/send?phone={{ config('contact.whatsapp') }}&amp;text=Hello&amp;source=&amp;data=" class="whatsApp" target="_blank">
          <img src="{{asset('assets/img/whatsapp.png')}}" alt="WhatsApp" />
          </a>
          <div class="popup-content" id="popupContent">
              <img src="{{ asset('assets/img/wa.png') }}?v={{ filemtime(public_path('assets/img/wa.png')) }}" alt="Scan Me" /><br />
              Scan Me
          </div>
      </div>
  </main><!-- End #main -->

  <!-- ======= Footer ======= -->
  <footer id="footer" class="footer position-relative dark-background">
  @include('includes.footer')

  </footer><!-- End Footer -->
  <!-- End Footer -->

  @include('includes.footerjs')

</body>

</html>