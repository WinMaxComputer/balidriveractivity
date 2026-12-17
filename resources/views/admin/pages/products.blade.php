@extends('layouts.app', ['page' => __('Mix Tours'), 'pageSlug' => 'mix-tours'])

@push('styles')
  <link href="{{ asset('black/css/admin-products.css') }}?v={{ filemtime(public_path('black/css/admin-products.css')) }}" rel="stylesheet">
@endpush

@section('content')
<div class="products-page">
  <div class="products-page-heading">
    <div>
      <span class="products-eyebrow">PRODUCT MANAGEMENT</span>
      <h1>Mix Tours</h1>
      <p>Manage your products and their language versions in one place.</p>
    </div>
    <a href="{{ route('pages.products_add') }}" class="btn btn-primary products-add">
      <i class="tim-icons icon-simple-add" aria-hidden="true"></i> Add product
    </a>
  </div>

  <div class="products-panel">
    <form id="productsSearch" method="GET" action="{{ route('pages.products', 'cari') }}" class="products-filters">
      <div class="products-search-field">
        <label for="product-search">Search products</label>
        <input id="product-search" type="search" name="q" class="form-control" placeholder="Search by code or name" value="{{ $search }}">
      </div>
      <div class="products-page-size">
        <label for="perPage">Product codes per page</label>
        <select name="perPage" id="perPage" class="form-control" onchange="this.form.submit()">
          @foreach ([10, 25, 50, 100] as $size)
            <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
          @endforeach
        </select>
      </div>
      <div class="products-filter-actions">
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="{{ route('pages.products', 'all') }}" class="btn products-clear">Clear</a>
      </div>
    </form>

    <div class="products-list-heading">
      <div>
        <h2>Products</h2>
        <p>Each product code groups its available language versions.</p>
      </div>
      <span class="products-count">{{ $pagination->total() }} {{ $pagination->total() === 1 ? 'product code' : 'product codes' }}</span>
    </div>

    <div class="table-responsive products-table-wrap">
      <table class="table products-table">
        <thead>
          <tr>
            <th scope="col">Product</th>
            <th scope="col">Activities</th>
            <th scope="col">Price</th>
            <th scope="col">Language</th>
            <th scope="col">Status</th>
            <th scope="col" class="text-right">Action</th>
          </tr>
        </thead>
        @forelse ($products as $versions)
          <tbody>
            <tr class="products-group">
              <th scope="rowgroup" colspan="6">
                Code: {{ $versions->first()->group_code ?: 'No code' }}
                <span>{{ $versions->count() }} {{ $versions->count() === 1 ? 'version' : 'versions' }}</span>
              </th>
            </tr>
            @foreach ($versions as $tur)
              @php
                $photoNames = array_values(array_filter(array_map('trim', explode(';', $tur->product_foto ?? '')), 'strlen'));
                $parentTypes = explode(';', $tur->parent_type ?? '');
                $productActivities = $activities->where('lang', $tur->lang)->filter(fn ($activity) => in_array($activity->code, $parentTypes));
              @endphp
              <tr>
                <td>
                  <div class="products-item">
                    <div class="products-thumbnail">
                      @if ($photoNames)
                        <img src="{{ mediaPhotoUrl('products', $photoNames[0]) }}" alt="" loading="lazy" decoding="async">
                      @else
                        <i class="tim-icons icon-image-02" aria-hidden="true"></i>
                      @endif
                    </div>
                    <div class="products-item-info">
                      <strong>{{ $tur->product_name }}</strong>
                      <span>{{ $tur->code ?: 'No code' }}</span>
                    </div>
                  </div>
                </td>
                <td>
                  @forelse ($productActivities as $activity)
                    <span class="products-activity">{{ $activity->name }}</span>
                  @empty
                    <span class="products-muted">&mdash;</span>
                  @endforelse
                </td>
                <td class="products-price">{{ $tur->price }}</td>
                <td><span class="products-language">{{ strtoupper($tur->lang) }}</span></td>
                <td>
                  <span class="products-status {{ $tur->is_visible ? 'is-visible' : 'is-hidden' }}">
                    {{ $tur->is_visible ? 'Visible' : 'Hidden' }}
                  </span>
                </td>
                <td class="text-right">
                  <a href="{{ route('products.edit', ['product_code' => $tur->id]) }}" class="products-edit" aria-label="Edit {{ $tur->product_name }} ({{ strtoupper($tur->lang) }})">
                    <i class="tim-icons icon-pencil" aria-hidden="true"></i> Edit
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        @empty
          <tbody>
            <tr><td colspan="6" class="products-empty">
              <i class="tim-icons icon-zoom-split" aria-hidden="true"></i>
              <strong>No products found.</strong>
              <span>Try another search or add a new product.</span>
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
