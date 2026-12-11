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

<form action="{{ route('contact_us') }}" method="post" id="contact-form" data-recaptcha-key="{{ RecaptchaV3::sitekey() }}">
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
      <input type="email" name="email" class="form-control" id="contact-email" value="{{ old('email') }}" required>
    </div>
    <div class="col-12">
      <label class="form-label" for="contact-subject">{{ $isIndonesian ? 'Subjek' : 'Subject' }}</label>
      <input type="text" name="subject" class="form-control" id="contact-subject" value="{{ old('subject') }}" required>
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
<script>
  (function () {
    const form = document.getElementById('contact-form');
    const error = form.querySelector('[role="alert"]');
    const button = form.querySelector('button[type="submit"]');
    const errorMessage = @json($isIndonesian ? 'Verifikasi keamanan gagal. Silakan coba lagi.' : 'Security verification failed. Please try again.');
    let pending = false;

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      if (pending) return;
      error.hidden = true;
      if (!window.grecaptcha || !form.dataset.recaptchaKey) {
        error.textContent = errorMessage;
        error.hidden = false;
        return;
      }

      pending = true;
      button.disabled = true;
      const fail = function () {
        if (!pending) return;
        pending = false;
        button.disabled = false;
        error.textContent = errorMessage;
        error.hidden = false;
      };
      const timeout = setTimeout(fail, 12000);
      try {
        grecaptcha.ready(function () {
          Promise.resolve().then(function () {
            return grecaptcha.execute(form.dataset.recaptchaKey, {action: 'contact'});
          }).then(function (token) {
            if (!pending) return;
            if (!token) throw new Error('Empty reCAPTCHA token');
            clearTimeout(timeout);
            form.querySelector('[name="g-recaptcha-response"]').value = token;
            form.submit();
          }).catch(function () {
            clearTimeout(timeout);
            fail();
          });
        });
      } catch (exception) {
        clearTimeout(timeout);
        fail();
      }
    });
  })();
</script>
