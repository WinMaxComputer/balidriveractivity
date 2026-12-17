@extends('layouts.app', ['page' => __('Aktifitas'), 'pageSlug' => 'activity'])

@push('styles')
  <link href="{{ asset('black/css/admin-products.css') }}?v={{ filemtime(public_path('black/css/admin-products.css')) }}" rel="stylesheet">
@endpush

@section('content')
<div class="products-page">
  <div class="products-page-heading">
    <div><span class="products-eyebrow">ACTIVITY MANAGEMENT</span><h1>Bali Activities</h1><p>Manage your activities and their language versions in one place.</p></div>
    <a href="{{ route('pages.activity_add') }}" class="btn btn-primary products-add"><i class="tim-icons icon-simple-add" aria-hidden="true"></i> Add activity</a>
  </div>
  @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
  <div class="products-panel">
    @include('includes.admin-list-filters', [
      'filterAction' => route('pages.activity', 'all'), 'searchLabel' => 'Search activities',
      'searchPlaceholder' => 'Name, code, slug, or type', 'perPageLabel' => 'Activity codes per page',
    ])
    <div class="products-list-heading">
      <div><h2>Activities</h2><p>Each activity code groups its available language versions.</p></div>
      <span class="products-count">{{ $pagination->total() }} {{ $pagination->total() === 1 ? 'activity code' : 'activity codes' }}</span>
    </div>
    <div class="table-responsive products-table-wrap">
      <table class="table products-table" id="activities-table">
        <thead><tr><th scope="col">Activity</th><th scope="col">Type</th><th scope="col">Description</th><th scope="col">Language</th><th scope="col" class="text-right">Actions</th></tr></thead>
        @forelse ($activity as $versions)
          <tbody>
            <tr class="products-group"><th scope="rowgroup" colspan="5">Code: {{ $versions->first()->group_code ?: 'No code' }} <span>{{ $versions->count() }} {{ $versions->count() === 1 ? 'version' : 'versions' }}</span></th></tr>
            @foreach ($versions as $rm)
              @php $photoNames = array_values(array_filter(array_map('trim', explode(';', $rm->foto ?? '')), 'strlen')); @endphp
              <tr>
                <td><div class="products-item">
                  <div class="products-thumbnail">@if ($photoNames)<img src="{{ mediaPhotoUrl('activity', $photoNames[0]) }}" alt="" loading="lazy" decoding="async">@else<i class="tim-icons icon-image-02" aria-hidden="true"></i>@endif</div>
                  <div class="products-item-info"><strong>{{ $rm->name }}</strong><span>{{ $rm->code ?: 'No code' }}</span></div>
                </div></td>
                <td>{{ $rm->type }}</td>
                <td>{{ \Illuminate\Support\Str::limit(strip_tags($rm->deskripsi ?? ''), 100) }}</td>
                <td><span class="products-language">{{ strtoupper($rm->lang) }}</span></td>
                <td class="text-right"><a href="{{ route('activity.edit', ['activity_code' => $rm->id]) }}" class="products-edit" aria-label="Edit {{ $rm->name }} ({{ strtoupper($rm->lang) }})"><i class="tim-icons icon-pencil" aria-hidden="true"></i> Edit</a></td>
              </tr>
            @endforeach
          </tbody>
        @empty
          <tbody><tr><td colspan="5" class="products-empty"><i class="tim-icons icon-zoom-split" aria-hidden="true"></i><strong>No activities found.</strong><span>Try another search or add a new activity.</span></td></tr></tbody>
        @endforelse
      </table>
    </div>
    @if ($pagination->hasPages())<div class="products-pagination">{{ $pagination->links('pagination::bootstrap-4') }}</div>@endif
  </div>
</div>
@endsection
