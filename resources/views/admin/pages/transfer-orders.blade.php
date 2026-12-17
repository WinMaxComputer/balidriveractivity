@extends('layouts.app', ['page' => __('Transfer Order'), 'pageSlug' => 'transfer-order'])

@push('styles')
  <link href="{{ asset('black/css/admin-products.css') }}?v={{ filemtime(public_path('black/css/admin-products.css')) }}" rel="stylesheet">
@endpush

@section('content')
<div class="products-page">
  <div class="products-page-heading">
    <div><span class="products-eyebrow">ORDER MANAGEMENT</span><h1>Transfer &amp; Car Charter Orders</h1><p>Review incoming transfer and charter requests.</p></div>
  </div>
  <div class="products-panel">
    @include('includes.admin-list-filters', [
      'filterAction' => route('pages.transfer-order'), 'searchLabel' => 'Search orders',
      'searchPlaceholder' => 'Guest, email, phone, type, destination, or flight',
      'perPageLabel' => 'Orders per page', 'pageSizes' => [10, 20, 25, 50, 100],
    ])
    <div class="products-list-heading">
      <div><h2>Transfer orders</h2><p>Requests are shown from newest to oldest.</p></div>
      <span class="products-count">{{ $orders->total() }} {{ $orders->total() === 1 ? 'order' : 'orders' }}</span>
    </div>
    <div class="table-responsive products-table-wrap">
      <table class="table products-table">
        <thead><tr><th scope="col">Requested</th><th scope="col">Full name</th><th scope="col">Email</th><th scope="col">Mobile</th><th scope="col">Booking type</th><th scope="col">Destination / itinerary</th><th scope="col">Pickup date</th><th scope="col">Flight number</th><th scope="col">Arrival time</th><th scope="col">Passengers</th></tr></thead>
        <tbody>
          @forelse ($orders as $order)
            <tr>
              <td>{{ $order->created_at }}</td><td><strong>{{ $order->name }}</strong></td><td>{{ $order->email }}</td><td>{{ $order->mobile }}</td>
              <td><span class="products-language">{{ ucfirst($order->booking_type) }}</span></td><td>{{ $order->destination }}</td><td>{{ $order->pickup_date }}</td>
              <td>{{ $order->flight_number ?: '—' }}</td><td>{{ $order->arrival_time ?: '—' }}</td><td>{{ $order->passengers }}</td>
            </tr>
          @empty
            <tr><td colspan="10" class="products-empty"><i class="tim-icons icon-zoom-split" aria-hidden="true"></i><strong>No transfer orders found.</strong><span>Try another search.</span></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($orders->hasPages())<div class="products-pagination">{{ $orders->links('pagination::bootstrap-4') }}</div>@endif
  </div>
</div>
@endsection
