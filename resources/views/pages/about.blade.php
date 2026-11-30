@extends('layouts.default')
@section('meta')
    <title>About Us - Bali Scenic | Private Driver & Tours in Bali</title>
    <meta content="Bali Scenic offers private drivers, airport transfers and tailor-made tours across Bali with local, friendly and reliable service." name="description">
    <meta content="bali private driver, bali tour, airport transfer bali, about bali scenic" name="keywords">
@endsection
@section('content')

    <!-- ======= Breadcrumbs ======= -->
    <div class="breadcrumbs">
      <div class="container">

        <div class="d-flex justify-content-between align-items-center">
          <!-- <h2>Hotel Detail</h2> -->
          <!-- <ol> -->
            <!-- <li><a href="index.html">Home</a></li>
            <li>Sample Inner Page</li> -->
          <!-- </ol> -->
        </div>

      </div>
    </div><!-- End Breadcrumbs -->

    <!-- ======= About Section ======= -->
    <section id="about" class="about">
        <div class="container" data-aos="fade-up">

          <div class="section-header">
            <h2>{{ __('headmenu.about_us') }}</h2>
            <p>{{ __('headmenu.about_des') }} <span></span></p>
          </div>

          <div class="row gy-4">
            <div class="col-lg-7 position-relative about-img" style="background-image: url(/assets/img/about.jpg) ;" data-aos="fade-up" data-aos-delay="150">
              <div class="call-us position-absolute">
                <h4>{{ __('headmenu.about_book') }}</h4>
                
                <a href="https://api.whatsapp.com/send?phone=+6282340064488&text=Halo" target="_blank" class="btn-book-a-table">
                    <img src="/assets/img/wa.png" class="img-fluid" alt="WhatsApp" loading="lazy" decoding="async">+62 8234 006 4488
                  </a>
                
              </div>
            </div>
            <div class="col-lg-5 d-flex align-items-end" data-aos="fade-up" data-aos-delay="300">
              <div class="content ps-0 ps-lg-5">
                <p class="fst-italic">
                  Bali Scenic offers private drivers, airport transfers and tailor-made tours across Bali with local, friendly and reliable service. 
                </p>
                <ul>
                  <li><i class="bi bi-check2-all"></i> As traveller : we are your friend, family and guide as you need.</li>
                  <li><i class="bi bi-check2-all"></i> As Traveller : we make your holly day to be awesome and memoriable,.</li>
                  <li><i class="bi bi-check2-all"></i> As Traveller : rooms, transport, private tour as you wish or our idea.</li>
                </ul>
                <p>dont be hastitate to contact us on mobile or whatsapp number 24H/27.</p>
                <p>Or you have property still confuse to manage, don't worry sit back, take a braath and relax let our team do the best.</p>
                <ul>
                  <li><i class="bi bi-check2-all"></i> As Property Owner : Increase booking from OTA.</li>
                  <li><i class="bi bi-check2-all"></i> As Property Owner : Increase Revenue, neat report, </li>
                  <li><i class="bi bi-check2-all"></i> As Property Owner : and also taking care all about the property.</li>
                </ul>
                <!-- <div class="position-relative mt-4">
                  <img src="/assets/img/about-2.jpg" class="img-fluid" alt="" loading="lazy" decoding="async">
                  <a href="https://www.youtube.com/watch?v=LXb3EKWsInQ" class="glightbox play-btn"></a>
                </div> -->
              </div>
            </div>
          </div>

        </div>
      </section><!-- End About Section -->


@stop