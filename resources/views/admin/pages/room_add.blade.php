@extends('layouts.app', ['page' => __('Add Room'), 'pageSlug' => 'room_add'])

@include('admin.includes.photo-order-assets')

@section('content')
@php
  $storedPhotos = array_values(array_filter(explode(';', $roomDetail->foto ?? ''), 'strlen'));
  $photoNames = old('documents_present') ? old('document', []) : $storedPhotos;
  $photoNames = is_array($photoNames) ? array_values(array_filter($photoNames, 'is_string')) : [];
@endphp
<div class="row">
  <div class="col-md-12">
    <div class="card ">
      <div class="card-header">
        <h4 class="card-title"> Hotels Room</h4>
        
      </div>
      <div class="card-body">

      <form id="room-form" action="{{ route('room.store') }}" method="POST" enctype="multipart/form-data">
      @csrf
        <input type="hidden" name="documents_present" value="1">
        <div class="row">
            <div class="form-group col-lg-6">
              <label>Code</label>
              <input type="text" name="id" class="form-control" placeholder="code" value="{{ $roomDetail->id ?? '' }}" >
              <input type="text" name="code" class="form-control" placeholder="code" value="{{ $roomDetail->code ?? '' }}" >
            </div>
            <div class="form-group col-lg-6">
                <label>Name</label>
                <input type="text" name="title" class="form-control" placeholder="Title" value="{{ $roomDetail->title ?? '' }}">
            </div>
        </div>
        <div class="row">
          <div class="form-group col-lg-12">
              <label>Real Name</label>
              <input type="text" name="real_name" class="form-control" placeholder="Real Name" value="{{ $roomDetail->real_name ?? '' }}">
          </div>
        </div>
        <div class="form-group col-lg-12">
              <label>Real Address</label>
              <textarea name="real_address" class="form-control" placeholder="Real Address">{{ $roomDetail->real_address ?? '' }}</textarea>
        </div>
        <div class="row">
          <div class="form-group col-lg-6">
              <label>slug</label>
              <input type="text" name="slug" class="form-control" placeholder="slug" value="{{ $roomDetail->slug ?? '' }}">
          </div>
          <div class="form-group col-lg-6">
              <label>Price</label>
              <input type="number" name="price" class="form-control" placeholder="Price" value="{{ $roomDetail->price ?? '' }}">
          </div>
        </div>
        <div class="form-group">
            <label>Facility</label>
              <label class="checkbox-inline">
                @if(isset($roomDetail))
                  @php $fasi = explode(";",$roomDetail->facility) ; @endphp
                  @foreach($fasilitas as $fas)
                    @if(in_array($fas->id, $fasi))
                      <input type="checkbox" id="fas_id" name="facility[]" value="{{ $fas->id }}" checked />{{$fas->fas_name}}
                    @else
                      <input type="checkbox" id="fas_id" name="facility[]" value="{{ $fas->id }}" />{{$fas->fas_name}}
                    @endif

                  @endforeach
                @else
                  @foreach($fasilitas as $fas)
                      <input type="checkbox" id="fas_id" name="facility[]" value="{{ $fas->id }}" />{{$fas->fas_name}}
                  @endforeach
                @endif
              </label>
        </div>
        <div class="row">
          <div class="form-group col-lg-6">
            <label>Lang</label>
            <input type="text" name="lang" class="form-control" placeholder="Lang" value="{{ $roomDetail->lang ?? '' }}">
          </div>
          <div class="form-group col-lg-6">
              <label>alotment</label>
              <input type="number" name="allotment" class="form-control" placeholder="alotment" value="{{ $roomDetail->alotment ?? '' }}">
          </div>
        </div>
        <div class="form-group">
            <label>Desc</label>
            <textarea class="form-control" id="desc" name="desc" >{{ $roomDetail->desc ?? '' }}</textarea>
        </div>
        <div class="form-group">
            <p class="text-muted">Drag photos to reorder them, or use the arrow buttons. The first photo is the cover.</p>
            <div class="needsclick dropzone photo-order-dropzone" id="document-dropzone"></div>
            <small id="room-photo-order-status" class="text-muted" role="status" aria-live="polite"></small>
        </div>
        <button type="submit" id="room-save" class="btn btn-fill btn-primary">Simpan</button>
        <span id="room-upload-status" role="status" aria-live="polite"></span>
      </form>

      </div>
    </div>
  </div>
  
</div>
          <!-- <textarea class="my-edit form-control" id="my-edit" name="wysiwyg-editor"></textarea> -->
          
  @push('js')
  <script src="//cdn.ckeditor.com/4.6.2/standard/ckeditor.js"></script>
  <script>
    var options = {
      filebrowserImageBrowseUrl: '/laravel-filemanager?type=Images',
      filebrowserImageUploadUrl: '/laravel-filemanager/upload?type=Images&_token=',
      filebrowserBrowseUrl: '/laravel-filemanager?type=Files',
      filebrowserUploadUrl: '/laravel-filemanager/upload?type=Files&_token='
    };
    CKEDITOR.replace('desc', options);


    Dropzone.options.documentDropzone = {
      url: '{{ route('room.storeMedia') }}',
      
      maxFilesize: 10, // MB
      acceptedFiles: '.png, .jpg, .jpeg',
      addRemoveLinks: true,
      headers: {
        'X-CSRF-TOKEN': "{{ csrf_token() }}"
      },
      success: function (file, response) {
        this.photoOrder.acceptUpload(file, response);
      },
      removedfile: function (file) {
        var name = file.adminPhotoName;
        if (name) $.ajax({
            headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
            type:'POST',
            url:'/room/media/delete',
            data : { "filetodelete" : name },
            error: function () { alert('Could not delete the room photo. Please try again.'); }
        });
        if (file.previewElement) file.previewElement.remove();
      },
      init: function () {
        var photos = @json($photoNames);
        this.photoOrder = window.setupAdminPhotoOrder(this, {
          form: document.getElementById('room-form'),
          saveButton: document.getElementById('room-save'),
          uploadStatus: document.getElementById('room-upload-status'),
          orderStatus: document.getElementById('room-photo-order-status')
        });
        photos.forEach(function (name) {
          var mockFile = {
            name: name, size: 12345, type: 'image/jpeg', accepted: true,
            status: Dropzone.SUCCESS, adminPhotoName: name
          };
          this.emit('addedfile', mockFile);
          this.emit('thumbnail', mockFile, '/assets/img/rooms/' + encodeURIComponent(name));
          this.emit('complete', mockFile);
          this.files.push(mockFile);
          this.photoOrder.setName(mockFile, name);
        }, this);
      }
    }
    
  </script>
 
  @endpush
@endsection
