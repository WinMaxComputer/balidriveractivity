
    <div class="container footer-top">
      <div class="row gy-4">
        <div class="col-lg-4 col-md-6 footer-about">
          <a href="index.html" class="d-flex align-items-center">
            <span class="sitename">Tour</span>
          </a>
          <div class="footer-contact pt-3">
            <p>Jl. Raya Sangeh, Sangeh, Kec. Abiansemal, Badung, Bali</p>
            <p>Indonesia 80552</p>
            <p class="mt-3"><strong>Phone:</strong> <span>{{ config('contact.phone') }}</span></p>
            <p><strong>Email:</strong> <span>info@baliscenic.com</span></p>
          </div>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4>Useful Links</h4>
          <ul>
            <li><i class="bi bi-chevron-right"></i> <a href="/">Home</a></li>
            <li><i class="bi bi-chevron-right"></i> <a data-bs-toggle="modal" data-bs-target="#aboutModal" aria-label="{{ __('headmenu.about') }}" href="#">About us</a></li>
            <li><i class="bi bi-chevron-right"></i> <a data-bs-toggle="modal" data-bs-target="#contactModal" aria-label="{{ __('headmenu.contact') }}" href="#">Contact</a></li>
            <li><i class="bi bi-chevron-right"></i> <a href="{{ route('sitemap.page') }}">Sitemap</a></li>
          </ul>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4>Our Services</h4>
          <ul>
            <li><i class="bi bi-chevron-right"></i> <a href="{{ route('transfer') }}">Airport Transfer</a></li>
            <li><i class="bi bi-chevron-right"></i> <a href="{{ route('tour_packages') }}">Tour Packages</a></li>
          </ul>
        </div>

        <div class="col-lg-4 col-md-12">
          <h4>Follow Us</h4>
          <p>{{ app()->getLocale() === 'id' ? 'Ikuti kami di media sosial' : 'Follow us on social media' }}</p>
          <div class="social-links d-flex">
            <a href="https://www.facebook.com/profile.php?id=61597695292257"><i class="bi bi-facebook"></i></a>
            <a href="https://www.instagram.com/tour.baliscenic/"><i class="bi bi-instagram"></i></a>
            <a href=""><i class="bi bi-tiktok"></i></a>
          </div>
        </div>

      </div>
    </div>

    <div class="container copyright text-center mt-4">
      <p>© <span>Copyright</span> <strong class="px-1 sitename">Bali Scenic</strong> <span>All Rights Reserved</span></p>
      <div class="credits">
        <!-- All the links in the footer should remain intact. -->
        <!-- You can delete the links only if you've purchased the pro version. -->
        <!-- Licensing information: https://bootstrapmade.com/license/ -->
        <!-- Purchase the pro version with working PHP/AJAX contact form: [buy-url] -->
        <!-- Designed by <a href="https://bootstrapmade.com/">BootstrapMade</a> -->
      </div>
    </div>