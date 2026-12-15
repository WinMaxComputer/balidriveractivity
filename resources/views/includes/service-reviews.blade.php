<section class="section" id="tour-reviews">
    <div class="container">
        <h3>Guest Reviews</h3>
        @if (session('tour_review_success'))
            <div class="alert alert-success" role="status">{{ session('tour_review_success') }}</div>
        @endif
        @forelse ($reviews as $review)
            <article class="card mb-3">
                <div class="card-body">
                    <strong>{{ $review->guest_name }}</strong>
                    <div aria-label="{{ $review->star_rating }} out of 5 stars">
                        @for ($star = 0; $star < (int) $review->star_rating && $star < 5; $star++)
                            <i class="bi bi-star-fill text-warning" aria-hidden="true"></i>
                        @endfor
                    </div>
                    <p class="mb-0">{{ $review->comments }}</p>
                </div>
            </article>
        @empty
            <p>No reviews yet.</p>
        @endforelse

    </div>
</section>
