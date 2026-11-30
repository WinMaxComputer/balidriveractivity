@extends('layouts.app', ['page' => __('Transfer'), 'pageSlug' => 'transfer-area-add'])

@section('content')
<div class="row">
  <div class="col-md-8">
    <div class="card">
      <div class="card-header">
        <h4 class="card-title">{{ $area ? 'Edit transfer area' : 'Add transfer area' }}</h4>
      </div>
      <div class="card-body">
        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
          </div>
        @endif
        <form action="{{ route('pages.transfer-areas.store') }}" method="POST">
          @csrf
          <input type="hidden" name="id" value="{{ $area->id ?? '' }}">
          <div class="form-group">
            <label for="area-name">Area name</label>
            <input id="area-name" type="text" name="name" class="form-control" maxlength="255" value="{{ old('name', $area->name ?? '') }}" required>
            @if ($area)
              <small class="text-muted">Code: {{ $area->code }} (cannot be changed because destinations and activities refer to it).</small>
            @endif
          </div>
          <div class="row">
            <div class="form-group col-md-6">
              <label for="area-oneway">One-way price (USD)</label>
              <input id="area-oneway" type="number" step="0.01" min="0" max="999.99" name="trf_oneway" class="form-control" value="{{ old('trf_oneway', $area->trf_oneway ?? 0) }}" required>
              <small class="text-info idr-preview" data-for="area-oneway"></small>
            </div>
            <div class="form-group col-md-6">
              <label for="area-return">Return price (USD)</label>
              <input id="area-return" type="number" step="0.01" min="0" max="999.99" name="trf_return" class="form-control" value="{{ old('trf_return', $area->trf_return ?? 0) }}" required>
              <small class="text-info idr-preview" data-for="area-return"></small>
            </div>
          </div>
          <small class="text-muted d-block mb-3">Set a price to 0 to hide the area from the public transfer price list.@if ($idrRate) Kurs: 1 USD = Rp {{ number_format($idrRate, 0, ',', '.') }} (dibulatkan ke ribuan, sama seperti halaman publik).@else Kurs IDR tidak tersedia saat ini.@endif</small>
          <button type="submit" class="btn btn-fill btn-primary">Simpan</button>
          <a href="{{ route('pages.transfer-areas') }}" class="btn btn-secondary">Cancel</a>
        </form>
      </div>
    </div>
  </div>
</div>
@if ($idrRate)
<script>
  (function () {
    var rate = {{ $idrRate }};
    var fmt = new Intl.NumberFormat('id-ID');
    document.querySelectorAll('.idr-preview').forEach(function (out) {
      var input = document.getElementById(out.dataset.for);
      function update() {
        var v = parseFloat(input.value);
        out.textContent = isNaN(v) ? '' : '≈ Rp ' + fmt.format(Math.round(v * rate / 1000) * 1000);
      }
      input.addEventListener('input', update);
      update();
    });
  })();
</script>
@endif
@endsection
