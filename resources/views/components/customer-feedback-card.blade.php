@props(['prompt', 'quote', 'detail'])

<article class="swiper-slide tescard feedback-card">
    <div class="feedback-card-top">
        <span class="feedback-card-label">Sample template</span>
        <span class="feedback-rating" aria-label="Rating placeholder">&#9734; &#9734; &#9734; &#9734; &#9734;</span>
    </div>
    <h3 class="feedback-prompt">{{ $prompt }}</h3>
    <blockquote class="feedback-quote">{{ $quote }}</blockquote>
    <div class="feedback-author">
        <span class="feedback-avatar" aria-hidden="true"><i class="fas fa-user"></i></span>
        <span>
            <strong class="feedback-name">[Customer name]</strong>
            <small class="feedback-detail">Verified order · {{ $detail }}</small>
        </span>
    </div>
</article>