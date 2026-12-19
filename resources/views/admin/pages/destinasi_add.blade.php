@extends('layouts.app', ['page' => __('Add Destinations'), 'pageSlug' => 'destinasi_add'])

@include('admin.includes.photo-order-assets')

@section('content')
@php
  $isEditing = isset($destinasiDetail) && ($type ?? '') !== 'copy';
  $isCopying = isset($destinasiDetail) && ($type ?? '') === 'copy';
  $destinationTypes = $destinationTypes ?? \App\Support\DestinationAreas::options();
  $selectedTypes = old('type', \App\Support\DestinationAreas::parse($destinasiDetail->type ?? null));
  $selectedTypes = is_array($selectedTypes) ? $selectedTypes : \App\Support\DestinationAreas::parse($selectedTypes);
  foreach ($selectedTypes as $selectedType) {
    if (!isset($destinationTypes[$selectedType])) {
      $destinationTypes[$selectedType] = $selectedType.' (existing)';
    }
  }
  $storedPhotos = array_values(array_filter(explode(';', $destinasiDetail->foto ?? ''), 'strlen'));
  $photoNames = old('documents_present') ? old('document', []) : $storedPhotos;
  $photoNames = is_array($photoNames) ? array_values(array_filter($photoNames, 'is_string')) : [];
  $storedHomeDisplay = $isEditing
    ? (($destinasiDetail->is_home_featured ?? false) ? 'featured' : (($destinasiDetail->show_on_home ?? false) ? 'additional' : 'none'))
    : 'none';
@endphp
<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header">
        <h4 class="card-title">{{ $isEditing ? 'Edit Destination' : ($isCopying ? 'Copy Destination' : 'Add Destination') }}</h4>
      </div>
      <div class="card-body">
        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
          </div>
        @endif
        <form id="destination-form" action="{{ route('destinasi.store') }}" method="POST">
          @csrf
          <input type="hidden" name="id" value="{{ old('id', $isEditing ? $destinasiDetail->id : '') }}">
          <input type="hidden" name="documents_present" value="1">

          <div class="row">
            <div class="form-group col-lg-6">
              <label for="destination-code">Code</label>
              @if ($isEditing)
                <input type="hidden" name="code" value="{{ $destinasiDetail->code }}">
                <input id="destination-code" class="form-control" value="{{ $destinasiDetail->code }}" readonly>
                <small>Translations of the same destination share this code and photo gallery.</small>
              @else
                <select id="destination-code" name="code" class="form-control" style="background-color: #000; color: #fff;">
                  <option value="">Generate a new code automatically</option>
                  @foreach ($existingDestinations as $code => $destinations)
                    <option value="{{ $code }}" @selected(old('code', $isCopying ? $destinasiDetail->code : '') === (string) $code)>{{ $destinations->first()->name }} — {{ $code }} ({{ $destinations->pluck('lang')->unique()->implode(', ') }})</option>
                  @endforeach
                </select>
                <small>Select an existing destination only when adding its translation.</small>
              @endif
            </div>
            <div class="form-group col-lg-6">
              <label for="destination-name">Name</label>
              <input id="destination-name" type="text" name="name" class="form-control" maxlength="255" value="{{ old('name', $destinasiDetail->name ?? '') }}" required>
            </div>
            <div class="form-group col-lg-6">
              <label for="destination-lang">Language</label>
              <select id="destination-lang" name="lang" class="form-control" style="background-color: #000; color: #fff;" required>
                @if ($isEditing && !in_array($destinasiDetail->lang, ['en', 'id'], true))
                  <option value="{{ $destinasiDetail->lang }}" @selected(old('lang', $destinasiDetail->lang) === $destinasiDetail->lang)>{{ $destinasiDetail->lang }} (existing)</option>
                @endif
                <option value="en" @selected(old('lang', $destinasiDetail->lang ?? 'en') === 'en')>English</option>
                <option value="id" @selected(old('lang', $destinasiDetail->lang ?? 'en') === 'id')>Indonesia</option>
              </select>
            </div>
            <div class="form-group col-lg-6">
              <label for="destination-slug">Slug</label>
              <input id="destination-slug" type="text" name="slug" class="form-control" maxlength="255" value="{{ old('slug', $destinasiDetail->slug ?? '') }}">
            </div>
            <div class="form-group col-lg-6">
              <label for="destination-type">Area</label>
              <select id="destination-type" name="type[]" class="form-control" style="background-color: #000; color: #fff;" multiple size="{{ min(max(count($destinationTypes), 3), 7) }}" required aria-describedby="destination-type-help">
                @foreach ($destinationTypes as $value => $label)
                  <option value="{{ $value }}" @selected(in_array($value, $selectedTypes, true))>{{ $label }}</option>
                @endforeach
              </select>
              <small id="destination-type-help" class="text-muted">Hold Ctrl (Cmd on Mac) to select more than one area.</small>
            </div>
            <div class="form-group col-lg-6">
              <label for="destination-home-display">Home display ({{ strtoupper(old('lang', $destinasiDetail->lang ?? 'en')) }})</label>
              <select id="destination-home-display" name="home_display" class="form-control" style="background-color: #000; color: #fff;">
                <option value="none" @selected(old('home_display', $storedHomeDisplay) === 'none')>Do not display on home</option>
                <option value="additional" @selected(old('home_display', $storedHomeDisplay) === 'additional')>Additional destination</option>
                <option value="featured" @selected(old('home_display', $storedHomeDisplay) === 'featured')>Main / featured destination</option>
              </select>
              <small>Choose one main destination per language. Other selected destinations appear alongside it.</small>
            </div>
          </div>

          <div class="form-group">
            <label for="destination-photos">Photos</label>
            <p class="text-muted">Drag photos to reorder them, or use the arrow buttons. The first photo in the shared gallery is the cover.</p>
            @if ($isCopying)
              <p class="text-muted">Translations share this gallery. Existing photos removed here will be kept; edit a destination to remove them.</p>
            @elseif (!$isEditing)
              <p class="text-muted">When adding a translation, existing photos stay before new uploads. Edit an existing destination to reorder them.</p>
            @endif
            <div class="needsclick dropzone photo-order-dropzone" id="destination-photos"></div>
            <small id="destination-photo-order-status" class="text-muted" role="status" aria-live="polite"></small>
            <small>Upload JPG, PNG, GIF, or WebP images (maximum 10 MB per image).</small>
          </div>

          <div class="form-group">
            <label for="destination-description">Description</label>
            <textarea id="destination-description" class="form-control" name="deskripsi" rows="12">{{ mediaContentUrls(old('deskripsi', $destinasiDetail->deskripsi ?? '')) }}</textarea>
          </div>

          <div class="card">
            <div class="card-header"><h5 class="card-title">SEO settings</h5></div>
            <div class="card-body">
              <div class="form-group">
                <label for="meta-title">SEO title <span id="meta-title-count">0/70</span></label>
                <input id="meta-title" class="form-control" name="meta_title" maxlength="70" value="{{ old('meta_title', $destinasiDetail->meta_title ?? '') }}" placeholder="Leave empty to use the destination name">
              </div>
              <div class="form-group">
                <label for="meta-description">Meta description <span id="meta-description-count">0/160</span></label>
                <textarea id="meta-description" class="form-control" name="meta_description" maxlength="160" rows="3">{{ old('meta_description', $destinasiDetail->meta_description ?? '') }}</textarea>
              </div>
              <div class="form-group">
                <label for="meta-keyword">Meta keywords</label>
                <input id="meta-keyword" class="form-control" name="meta_keyword" maxlength="500" value="{{ old('meta_keyword', $destinasiDetail->meta_keyword ?? '') }}">
              </div>
              <div class="border rounded p-3">
                <small>Search result preview</small>
                <div id="seo-preview-title" class="text-primary mt-1"></div>
                <div id="seo-preview-url" class="text-success small"></div>
                <div id="seo-preview-description" class="small"></div>
              </div>
            </div>
          </div>

          <button type="submit" id="destination-save" class="btn btn-fill btn-primary">Simpan</button>
          <span id="destination-upload-status" role="status" aria-live="polite"></span>
          <a href="{{ route('pages.destinasi') }}" class="btn btn-secondary">Cancel</a>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@push('js')
<script src="//cdn.ckeditor.com/4.6.2/standard/ckeditor.js"></script>
<script>
  (function ($) {
    var nameInput = $('#destination-name');
    var slugInput = $('#destination-slug');
    var slugManuallyEdited = {{ $isEditing ? 'true' : 'false' }};

    function makeSlug(value) {
      return value.toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/[\s_-]+/g, '-').replace(/^-+|-+$/g, '');
    }

    function updateSeoPreview() {
      var destinationName = nameInput.val().trim() || 'Destination name';
      var seoTitle = $('#meta-title').val().trim() || destinationName + ' | Bali Destinations - Bali Scenic';
      var content = $('#destination-description').val() || '';
      if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['destination-description']) {
        content = CKEDITOR.instances['destination-description'].getData();
      }
      var contentPreview = content.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
      if (contentPreview.length > 157) contentPreview = contentPreview.substring(0, 157).trim() + '...';
      var description = $('#meta-description').val().trim() || contentPreview || 'Add a meta description to preview this destination in search results.';

      $('#meta-title-count').text($('#meta-title').val().length + '/70');
      $('#meta-description-count').text($('#meta-description').val().length + '/160');
      $('#seo-preview-title').text(seoTitle);
      $('#seo-preview-url').text(window.location.origin + '/' + $('#destination-lang').val() + '/destinations/' + (slugInput.val() || 'destination-slug'));
      $('#seo-preview-description').text(description);
    }

    nameInput.on('input', function () {
      if (!slugManuallyEdited) slugInput.val(makeSlug(this.value));
      updateSeoPreview();
    });
    slugInput.on('input', function () {
      slugManuallyEdited = this.value !== '';
      updateSeoPreview();
    });
    $('#meta-title, #meta-description, #destination-lang').on('input change', updateSeoPreview);
    updateSeoPreview();

    var editorOptions = {
      filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
      filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token={{ csrf_token() }}',
      filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
      filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token={{ csrf_token() }}'
    };
    var editor = CKEDITOR.replace('destination-description', editorOptions);
    editor.on('change', updateSeoPreview);
    editor.on('instanceReady', updateSeoPreview);

    Dropzone.options.destinationPhotos = {
      url: '{{ route('destinasi.storeMedia') }}',
      maxFilesize: 10,
      acceptedFiles: '.jpg,.jpeg,.png,.gif,.webp',
      addRemoveLinks: true,
      headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
      success: function (file, response) {
        this.photoOrder.acceptUpload(file, response);
      },
      removedfile: function (file) {
        var photoName = file.adminPhotoName;
        if (photoName) {
          if (!file.existingPhoto) {
            $.ajax({
              headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
              type: 'POST',
              url: '{{ route('destinasi.deleteMedia') }}',
              data: { filetodelete: photoName },
              error: function () { alert('Unable to remove the uploaded photo. Please try again.'); }
            });
          }
        }
        if (file.previewElement) file.previewElement.remove();
      },
      init: function () {
        var dropzone = this;
        var photos = @json($photoNames);
        var savedPhotos = @json($storedPhotos);
        var isEditing = @json($isEditing);
        var isCopying = @json($isCopying);
        var copiedCode = @json($destinasiDetail->code ?? null);
        var codeInput = document.getElementById('destination-code');
        this.photoOrder = window.setupAdminPhotoOrder(this, {
          form: document.getElementById('destination-form'),
          saveButton: document.getElementById('destination-save'),
          uploadStatus: document.getElementById('destination-upload-status'),
          orderStatus: document.getElementById('destination-photo-order-status'),
          isCover: function () {
            if (isEditing || !codeInput.value) return true;
            return isCopying && codeInput.value === copiedCode
              && Array.from(dropzone.element.querySelectorAll('input[name="document[]"]')).some(function (input) {
                return savedPhotos.indexOf(input.value) !== -1;
              });
          }
        });
        codeInput.addEventListener('change', function () { dropzone.photoOrder.update(); });
        photos.forEach(function (photoName) {
          var mockFile = {
            name: photoName,
            size: 12345,
            type: 'image/jpeg',
            accepted: true,
            status: Dropzone.SUCCESS,
            adminPhotoName: photoName,
            existingPhoto: savedPhotos.indexOf(photoName) !== -1
          };
          this.emit('addedfile', mockFile);
          this.emit('thumbnail', mockFile, @json(mediaPhotoUrl('destinasi', '')) + encodeURIComponent(photoName));
          this.emit('complete', mockFile);
          this.files.push(mockFile);
          this.photoOrder.setName(mockFile, photoName);
        }, this);
      }
    };
  })(jQuery);
</script>
@endpush
