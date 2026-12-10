@extends('layouts.app')

@section('title', $product->name.' | Chop Chop Naija')

@section('content')
@php
    $galleryMedia = $product->images
        ->filter(fn ($media): bool => $media->variant_id === null || (int) $media->variant_id === $defaultVariant?->id)
        ->sortBy(fn ($media): int => (int) $media->variant_id === $defaultVariant?->id ? 0 : 1)
        ->values();
    $initialMedia = $galleryMedia->first();
    $initialIsVideo = $initialMedia?->media_type === 'video';
    $initialVideoMimeType = match (strtolower(pathinfo($initialMedia?->path ?? '', PATHINFO_EXTENSION))) {
        'webm' => 'video/webm',
        'mov' => 'video/quicktime',
        default => 'video/mp4',
    };
@endphp
<section class="pdp-page">
    <div class="container py-4 py-lg-5">
        <nav class="pdp-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Menu</a>
            <span>/</span>
            <span>{{ $product->category }}</span>
            <span>/</span>
            <strong>{{ $product->name }}</strong>
        </nav>

        <div class="row g-4 g-lg-5 align-items-start">
            <div class="col-lg-7">
                <div class="pdp-gallery">
                    @if ($initialIsVideo)
                        <video id="pdp-main-video" class="pdp-main-image" controls playsinline preload="metadata">
                            <source src="{{ $initialMedia->url() }}" type="{{ $initialVideoMimeType }}">
                        </video>
                        <img id="pdp-main-image" src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="pdp-main-image" hidden>
                    @else
                        <img id="pdp-main-image" src="{{ $initialMedia?->url() ?? $product->imageUrl() }}" alt="{{ $product->name }}" class="pdp-main-image">
                        <video id="pdp-main-video" class="pdp-main-image" controls playsinline preload="metadata" hidden></video>
                    @endif
                    <span class="pdp-badge"><i class="fas fa-utensils" aria-hidden="true"></i> Chop Chop Naija</span>
                </div>
                <div class="pdp-thumbnails">
                    @foreach ($product->images as $media)
                        @php
                            $mediaMimeType = match (strtolower(pathinfo($media->path, PATHINFO_EXTENSION))) {
                                'webm' => 'video/webm',
                                'mov' => 'video/quicktime',
                                default => 'video/mp4',
                            };
                            $isVisibleMedia = $media->variant_id === null || (int) $media->variant_id === $defaultVariant?->id;
                        @endphp
                        <button type="button"
                                class="pdp-thumb {{ $initialMedia?->id === $media->id ? 'active' : '' }}"
                                data-media-type="{{ $media->media_type }}"
                                data-media-url="{{ $media->url() }}"
                                data-media-mime="{{ $mediaMimeType }}"
                                data-variant-id="{{ $media->variant_id ?? '' }}"
                                aria-label="View {{ $media->alt_text ?: ($media->media_type === 'video' ? 'video' : $product->name) }}"
                                @if (! $isVisibleMedia) hidden @endif>
                            @if ($media->media_type === 'image')
                                <img src="{{ $media->url() }}" alt="{{ $media->alt_text ?: '' }}">
                            @else
                                <span class="pdp-thumb-video"><i class="fas fa-circle-play" aria-hidden="true"></i> Video</span>
                            @endif
                        </button>
                    @endforeach
                    @if ($galleryMedia->isEmpty())
                        <button type="button" class="pdp-thumb active" data-media-type="image" data-media-url="{{ $product->imageUrl() }}" data-variant-id="" aria-label="View main product image">
                            <img src="{{ $product->imageUrl() }}" alt="">
                        </button>
                    @endif
                </div>
            </div>

            <div class="col-lg-5">
                <div class="pdp-summary">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <span class="pdp-eyebrow">{{ $product->category }}</span>
                            <h1>{{ $product->name }}</h1>
                        </div>
                        <button type="button" id="pdp-wishlist" class="pdp-icon-button {{ $isWishlisted ? 'active' : '' }}" aria-label="{{ $isWishlisted ? 'Remove from wishlist' : 'Save to wishlist' }}" data-wishlist-add-url="{{ route('account.wishlist.store') }}" data-wishlist-delete-url="{{ route('account.wishlist.destroy', ['product' => $product->slug]) }}" data-can-wishlist="{{ $canUseWishlist ? '1' : '0' }}" data-wishlisted="{{ $isWishlisted ? '1' : '0' }}" data-login-url="{{ route('login') }}"><i class="{{ $isWishlisted ? 'fas' : 'far' }} fa-heart" aria-hidden="true"></i></button>
                    </div>
                    <div class="pdp-price-row">
                        <strong id="pdp-price">₦{{ number_format(($defaultVariant?->price_minor ?? $product->price_cents) / 100, 2) }}</strong>
                        <span id="pdp-stock">{{ $defaultVariant?->inventory?->available_quantity ?? $product->stock_quantity }} available</span>
                    </div>
                    <p class="pdp-description">{{ $product->description }}</p>

                    @if ($product->variants->isNotEmpty())
                        <fieldset class="pdp-option-group">
                            <legend>Available configurations</legend>
                            <div class="pdp-option-grid">
                                @foreach ($product->variants as $variant)
                                    <button type="button" class="pdp-option variant-option{{ $defaultVariant?->id === $variant->id ? ' active' : '' }}" data-variant-id="{{ $variant->id }}" data-price-minor="{{ $variant->price_minor }}" data-stock="{{ $variant->inventory?->available_quantity ?? 0 }}">
                                        <span>{{ $variant->title }}</span>
                                        <small>₦{{ number_format($variant->price_minor / 100, 2) }}</small>
                                    </button>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    <div class="mb-3">
                        <label class="form-label" for="special-instructions">Special instructions <span class="text-secondary">(optional)</span></label>
                        <textarea id="special-instructions" class="form-control" rows="2" maxlength="300" placeholder="For example: extra pepper"></textarea>
                    </div>
                    <div class="pdp-purchase-row">
                        <div class="pdp-stepper" aria-label="Quantity selector">
                            <button type="button" id="pdp-minus" aria-label="Decrease quantity">−</button>
                            <span id="pdp-qty">1</span>
                            <button type="button" id="pdp-plus" aria-label="Increase quantity">+</button>
                        </div>
                        <button type="button" id="pdp-add-cart" class="pdp-add-cart" {{ ($defaultVariant?->inventory?->available_quantity ?? $product->stock_quantity) < 1 ? 'disabled' : '' }} data-cart-url="{{ route('cart.items.store') }}" data-slug="{{ $product->slug }}" data-product-id="{{ $product->id }}" data-base-price="{{ $defaultVariant?->price_minor ?? $product->price_cents }}" data-stock="{{ $defaultVariant?->inventory?->available_quantity ?? $product->stock_quantity }}">
                            <i class="fas fa-shopping-bag" aria-hidden="true"></i>
                            <span>Add to Order</span>
                            <strong id="pdp-total">₦{{ number_format(($defaultVariant?->price_minor ?? $product->price_cents) / 100, 2) }}</strong>
                        </button>
                    </div>
                    <p id="pdp-cart-message" class="pdp-cart-message" role="status" aria-live="polite"></p>
                    <div class="pdp-delivery">
                        <span class="pdp-delivery-icon"><i class="fas fa-motorcycle" aria-hidden="true"></i></span>
                        <span class="pdp-delivery-copy">
                            <small>Delivery</small>
                            <strong>Add your Nigerian delivery address at checkout</strong>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <section class="pdp-info-section">
            <div class="pdp-info-heading">
                <span>ABOUT THIS DISH</span>
                <h2>Still Not Sure?</h2>
                <p>Review product details and frequently asked questions.</p>
            </div>
            <div class="pdp-tabs" role="tablist" aria-label="Product information">
                <button type="button" class="pdp-tab active" role="tab" aria-selected="true" data-tab="details"><i class="fas fa-list" aria-hidden="true"></i>Details</button>
                <button type="button" class="pdp-tab" role="tab" aria-selected="false" data-tab="reviews"><i class="fas fa-star" aria-hidden="true"></i>Reviews</button>
                <button type="button" class="pdp-tab" role="tab" aria-selected="false" data-tab="faqs"><i class="fas fa-circle-question" aria-hidden="true"></i>FAQs</button>
            </div>
            <div class="pdp-panel-wrap">
                <div class="pdp-panel active" id="pdp-panel-details">
                    <h3>Product details</h3>
                    <dl class="pdp-details-list">
                        <div><dt>Category</dt><dd>{{ $product->category }}</dd></div>
                        <div><dt>Availability</dt><dd id="pdp-availability">{{ ($defaultVariant?->inventory?->available_quantity ?? $product->stock_quantity) > 0 ? 'In stock' : 'Unavailable' }}</dd></div>
                        <div><dt>Description</dt><dd>{{ $product->description }}</dd></div>
                        <div><dt>Allergens</dt><dd>Please confirm allergens with the kitchen before ordering.</dd></div>
                    </dl>
                </div>
                <div class="pdp-panel" id="pdp-panel-reviews">
                    <h3>Customer feedback</h3>
                    <div class="pdp-reviews-empty"><i class="far fa-star" aria-hidden="true"></i><p>Verified customer reviews will appear after confirmed orders.</p></div>
                </div>
                <div class="pdp-panel" id="pdp-panel-faqs">
                    <h3>Frequently asked questions</h3>
                    <div class="pdp-faq">
                        <button type="button"><span>Can I change the crust?</span><i class="fas fa-plus" aria-hidden="true"></i></button>
                        <div><p>Yes. Select the available crust before adding this item to your order.</p></div>
                    </div>
                    <div class="pdp-faq">
                        <button type="button"><span>How do I confirm allergens?</span><i class="fas fa-plus" aria-hidden="true"></i></button>
                        <div><p>Add an allergen note during checkout and contact the kitchen before eating if you have a severe allergy.</p></div>
                    </div>
                </div>
            </div>
        </section>

        @if ($recommendations->isNotEmpty())
            <section class="pdp-recommendations">
                <div class="pdp-recommendations-heading">
                    <div><span>Complete Your Feast</span><h2>You Might Also Like</h2></div>
                </div>
                <div class="row g-4">
                    @foreach ($recommendations as $recommendation)
                        <div class="col-sm-6 col-lg-3">
                            <article class="pdp-recommendation-card">
                                <a href="{{ route('products.show', ['slug' => $recommendation->slug]) }}"><img src="{{ $recommendation->imageUrl() }}" alt="{{ $recommendation->name }}"></a>
                                <div>
                                    <span>{{ $recommendation->category }}</span>
                                    <h3><a href="{{ route('products.show', ['slug' => $recommendation->slug]) }}">{{ $recommendation->name }}</a></h3>
                                    <strong>₦{{ number_format($recommendation->price_cents / 100, 2) }}</strong>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/product-detail.js') }}"></script>
@endpush
