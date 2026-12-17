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
  <!-- Travel Hero Section -->
  <section id="travel-hero" class="travel-hero section dark-background">

    <div class="hero-background">
      <img src="{{ asset('assets/img/banner/home.webp') }}" alt="">
      <div class="hero-overlay"></div>
    </div>

    <div class="container position-relative">
      <div class="row align-items-center">
        <div class="col-lg-6">
          <div class="hero-text" data-aos="fade-up" data-aos-delay="100">
            <h1 class="hero-title">{{ __('headmenu.welcome_title') }}</h1>
            <p class="hero-subtitle">{{ __('headmenu.welcome_desc') }}</p>
            <div class="hero-buttons">
              <a href="{{ route('tour_packages') }}" class="btn btn-outline">Browse Tours</a>
              <button type="button" class="btn btn-outline hero-icon-button" data-bs-toggle="modal" data-bs-target="#contactModal" aria-label="{{ __('headmenu.contact') }}" title="{{ __('headmenu.contact') }}"><i class="bi bi-envelope" aria-hidden="true"></i></button>
              <button type="button" class="btn btn-outline hero-icon-button" data-bs-toggle="modal" data-bs-target="#aboutModal" aria-label="{{ __('headmenu.about_us') }}" title="{{ __('headmenu.about_us') }}"><i class="bi bi-info-circle" aria-hidden="true"></i></button>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="booking-form-wrapper is-inline" data-aos="fade-left" data-aos-delay="200">
            <div class="booking-form">
              <h3 class="form-title visually-hidden">{{ __('booking.title_planing') }}</h3>
              <form action="{{ route('tour_packages') }}" method="GET" class="hero-search-row">
                <div class="destination-search hero-search-main">
                  <label for="destination" class="visually-hidden">Search</label>
                  <input type="text" name="destination" id="destination" class="form-control" placeholder="Search destinations, activities, mixes or products" autocomplete="off" aria-controls="popular-destinations" aria-expanded="false" required>
                  <div class="destination-suggestions" id="popular-destinations" hidden>
                    <p class="destination-suggestions-title">Popular searches</p>
                    <div class="destination-suggestion-groups">
                      <div class="destination-suggestion-group" data-suggestion-group>
                        <p class="destination-suggestion-category">Destinations</p>
                        <div class="destination-suggestions-list" role="listbox" aria-label="Popular destinations">
                          @foreach (($destination ?? collect())->take(5) as $item)
                            <button type="button" role="option">{{ $item->name }}</button>
                          @endforeach
                        </div>
                      </div>
                      <div class="destination-suggestion-group" data-suggestion-group>
                        <p class="destination-suggestion-category">Activities</p>
                        <div class="destination-suggestions-list" role="listbox" aria-label="Popular activities">
                          @foreach (($activities ?? collect())->take(5) as $item)
                            <button type="button" role="option">{{ $item->name }}</button>
                          @endforeach
                        </div>
                      </div>
                      <div class="destination-suggestion-group" data-suggestion-group>
                        <p class="destination-suggestion-category">Mix</p>
                        <div class="destination-suggestions-list" role="listbox" aria-label="Popular mix packages">
                          @foreach (($product ?? collect())->take(5) as $item)
                            <button type="button" role="option">{{ $item->product_name }}</button>
                          @endforeach
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="hero-search-date">
                  <label for="checkin" class="visually-hidden">Date</label>
                  <div class="date-picker-field">
                    <i class="bi bi-calendar-heart-fill date-picker-icon" aria-hidden="true"></i>
                    <input type="text" name="checkin" id="checkin" class="form-control" data-datepicker placeholder="Choose a date" autocomplete="off" required>
                  </div>
                </div>

                <button type="submit" class="btn btn-primary hero-search-submit" aria-label="{{ __('booking.submit') }}"><i class="bi bi-search" aria-hidden="true"></i><span class="hero-search-label">{{ __('booking.submit') }}</span></button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>

  </section><!-- /Travel Hero Section -->

  <div class="modal fade info-modal" id="aboutModal" tabindex="-1" aria-labelledby="aboutModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title fs-4" id="aboutModalTitle">{{ __('headmenu.about_us') }}</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ app()->getLocale() === 'id' ? 'Tutup' : 'Close' }}"></button>
        </div>
        <div class="modal-body">
          @include('includes.about-content')
          <a class="btn btn-primary" href="https://api.whatsapp.com/send?phone={{ config('contact.whatsapp') }}&amp;text=Halo" target="_blank" rel="noopener noreferrer"><i class="bi bi-whatsapp me-2" aria-hidden="true"></i>{{ config('contact.phone') }}</a>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade info-modal" id="contactModal" tabindex="-1" aria-labelledby="contactModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title fs-4" id="contactModalTitle">{{ __('headmenu.contact') }}</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ app()->getLocale() === 'id' ? 'Tutup' : 'Close' }}"></button>
        </div>
        <div class="modal-body">
          <p>{{ __('headmenu.contact_title') }}</p>
          <p><i class="bi bi-telephone me-2" aria-hidden="true"></i>{{ config('contact.phone') }}</p>
          <div class="mb-4">@include('includes.contact-map', ['mapHeight' => 220])</div>
          @include('includes.contact-form', ['contactModal' => true])
        </div>
      </div>
    </div>
  </div>

  @if ($errors->contact->any() || session('contact_status'))
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('contactModal')).show();
      });
    </script>
  @endif