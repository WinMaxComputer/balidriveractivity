@extends('layouts.app', ['page' => __('Aktifitas'), 'pageSlug' => 'activity'])

@section('content')
<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="card-title">Bali Activity</h4>
        <a href="{{ route('pages.activity_add') }}" class="btn btn-fill btn-primary">Add activity</a>
      </div>
      <div class="card-body">
        @if (session('success'))
          <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        <form action="{{ route('pages.activity', 'all') }}" method="GET" class="row align-items-end mb-3">
          <div class="form-group col-lg-4">
            <label for="activity-search">Search activities</label>
            <input id="activity-search" type="search" name="q" class="form-control" value="{{ $search }}" placeholder="Name, code, slug, or type">
          </div>
          <div class="form-group col-lg-2">
            <label for="activity-language">Language</label>
            <select id="activity-language" name="lang" class="form-control">
              <option value="">All languages</option>
              <option value="en" @selected($language === 'en')>English</option>
              <option value="id" @selected($language === 'id')>Indonesia</option>
            </select>
          </div>
          <div class="form-group col-lg-2">
            <label for="perPage">Per page</label>
            <select id="perPage" name="perPage" class="form-control" onchange="this.form.submit()">
              @foreach ([10, 25, 50, 100] as $size)
                <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group col-lg-4">
            <button type="submit" class="btn btn-fill btn-primary">Search</button>
            @if ($search !== '' || $language !== '' || $perPage !== 10)
              <a href="{{ route('pages.activity', 'all') }}" class="btn btn-secondary">Clear</a>
            @endif
          </div>
        </form>

        <p class="text-muted">Showing {{ $activity->firstItem() ?? 0 }}–{{ $activity->lastItem() ?? 0 }} of {{ $activity->total() }} activities.</p>
        <div class="table-responsive">
          <table class="table table-hover" id="activities-table">
            <thead class="text-primary">
              <tr>
                <th scope="col">Code</th>
                <th scope="col">Name</th>
                <th scope="col">Type</th>
                <th scope="col">Description</th>
                <th scope="col">Language</th>
                <th scope="col" class="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($activity as $rm)
                <tr>
                  <td>{{ $rm->code }}</td>
                  <td>{{ $rm->name }}</td>
                  <td>{{ $rm->type }}</td>
                  <td>{{ \Illuminate\Support\Str::limit(strip_tags($rm->deskripsi ?? ''), 100) }}</td>
                  <td>{{ strtoupper($rm->lang) }}</td>
                  <td class="text-right text-nowrap">
                    <a href="{{ route('activity.edit', ['activity_code' => $rm->id]) }}" class="btn btn-sm btn-info">Edit</a>
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-center">No activities found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if ($activity->hasPages())
          <div class="d-flex justify-content-center mt-3">{{ $activity->links('pagination::bootstrap-4') }}</div>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection
