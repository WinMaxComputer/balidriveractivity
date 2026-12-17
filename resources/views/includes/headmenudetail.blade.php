<header id="header" class="header d-flex align-items-center fixed-top">
    <div class="header-container container-fluid container-xl position-relative d-flex align-items-center justify-content-between">

      <a href="{{ route('home') }}" class="logo d-flex align-items-center me-auto me-xl-0">
        <!-- Uncomment the line below if you also wish to use an image logo -->
        <img src="{{ asset('assets/img/logo.webp') }}" alt="Bali Scenic" width="61" height="52" fetchpriority="high">
        <span class="sitename">BALI SCENIC</span>
      </a>

      <a href="{{ route('transfer') }}" class="header-transfer-btn d-xl-none"><i class="bi bi-airplane-fill" aria-hidden="true"></i> Transfer</a>

      <div class="header-quick d-xl-none">
        <a href="{!! route('currency', ['currency' => session('currency', 'USD') === 'IDR' ? 'USD' : 'IDR']) !!}" class="header-quick-btn" aria-label="Change currency"><i class="bi bi-currency-exchange" aria-hidden="true"></i> {{ session('currency', 'USD') }}</a>
        <a href="{{ \App\Support\LocalizedRoutes::languageUrl(request(), app()->getLocale() === 'id' ? 'en' : 'id') }}" class="header-quick-btn" aria-label="Change language"><i class="bi bi-translate" aria-hidden="true"></i> {{ strtoupper(Lang::locale()) }}</a>
      </div>

      <nav id="navmenu" class="navmenu">
        <ul>
          <li><a href="{{ route('home') }}" class="active">Home</a></li>
          <li><a href="{{ route('travel_guides') }}">{{ __('Travel Guide & Tips') }}</a></li>
          <!-- <li><a href="/activities">{{ __('headmenu.tour_activity') }}</a></li>
          <li><a href="/destinations">{{ __('headmenu.destinations') }}</a></li> -->
          
          <li class="d-none d-xl-block"><a href="{{ route('transfer') }}" class="nav-transfer-cta">Transfer</a></li>
          @auth
            <li><a href="{{ route('customer.dashboard') }}">My Account</a></li>
          @else
            <li><a href="{{ route('tracking.form') }}">Track Booking</a></li>
          @endauth
          <li class="dropdown d-none d-xl-block">
            <a href="#"><span>{{ session('currency', 'USD') }}</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="{!! route('currency', ['currency'=>'USD']) !!}">USD</a></li>
              <li><a href="{!! route('currency', ['currency'=>'IDR']) !!}">IDR</a></li>
            </ul>
          </li>
          <li class="dropdown d-none d-xl-block">
            <a href="#"><span>{{ strtoupper(Lang::locale()) }}</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
            <ul>
              <li><a href="{{ \App\Support\LocalizedRoutes::languageUrl(request(), 'en') }}">English</a></li>
              <li><a href="{{ \App\Support\LocalizedRoutes::languageUrl(request(), 'id') }}">Indonesian</a></li>
            </ul>
          </li>
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>


    </div>
  </header>