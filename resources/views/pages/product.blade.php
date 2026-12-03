@extends('layouts.app')

@section('title', $product->name.' | Chop Chop Naija')

@section('content')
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
                    <img id="pdp-main-image" src="{{ $product->images->first()?->url() ?? $product->imageUrl() }}" alt="{{ $product->name }}" class="pdp-main-image">
                    <span class="pdp-badge"><i class="fas fa-fire" aria-hidden="true"></i> Freshly prepared</span>
                </div>
                <div class="pdp-thumbnails">
                    @foreach ($product->images as $index => $media)
                        @if ($media->media_type === 'image')
                            <button type="button" class="pdp-thumb {{ $index === 0 ? 'active' : '' }}" data-image="{{ $media->url() }}" aria-label="View {{ $media->alt_text ?: $product->name }}">
                                <img src="{{ $media->url() }}" alt="{{ $media->alt_text ?: '' }}">
                            </button>
                        @endif
                    @endforeach
                    @if ($product->images->isEmpty())
                        <button type="button" class="pdp-thumb active" data-image="{{ $product->imageUrl() }}" aria-label="View main product image">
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
                        <strong id="pdp-price">${{ number_format(($defaultVariant?->price_minor ?? $product->price_cents) / 100, 2) }}</strong>
                        <span>{{ $product->stock_quantity }} available</span>
                    </div>
                    <p class="pdp-description">{{ $product->description }}</p>

                    @if ($product->variants->isNotEmpty())
                        <fieldset class="pdp-option-group">
                            <legend>Available configurations</legend>
                            <div class="pdp-option-grid">
                                @foreach ($product->variants as $variant)
                                    <button type="button" class="pdp-option variant-option {{ $defaultVariant?->id === $variant->id ? 'active' : '' }}" data-variant-id="{{ $variant->id }}" data-price-minor="{{ $variant->price_minor }}" data-stock="{{ $variant->inventory?->available_quantity ?? 0 }}">
                                        <span>{{ $variant->title }}</span>
                                        <small>${{ number_format($variant->price_minor / 100, 2) }}</small>
                                    </button>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    @if ($product->variants->isEmpty())
                        <fieldset class="pdp-option-group">
                            <legend>Crust &amp; Base <strong id="pdp-crust-label">Classic Hand-Tossed</strong></legend>
                            <div class="pdp-option-grid">
                                <button type="button" class="pdp-option crust-option active" data-crust="hand-tossed" data-surcharge="0"><span>Classic Hand-Tossed</span><small>Included</small></button>
                                <button type="button" class="pdp-option crust-option" data-crust="thin-crispy" data-surcharge="0"><span>Thin &amp; Crispy</span><small>Included</small></button>
                                <button type="button" class="pdp-option crust-option" data-crust="stuffed-cheese" data-surcharge="350"><span>Stuffed Cheese</span><small>+$3.50</small></button>
                                <button type="button" class="pdp-option crust-option" data-crust="gluten-free" data-surcharge="300"><span>Gluten-Free</span><small>+$3.00</small></button>
                            </div>
                        </fieldset>

                        <fieldset class="pdp-option-group">
                            <legend>Size &amp; Slices <strong id="pdp-size-label">12-inch Medium</strong></legend>
                            <div class="pdp-size-grid">
                                <button type="button" class="pdp-size size-option" data-size="personal" data-delta="-400"><span>10-inch Personal</span><small>6 slices</small></button>
                                <button type="button" class="pdp-size size-option active" data-size="medium" data-delta="0"><span>12-inch Medium</span><small>8 slices</small></button>
                                <button type="button" class="pdp-size size-option" data-size="large" data-delta="400"><span>14-inch Large</span><small>10 slices</small></button>
                                <button type="button" class="pdp-size size-option" data-size="party" data-delta="900"><span>16-inch Party XL</span><small>12 slices</small></button>
                            </div>
                        </fieldset>
                    @endif

                    <div class="pdp-availability"><span></span><strong>Prepared fresh to order</strong><small>20-25 min</small></div>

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
                        <button type="button" id="pdp-add-cart" class="pdp-add-cart" {{ ($defaultVariant?->inventory?->available_quantity ?? $product->stock_quantity) < 1 ? 'disabled' : '' }} data-cart-url="{{ route('cart.items.store') }}" data-slug="{{ $product->slug }}" data-product-id="{{ $product->id }}" data-stock="{{ $defaultVariant?->inventory?->available_quantity ?? $product->stock_quantity }}">
                            <i class="fas fa-shopping-bag" aria-hidden="true"></i>
                            <span>Add to Order</span>
                            <strong id="pdp-total">${{ number_format(($defaultVariant?->price_minor ?? $product->price_cents) / 100, 2) }}</strong>
                        </button>
                    </div>
                    <p id="pdp-cart-message" class="pdp-cart-message" role="status" aria-live="polite"></p>

                    <button type="button" id="pdp-fulfillment" class="pdp-delivery" aria-haspopup="dialog">
                        <span class="pdp-delivery-icon"><i class="fas fa-motorcycle" aria-hidden="true"></i></span>
                        <span class="pdp-delivery-copy">
                            <small id="pdp-mode">Delivery</small>
                            <strong id="pdp-location">Deliver to 42 Flavor Street</strong>
                            <span id="pdp-estimate">Estimated 25-35 min</span>
                        </span>
                        <span class="pdp-delivery-change">Change</span>
                    </button>
                </div>
            </div>
        </div>

        <section class="pdp-info-section">
            <div class="pdp-info-heading">
                <span>Explore Every Detail</span>
                <h2>Still Not Sure?</h2>
                <p>Check the kitchen, product information, FAQs, or ask a menu question.</p>
            </div>

            <div class="pdp-tabs" role="tablist" aria-label="Product information">
                <button type="button" class="pdp-tab active" role="tab" aria-selected="true" data-tab="videos"><i class="fas fa-play-circle" aria-hidden="true"></i>Kitchen Videos</button>
                <button type="button" class="pdp-tab" role="tab" aria-selected="false" data-tab="reviews"><i class="fas fa-star" aria-hidden="true"></i>Reviews</button>
                <button type="button" class="pdp-tab" role="tab" aria-selected="false" data-tab="details"><i class="fas fa-list" aria-hidden="true"></i>Details</button>
                <button type="button" class="pdp-tab" role="tab" aria-selected="false" data-tab="faqs"><i class="fas fa-circle-question" aria-hidden="true"></i>FAQs</button>
                <button type="button" class="pdp-tab" role="tab" aria-selected="false" data-tab="questions"><i class="fas fa-comment" aria-hidden="true"></i>Questions</button>
            </div>

            <div class="pdp-panel-wrap">
                <div class="pdp-panel active" id="pdp-panel-videos">
                    <h3>From preparation to the plate</h3>
                    <div class="pdp-video-grid">
                        <button type="button" class="pdp-video-card" data-title="Fresh preparation" data-desc="Made and finished fresh to order."><span><i class="fas fa-play" aria-hidden="true"></i></span><strong>Fresh Preparation</strong></button>
                        <button type="button" class="pdp-video-card" data-title="Serving details" data-desc="Choose a size and crust to suit your table."><span><i class="fas fa-play" aria-hidden="true"></i></span><strong>Serving Details</strong></button>
                        <button type="button" class="pdp-video-card" data-title="Finishing touch" data-desc="The kitchen completes each order before packing."><span><i class="fas fa-play" aria-hidden="true"></i></span><strong>Finishing Touch</strong></button>
                    </div>
                </div>

                <div class="pdp-panel" id="pdp-panel-reviews">
                    <h3>Customer feedback</h3>
                    <div class="pdp-reviews-empty"><i class="far fa-star" aria-hidden="true"></i><p>Verified customer reviews will appear after confirmed orders.</p></div>
                </div>

                <div class="pdp-panel" id="pdp-panel-details">
                    <h3>Product details</h3>
                    <dl class="pdp-details-list">
                        <div><dt>Category</dt><dd>{{ $product->category }}</dd></div>
                        <div><dt>Availability</dt><dd>{{ $product->stock_quantity > 0 ? 'In stock' : 'Unavailable' }}</dd></div>
                        <div><dt>Description</dt><dd>{{ $product->description }}</dd></div>
                        <div><dt>Allergens</dt><dd>Please confirm allergens with the kitchen before ordering.</dd></div>
                    </dl>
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

                <div class="pdp-panel" id="pdp-panel-questions">
                    <h3>Ask a menu question</h3>
                    <form id="pdp-question-form" class="pdp-question-form">
                        <label class="visually-hidden" for="pdp-question">Your question</label>
                        <input id="pdp-question" type="text" maxlength="240" required placeholder="Ask about ingredients, spice, or serving size">
                        <button type="submit" class="btn-red">Ask Kitchen</button>
                    </form>
                    <div id="pdp-question-result" class="pdp-question-result" aria-live="polite"></div>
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
                            <strong>${{ number_format($recommendation->price_cents / 100, 2) }}</strong>
                        </div>
                    </article>
                </div>
                @endforeach
            </div>
        </section>
        @endif
    </div>
</section>

<div id="pdp-fulfillment-modal" class="pdp-modal" role="dialog" aria-modal="true" aria-labelledby="pdp-modal-title">
    <div class="pdp-modal-card">
        <div class="d-flex justify-content-between align-items-center">
            <h2 id="pdp-modal-title" class="h5 mb-0">Delivery or Pickup</h2>
            <button type="button" id="pdp-modal-close" class="pdp-icon-button" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
        </div>
        <div class="pdp-mode-grid">
            <button type="button" class="pdp-mode active" data-mode="delivery"><i class="fas fa-motorcycle" aria-hidden="true"></i> Delivery</button>
            <button type="button" class="pdp-mode" data-mode="pickup"><i class="fas fa-store" aria-hidden="true"></i> Pickup</button>
        </div>
        <label id="pdp-address-label" for="pdp-address">Delivery address</label>
        <input id="pdp-address" type="text" value="42 Flavor Street, NY" maxlength="200">
        <button type="button" id="pdp-confirm-location" class="btn-red w-100 justify-content-center">Confirm</button>
    </div>
</div>

<div id="pdp-video-modal" class="pdp-modal" role="dialog" aria-modal="true" aria-labelledby="pdp-video-title">
    <div class="pdp-modal-card pdp-video-modal-card">
        <div class="d-flex justify-content-between align-items-start gap-3">
            <div><small>Kitchen preview</small><h2 id="pdp-video-title" class="h5"></h2><p id="pdp-video-desc"></p></div>
            <button type="button" id="pdp-video-close" class="pdp-icon-button" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/product-detail.js') }}"></script>
@endpush
