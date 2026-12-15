<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>{{ app()->getLocale() === 'id' ? 'Tulis Review' : 'Write a Review' }} | Bali Scenic</title>
    <link rel="icon" href="{{ asset('assets/img/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}">
    <style>
        body { background: #f7f4ef; }
        .review-card { max-width: 620px; margin: 8vh auto; border: 0; border-radius: 16px; box-shadow: 0 8px 30px rgba(0, 0, 0, .08); }
        .review-product { background: #fff7ed; border-left: 4px solid #e8742a; border-radius: 8px; padding: 12px 16px; }
        .review-product span { color: #705442; display: block; font-size: .85rem; }
        .review-product strong { color: #34251d; overflow-wrap: anywhere; }
        .review-stars { display: inline-flex; direction: rtl; gap: 4px; }
        .review-stars input { position: absolute; opacity: 0; }
        .review-stars label { color: #adb5bd; cursor: pointer; font-size: 2.5rem; line-height: 1.2; transition: color .15s ease; }
        .review-stars input:checked ~ label, .review-stars label:hover, .review-stars label:hover ~ label { color: #e99b17; }
        .review-stars:hover label { color: #adb5bd; }
        .review-stars:hover label:hover, .review-stars:hover label:hover ~ label { color: #e99b17; }
        .review-stars input:focus-visible + label { outline: 2px solid #a34a10; outline-offset: 3px; border-radius: 3px; }
    </style>
</head>
<body>
<main class="container">
    <div class="card review-card">
        <div class="card-body p-4 p-md-5">
            @php $isId = app()->getLocale() === 'id'; @endphp
            <h1 class="h3">{{ $isId ? 'Tulis Review' : 'Write a Review' }}</h1>
            <p class="review-product">
                <span>{{ $isId ? 'Produk yang dipesan' : 'Booked product' }}</span>
                <strong>{{ $serviceName }}</strong>
            </p>
            @if (session('tour_review_success'))
                <div class="alert alert-success" role="status">{{ $isId ? 'Terima kasih atas review Anda.' : session('tour_review_success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form method="POST" action="{{ request()->fullUrl() }}">
                @csrf
                @if ($askName)
                    <div class="mb-3">
                        <label for="review-name" class="form-label">{{ $isId ? 'Nama Anda' : 'Your name' }}</label>
                        <input id="review-name" name="name" class="form-control" value="{{ old('name') }}" maxlength="255" required>
                    </div>
                @endif
                <fieldset class="mb-3">
                    <legend class="form-label fs-6">{{ $isId ? 'Beri rating' : 'Your rating' }}</legend>
                    <div class="review-stars">
                        @for ($rating = 5; $rating >= 1; $rating--)
                            <input type="radio" id="review-rating-{{ $rating }}" name="rating" value="{{ $rating }}" @checked(old('rating') == $rating) required>
                            <label for="review-rating-{{ $rating }}" aria-label="{{ $rating }} {{ $isId ? 'dari 5 bintang' : 'out of 5 stars' }}" title="{{ $rating }} / 5">&#9733;</label>
                        @endfor
                    </div>
                </fieldset>
                <div class="mb-3">
                    <label for="review-comment" class="form-label">{{ $isId ? 'Review Anda' : 'Your review' }}</label>
                    <textarea id="review-comment" name="comment" class="form-control" rows="4" maxlength="2000" required>{{ old('comment') }}</textarea>
                </div>
                <button type="submit" class="btn btn-primary">{{ $isId ? 'Kirim Review' : 'Submit Review' }}</button>
            </form>
        </div>
    </div>
</main>
</body>
</html>
