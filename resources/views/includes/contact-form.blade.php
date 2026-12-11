@php
  $contactModal = $contactModal ?? false;
  $contactErrors = $contactModal ? $errors->contact : $errors;
  $isIndonesian = app()->getLocale() === 'id';
@endphp

@if ($contactModal && session('contact_status'))
  <div class="alert alert-success" role="status">{{ session('contact_status') }}</div>
@elseif (!$contactModal && session()->has('message'))
  <div class="alert alert-success" role="status">{{ session('message') }}</div>
@endif
@if ($contactErrors->any())
  <div class="alert alert-danger" role="alert">
    <ul class="mb-0">
      @foreach ($contactErrors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif

<form action="{{ route('contact_us') }}" method="post" id="contact-form" data-recaptcha-key="{{ config('services.recaptcha.site_key') }}">
  @csrf
  @if ($contactModal)
    <input type="hidden" name="contact_modal" value="1">
  @endif
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label" for="contact-name">{{ $isIndonesian ? 'Nama' : 'Your Name' }}</label>
      <input type="text" name="name" class="form-control" id="contact-name" value="{{ old('name') }}" maxlength="50" required>
    </div>
    <div class="col-md-6">
      <label class="form-label" for="contact-email">{{ $isIndonesian ? 'Email' : 'Your Email' }}</label>
      <input type="email" name="email" class="form-control" id="contact-email" value="{{ old('email') }}" maxlength="255" required>
    </div>
    <div class="col-12">
      <label class="form-label" for="contact-subject">{{ $isIndonesian ? 'Subjek' : 'Subject' }}</label>
      <input type="text" name="subject" class="form-control" id="contact-subject" value="{{ old('subject') }}" maxlength="255" required>
    </div>
    <div class="col-12">
      <label class="form-label" for="contact-message">{{ $isIndonesian ? 'Pesan' : 'Message' }}</label>
      <textarea class="form-control" name="message" id="contact-message" rows="5" maxlength="500" required>{{ old('message') }}</textarea>
    </div>
  </div>
  <input type="hidden" name="g-recaptcha-response">
  <div class="alert alert-danger mt-3" role="alert" hidden></div>
  <button type="submit" class="btn btn-primary mt-3">{{ $isIndonesian ? 'Kirim Pesan' : 'Send Message' }}</button>
</form>
<div id="contact-recaptcha"></div>
<script>
  (function () {
    const form = document.getElementById('contact-form');
    const error = form.querySelector('[role="alert"]');
    const button = form.querySelector('button[type="submit"]');
    const errorMessage = @json($isIndonesian ? 'Verifikasi keamanan gagal. Silakan coba lagi.' : 'Security verification failed. Please try again.');
    let pending = false;
    let widget = null;
    let timeout = null;

    const fail = function () {
      if (!pending) return;
      pending = false;
      clearTimeout(timeout);
      button.disabled = false;
      error.textContent = errorMessage;
      error.hidden = false;
      if (widget !== null) grecaptcha.reset(widget);
    };

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      if (pending) return;
      error.hidden = true;
      if (!window.grecaptcha || typeof grecaptcha.render !== 'function' || !form.dataset.recaptchaKey) {
        error.textContent = errorMessage;
        error.hidden = false;
        return;
      }

      pending = true;
      button.disabled = true;
      try {
        if (widget === null) {
          widget = grecaptcha.render('contact-recaptcha', {
            sitekey: form.dataset.recaptchaKey,
            size: 'invisible',
            callback: function (token) {
              if (!pending) return;
              if (!token) {
                fail();
                return;
              }
              clearTimeout(timeout);
              form.querySelector('[name="g-recaptcha-response"]').value = token;
              form.submit();
            },
            'expired-callback': fail,
            'error-callback': fail
          });
        }
        timeout = setTimeout(fail, 120000);
        grecaptcha.execute(widget);
      } catch (exception) {
        fail();
      }
    });
  })();
</script>
<script src="https://www.google.com/recaptcha/api.js?render=explicit" async defer></script>
