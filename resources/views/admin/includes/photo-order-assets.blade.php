@push('styles')
  <link rel="stylesheet" href="{{ asset('black/css/admin-photo-order.css') }}?v={{ filemtime(public_path('black/css/admin-photo-order.css')) }}">
@endpush
@push('js')
  <script src="{{ asset('black/js/admin-photo-order.js') }}?v={{ filemtime(public_path('black/js/admin-photo-order.js')) }}"></script>
@endpush
