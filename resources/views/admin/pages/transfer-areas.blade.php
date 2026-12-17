@extends('layouts.app', ['page' => __('Transfer'), 'pageSlug' => 'transfer-area'])

@push('styles')
  <link href="{{ asset('black/css/admin-products.css') }}?v={{ filemtime(public_path('black/css/admin-products.css')) }}" rel="stylesheet">
@endpush

@section('content')
<div class="products-page">
  <div class="products-page-heading">
    <div><span class="products-eyebrow">TRANSFER MANAGEMENT</span><h1>Transfer Areas &amp; Prices</h1><p>Manage your transfer destinations and vehicle prices.</p></div>
    <a href="{{ route('pages.transfer-areas.create') }}" class="btn btn-primary products-add"><i class="tim-icons icon-simple-add" aria-hidden="true"></i> Add area</a>
  </div>
  @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
  <div class="products-panel">
    @include('includes.admin-list-filters', [
      'filterAction' => route('pages.transfer-areas'), 'searchLabel' => 'Search areas',
      'searchPlaceholder' => 'Area name or code', 'perPageLabel' => 'Areas per page',
    ])
    <div class="products-list-heading">
      <div><h2>Transfer areas</h2><p>Prices are in USD per vehicle. Only areas with a price greater than 0 are shown on the public Airport Transfer page.</p></div>
      <span class="products-count">{{ $areas->total() }} {{ $areas->total() === 1 ? 'area' : 'areas' }}</span>
    </div>
    <div class="table-responsive products-table-wrap">
      <table class="table products-table">
        <thead><tr><th scope="col">Area</th><th scope="col">Code</th><th scope="col">One-way (USD)</th><th scope="col">Return (USD)</th><th scope="col">Status</th><th scope="col" class="text-right">Actions</th></tr></thead>
        <tbody>
          @forelse ($areas as $area)
            <tr>
              <td><div class="products-item-info"><strong>{{ ucwords($area->name) }}</strong></div></td>
              <td>{{ $area->code }}</td>
              <td>{{ number_format($area->trf_oneway ?? 0, 2) }}</td>
              <td>{{ number_format($area->trf_return ?? 0, 2) }}</td>
              <td><span class="products-status {{ ($area->trf_oneway ?? 0) > 0 || ($area->trf_return ?? 0) > 0 ? 'is-visible' : 'is-hidden' }}">{{ ($area->trf_oneway ?? 0) > 0 || ($area->trf_return ?? 0) > 0 ? 'Shown' : 'Hidden (no price)' }}</span></td>
              <td class="text-right"><a href="{{ route('pages.transfer-areas.edit', $area->id) }}" class="products-edit" aria-label="Edit {{ $area->name }}"><i class="tim-icons icon-pencil" aria-hidden="true"></i> Edit</a></td>
            </tr>
          @empty
            <tr><td colspan="6" class="products-empty"><i class="tim-icons icon-zoom-split" aria-hidden="true"></i><strong>No areas found.</strong><span>Try another search or add an area.</span></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($areas->hasPages())<div class="products-pagination">{{ $areas->links('pagination::bootstrap-4') }}</div>@endif
  </div>
</div>
@endsection
