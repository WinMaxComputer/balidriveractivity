@extends('layouts.app', ['page' => __('Travel Guide & Tips'), 'pageSlug' => 'travel-guide'])

@push('styles')
  <link href="{{ asset('black/css/admin-products.css') }}?v={{ filemtime(public_path('black/css/admin-products.css')) }}" rel="stylesheet">
@endpush

@section('content')
<div class="products-page">
  <div class="products-page-heading">
    <div><span class="products-eyebrow">CONTENT MANAGEMENT</span><h1>Travel Guide &amp; Tips</h1><p>Manage your articles and their language versions in one place.</p></div>
    <a href="{{ route('pages.travel-guide_add') }}" class="btn btn-primary products-add"><i class="tim-icons icon-simple-add" aria-hidden="true"></i> Add article</a>
  </div>
  @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
  <div class="products-panel">
    @include('includes.admin-list-filters', [
      'filterAction' => route('pages.travel-guide'), 'searchLabel' => 'Search articles',
      'searchPlaceholder' => 'Title, code, or slug', 'perPageLabel' => 'Article codes per page',
    ])
    <div class="products-list-heading">
      <div><h2>Articles</h2><p>Each article code groups its available language versions.</p></div>
      <span class="products-count">{{ $pagination->total() }} {{ $pagination->total() === 1 ? 'article code' : 'article codes' }}</span>
    </div>
    <div class="table-responsive products-table-wrap">
      <table class="table products-table">
        <thead><tr><th scope="col">Article</th><th scope="col">Language</th><th scope="col">Updated</th><th scope="col" class="text-right">Actions</th></tr></thead>
        @forelse ($guides as $versions)
          <tbody>
            <tr class="products-group"><th scope="rowgroup" colspan="4">Code: {{ $versions->first()->group_code ?: 'No code' }} <span>{{ $versions->count() }} {{ $versions->count() === 1 ? 'version' : 'versions' }}</span></th></tr>
            @foreach ($versions as $guide)
              @php $photoNames = array_values(array_filter(array_map('trim', explode(';', $guide->photos ?? '')), 'strlen')); @endphp
              <tr>
                <td><div class="products-item">
                  <div class="products-thumbnail">@if ($photoNames)<img src="{{ mediaPhotoUrl('travel-guide', $photoNames[0]) }}" alt="" loading="lazy" decoding="async">@else<i class="tim-icons icon-image-02" aria-hidden="true"></i>@endif</div>
                  <div class="products-item-info"><strong>{{ $guide->title }}</strong><span>{{ $guide->code ?: 'No code' }}</span></div>
                </div></td>
                <td><span class="products-language">{{ strtoupper($guide->lang) }}</span></td>
                <td>{{ $guide->updated_at }}</td>
                <td class="text-right text-nowrap">
                  <a class="products-edit" href="{{ route('travel-guide.edit', $guide->id) }}" aria-label="Edit {{ $guide->title }} ({{ strtoupper($guide->lang) }})">Edit</a>
                  <a class="products-edit" href="{{ route('travel_guides.detail', ['locale' => $guide->lang, 'slug' => $guide->slug]) }}" target="_blank" rel="noopener" aria-label="View {{ $guide->title }} ({{ strtoupper($guide->lang) }})">View</a>
                  <form action="{{ route('travel-guide.destroy', $guide->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this article?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="products-edit products-delete" aria-label="Delete {{ $guide->title }} ({{ strtoupper($guide->lang) }})">Delete</button>
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        @empty
          <tbody><tr><td colspan="4" class="products-empty"><i class="tim-icons icon-zoom-split" aria-hidden="true"></i><strong>No articles found.</strong><span>Try another search or add an article.</span></td></tr></tbody>
        @endforelse
      </table>
    </div>
    @if ($pagination->hasPages())<div class="products-pagination">{{ $pagination->links('pagination::bootstrap-4') }}</div>@endif
  </div>
</div>
@endsection
