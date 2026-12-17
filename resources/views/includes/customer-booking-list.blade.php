@if ($bookings->isEmpty())
  <p>No bookings found.</p>
@else
  @foreach ($bookings as $booking)
    <article class="card mb-3">
      <div class="card-body{{ ($collapsible ?? false) ? ' booking-card-body' : '' }}">
        @if ($collapsible ?? false)
          <div class="account-thumbnail booking-thumbnail">
            @if (!empty($servicePhotos[$booking->code_service]))
              <img src="{{ $servicePhotos[$booking->code_service] }}" alt="" loading="lazy" decoding="async">
            @else
              <i class="bi bi-image" aria-hidden="true"></i>
            @endif
          </div>
        @endif
        <div class="booking-card-content">
        <h3 class="h5">{{ $serviceNames[$booking->code_service] ?? $booking->code_service }}</h3>
        @if ($collapsible ?? false)
          <details class="booking-details">
            <summary>
              <span class="booking-details-show">{{ app()->getLocale() === 'id' ? 'Lihat detail' : 'Show details' }}</span>
              <span class="booking-details-hide">{{ app()->getLocale() === 'id' ? 'Sembunyikan detail' : 'Hide details' }}</span>
              <i class="bi bi-chevron-down" aria-hidden="true"></i>
            </summary>
        @endif
        <dl class="row mb-0">
          @foreach ([
            'Booking number' => $booking->no_reservasi,
            'Guest name' => $booking->guest_name,
            'Phone / WhatsApp' => $booking->guest_phone ?? '-',
            'Nationality' => $booking->nationality ?? '-',
            'Travel date' => $booking->cek_in,
            'Travelers' => $booking->adult,
            'Pickup location' => $booking->pickup_location ?? '-',
            'Special requests' => $booking->customer_notes ?? '-',
            'Booking status' => $booking->book_status,
            'Payment status' => $booking->status,
            'Total' => ($booking->checkout_token ?? null) ? 'USD '.$booking->total : $booking->total,
            'Paid' => ($booking->checkout_token ?? null) ? 'USD '.$booking->guest_paid : $booking->guest_paid,
          ] as $label => $value)
            <dt class="col-sm-4">{{ $label }}</dt>
            <dd class="col-sm-8">{{ $value }}</dd>
          @endforeach
        </dl>
        @if ($collapsible ?? false)
          </details>
        @endif
        </div>
      </div>
    </article>
  @endforeach
@endif
