@extends('layouts.app', ['page' => __('Destination'), 'pageSlug' => 'destinasi'])

@push('styles')
  <link href="{{ asset('black/css/admin-products.css') }}?v={{ filemtime(public_path('black/css/admin-products.css')) }}" rel="stylesheet">
@endpush

@section('content')
@php $areaOptions = \App\Support\DestinationAreas::options(); @endphp
<div class="products-page">
  <div class="products-page-heading">
    <div>
      <span class="products-eyebrow">DESTINATION MANAGEMENT</span>
      <h1>Bali Destinations</h1>
      <p>Manage your destinations and their language versions in one place.</p>
    </div>
    <a href="{{ route('pages.destinasi_add') }}" class="btn btn-primary products-add">
      <i class="tim-icons icon-simple-add" aria-hidden="true"></i> Add destination
    </a>
  </div>

  @if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
  @endif

  <div class="products-panel">
    <form action="{{ route('pages.destinasi') }}" method="GET" class="products-filters">
      <div class="products-search-field">
        <label for="destination-search">Search destinations</label>
        <input id="destination-search" type="search" name="q" class="form-control" value="{{ $search }}" placeholder="Name, code, slug, or area">
      </div>
      <div class="products-page-size">
        <label for="destination-language">Language</label>
        <select id="destination-language" name="lang" class="form-control">
          <option value="">All languages</option>
          <option value="en" @selected($language === 'en')>English</option>
          <option value="id" @selected($language === 'id')>Indonesia</option>
        </select>
      </div>
      <div class="products-page-size">
        <label for="destination-per-page">Destination codes per page</label>
        <select id="destination-per-page" name="perPage" class="form-control" onchange="this.form.submit()">
          @foreach ([10, 25, 50, 100] as $size)
            <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
          @endforeach
        </select>
      </div>
      <div class="products-filter-actions">
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="{{ route('pages.destinasi') }}" class="btn products-clear">Clear</a>
      </div>
    </form>

    <div class="products-list-heading">
      <div>
        <h2>Destinations</h2>
        <p>Each destination code groups its available language versions.</p>
      </div>
      <span class="products-count">{{ $pagination->total() }} {{ $pagination->total() === 1 ? 'destination code' : 'destination codes' }}</span>
    </div>

    <div class="table-responsive products-table-wrap">
      <table class="table products-table" id="destinations-table">
        <thead>
          <tr>
            <th scope="col">Destination</th>
            <th scope="col">Description</th>
            <th scope="col">Area</th>
            <th scope="col">Language</th>
            <th scope="col">Home display</th>
            <th scope="col" class="text-right">Actions</th>
          </tr>
        </thead>
        @forelse ($destinasi as $versions)
          <tbody>
            <tr class="products-group">
              <th scope="rowgroup" colspan="6">
                Code: {{ $versions->first()->group_code ?: 'No code' }}
                <span>{{ $versions->count() }} {{ $versions->count() === 1 ? 'version' : 'versions' }}</span>
              </th>
            </tr>
            @foreach ($versions as $destination)
              @php $photoNames = array_values(array_filter(array_map('trim', explode(';', $destination->foto ?? '')), 'strlen')); @endphp
              <tr>
                <td>
                  <div class="products-item">
                    <div class="products-thumbnail">
                      @if ($photoNames)
                        <img src="{{ mediaPhotoUrl('destinasi', $photoNames[0]) }}" alt="" loading="lazy" decoding="async">
                      @else
                        <i class="tim-icons icon-image-02" aria-hidden="true"></i>
                      @endif
                    </div>
                    <div class="products-item-info">
                      <strong>{{ $destination->name }}</strong>
                      <span>{{ $destination->code ?: 'No code' }}</span>
                    </div>
                  </div>
                </td>
                <td>{{ \Illuminate\Support\Str::limit(strip_tags($destination->deskripsi ?? ''), 100) }}</td>
                <td>{{ \App\Support\DestinationAreas::labels($destination->type, $areaOptions) }}</td>
                <td><span class="products-language">{{ strtoupper($destination->lang) }}</span></td>
                <td>
                  @if ($destination->is_home_featured)
                    <span class="products-status is-visible">Main destination</span>
                  @elseif ($destination->show_on_home)
                    <span class="products-status is-visible">Additional</span>
                  @else
                    <span class="products-status is-hidden">Hidden</span>
                  @endif
                </td>
                <td class="text-right text-nowrap">
                  <a href="{{ route('destinasi.edit', ['type' => 'edit', 'id' => $destination->id]) }}" class="products-edit" aria-label="Edit {{ $destination->name }} ({{ strtoupper($destination->lang) }})"><i class="tim-icons icon-pencil" aria-hidden="true"></i> Edit</a>
                  <a href="{{ route('destinasi.edit', ['type' => 'copy', 'id' => $destination->id]) }}" class="products-edit" aria-label="Copy {{ $destination->name }} ({{ strtoupper($destination->lang) }})">Copy</a>
                </td>
              </tr>
            @endforeach
          </tbody>
        @empty
          <tbody>
            <tr><td colspan="6" class="products-empty">
              <i class="tim-icons icon-zoom-split" aria-hidden="true"></i>
              <strong>No destinations found.</strong>
              <span>Try another search or add a new destination.</span>
            </td></tr>
          </tbody>
        @endforelse
      </table>
    </div>
    @if ($pagination->hasPages())
      <div class="products-pagination">{{ $pagination->links('pagination::bootstrap-4') }}</div>
    @endif
  </div>
</div>
@endsection
