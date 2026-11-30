@extends('layouts.app', ['page' => __('Transfer'), 'pageSlug' => 'transfer-area'])

@section('content')
<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="card-title">Transfer Areas &amp; Prices</h4>
        <a href="{{ route('pages.transfer-areas.create') }}" class="btn btn-fill btn-primary">Add area</a>
      </div>
      <div class="card-body">
        @if (session('success'))
          <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        <p class="text-muted">Prices are in USD per vehicle. Only areas with a price greater than 0 are shown on the public Airport Transfer page.</p>
        <div class="table-responsive">
          <table class="table table-hover">
            <thead class="text-primary">
              <tr>
                <th scope="col">Area</th>
                <th scope="col">Code</th>
                <th scope="col">One-way (USD)</th>
                <th scope="col">Return (USD)</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($areas as $area)
                <tr>
                  <td>{{ ucwords($area->name) }}</td>
                  <td>{{ $area->code }}</td>
                  <td>{{ number_format($area->trf_oneway ?? 0, 2) }}</td>
                  <td>{{ number_format($area->trf_return ?? 0, 2) }}</td>
                  <td>
                    @if (($area->trf_oneway ?? 0) > 0 || ($area->trf_return ?? 0) > 0)
                      <span class="badge badge-success">Shown</span>
                    @else
                      <span class="badge badge-secondary">Hidden (no price)</span>
                    @endif
                  </td>
                  <td class="text-right text-nowrap">
                    <a href="{{ route('pages.transfer-areas.edit', $area->id) }}" class="btn btn-sm btn-info">Edit</a>
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-center">No areas yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
