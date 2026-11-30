@extends('layouts.app', ['page' => __('Destination'), 'pageSlug' => 'destinasi'])

@section('content')
@php $areaOptions = \App\Support\DestinationAreas::options(); @endphp
<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="card-title">Bali Destinations</h4>
        <a href="{{ route('pages.destinasi_add') }}" class="btn btn-fill btn-primary">Add destination</a>
      </div>
      <div class="card-body">
        @if (session('success'))
          <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        <form action="{{ route('pages.destinasi') }}" method="GET" class="row align-items-end mb-3">
          <div class="form-group col-lg-5">
            <label for="destination-search">Search destinations</label>
            <input id="destination-search" type="search" name="q" class="form-control" value="{{ $search }}" placeholder="Name, code, slug, or area">
          </div>
          <div class="form-group col-lg-3">
            <label for="destination-language">Language</label>
            <select id="destination-language" name="lang" class="form-control">
              <option value="">All languages</option>
              <option value="en" @selected($language === 'en')>English</option>
              <option value="id" @selected($language === 'id')>Indonesia</option>
            </select>
          </div>
          <div class="form-group col-lg-4">
            <button type="submit" class="btn btn-fill btn-primary">Search</button>
            @if ($search !== '' || $language !== '')
              <a href="{{ route('pages.destinasi') }}" class="btn btn-secondary">Clear</a>
            @endif
          </div>
        </form>

        <p class="text-muted">Showing {{ $destinasi->firstItem() ?? 0 }}–{{ $destinasi->lastItem() ?? 0 }} of {{ $destinasi->total() }} destinations.</p>
        <div class="table-responsive">
          <table class="table table-hover" id="destinations-table">
            <thead class="text-primary">
              <tr>
                <th scope="col">Code</th>
                <th scope="col">Name</th>
                <th scope="col">Description</th>
                <th scope="col">Area</th>
                <th scope="col">Language</th>
                <th scope="col">Home display</th>
                <th scope="col" class="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($destinasi as $destination)
                <tr>
                  <td>{{ $destination->code }}</td>
                  <td>{{ $destination->name }}</td>
                  <td>{{ \Illuminate\Support\Str::limit(strip_tags($destination->deskripsi ?? ''), 100) }}</td>
                  <td>{{ \App\Support\DestinationAreas::labels($destination->type, $areaOptions) }}</td>
                  <td>{{ strtoupper($destination->lang) }}</td>
                  <td>
                    @if ($destination->is_home_featured)
                      <span class="badge badge-primary">Main destination</span>
                    @elseif ($destination->show_on_home)
                      <span class="badge badge-info">Additional</span>
                    @else
                      <span class="badge badge-secondary">Hidden</span>
                    @endif
                  </td>
                  <td class="text-right text-nowrap">
                    <a href="{{ route('destinasi.edit', ['type' => 'edit', 'id' => $destination->id]) }}" class="btn btn-sm btn-info">Edit</a>
                    <a href="{{ route('destinasi.edit', ['type' => 'copy', 'id' => $destination->id]) }}" class="btn btn-sm btn-secondary">Copy</a>
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center">No destinations found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if ($destinasi->hasPages())
          <div class="d-flex justify-content-center mt-3">{{ $destinasi->links('pagination::bootstrap-4') }}</div>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection
