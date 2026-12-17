@php
  $isId = $isId ?? app()->getLocale() === 'id';
  $compact = $compact ?? false;
  $overlay = $overlay ?? false;
  $isSaved = $isSaved ?? false;
  $baseClass = 'wishlist-button'.($compact ? ' wishlist-button--compact' : '').($overlay ? ' wishlist-button--overlay' : '');
  $label = $isSaved
    ? ($isId ? 'Hapus dari wishlist' : 'Remove from wishlist')
    : ($isId ? 'Simpan ke wishlist' : 'Save to wishlist');
@endphp

@if (auth()->check() && auth()->user()->email_verified_at)
  <form method="POST" action="{{ $isSaved ? route('customer.wishlist.destroy', ['type' => $itemType, 'code' => $itemCode]) : route('customer.wishlist.store') }}" class="wishlist-control">
    @csrf
    @if ($isSaved)
      @method('DELETE')
    @else
      <input type="hidden" name="type" value="{{ $itemType }}">
      <input type="hidden" name="code" value="{{ $itemCode }}">
    @endif
    <button type="submit" class="{{ $baseClass }}{{ $isSaved ? ' is-saved' : '' }}" aria-label="{{ $label }}" aria-pressed="{{ $isSaved ? 'true' : 'false' }}" title="{{ $label }}">
      <i class="bi {{ $isSaved ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
      @unless ($compact)<span>{{ $label }}</span>@endunless
    </button>
  </form>
@elseif (auth()->check())
  <a class="{{ $baseClass }}" href="{{ route('customer.verify.notice') }}" aria-label="{{ $isId ? 'Verifikasi email untuk menyimpan ke wishlist' : 'Verify your email to save to wishlist' }}" title="{{ $isId ? 'Verifikasi email untuk menyimpan' : 'Verify email to save' }}">
    <i class="bi bi-heart" aria-hidden="true"></i>
    @unless ($compact)<span>{{ $isId ? 'Verifikasi email untuk menyimpan' : 'Verify email to save' }}</span>@endunless
  </a>
@else
  <a class="{{ $baseClass }}" href="{{ route('customer.login', ['return_to' => request()->getRequestUri()]) }}" aria-label="{{ $isId ? 'Login untuk menyimpan ke wishlist' : 'Sign in to save to wishlist' }}" title="{{ $isId ? 'Login untuk menyimpan' : 'Sign in to save' }}">
    <i class="bi bi-heart" aria-hidden="true"></i>
    @unless ($compact)<span>{{ $isId ? 'Login untuk menyimpan' : 'Sign in to save' }}</span>@endunless
  </a>
@endif
