@extends('layouts.app')

@section('title', 'Menu | Chop Chop Naija')

@section('content')
<section class="store-catalog catalog-page">
    <div class="container">
        <header class="catalog-hero">
            <div class="catalog-hero-copy" data-aos="fade-up">
                <p class="store-eyebrow">THE CHOP CHOP NAIJA MENU</p>
                <h1>Come hungry.<br><span>Leave happy.</span></h1>
                <p>Find Nigerian-inspired favourites, familiar classics and something new to enjoy.</p>
                <div class="catalog-hero-actions">
                    <span class="catalog-count"><i class="fas fa-utensils" aria-hidden="true"></i>{{ number_format($products->total()) }} dishes to explore</span>
                    <button type="button" class="catalog-search-trigger" id="catalogSearchBtn"><i class="fas fa-search" aria-hidden="true"></i><span>Search dishes</span></button>
                </div>
            </div>
            <div class="catalog-hero-visual" aria-hidden="true">
                <img src="{{ asset('assets/images/banner-img.jpg') }}" alt="" fetchpriority="high">
                <span>Made for your cravings</span>
            </div>
        </header>

        <form id="catalog-filter-form" method="GET" action="{{ route('products.index') }}" class="catalog-filter-panel" role="search" data-aos="fade-up">
            <div class="catalog-filter-heading">
                <div>
                    <p class="store-eyebrow">MAKE IT YOURS</p>
                    <h2>Find your next plate</h2>
                </div>
                <span>Filter the menu</span>
            </div>
            <div class="row g-3 align-items-end catalog-filters">
            <div class="col-12 col-md-4">
                <label for="catalog-search" class="form-label">Search menu</label>
                <input id="catalog-search" class="form-control" type="search" name="q" value="{{ $catalogFilters['q'] ?? '' }}" maxlength="100" placeholder="Dish, ingredient or category">
            </div>
            <div class="col-12 col-sm-6 col-md-2">
                <label for="catalog-category" class="form-label">Category</label>
                <select id="catalog-category" class="form-select" name="category">
                    <option value="">All categories</option>
                    @foreach ($categoryOptions as $category)
                        <option value="{{ $category['slug'] }}" @selected(($catalogFilters['category'] ?? '') === $category['slug'])>{{ $category['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-sm-3 col-md-1">
                <label for="catalog-min" class="form-label">Min ₦</label>
                <input id="catalog-min" class="form-control" type="number" min="0" step="0.01" value="{{ isset($catalogFilters['min_price_minor']) ? number_format($catalogFilters['min_price_minor'] / 100, 2, '.', '') : '' }}" aria-label="Minimum price in naira">
                <input id="catalog-min-minor" type="hidden" name="min_price_minor" value="{{ $catalogFilters['min_price_minor'] ?? '' }}">
            </div>
            <div class="col-6 col-sm-3 col-md-1">
                <label for="catalog-max" class="form-label">Max ₦</label>
                <input id="catalog-max" class="form-control" type="number" min="0" step="0.01" value="{{ isset($catalogFilters['max_price_minor']) ? number_format($catalogFilters['max_price_minor'] / 100, 2, '.', '') : '' }}" aria-label="Maximum price in naira">
                <input id="catalog-max-minor" type="hidden" name="max_price_minor" value="{{ $catalogFilters['max_price_minor'] ?? '' }}">
            </div>
            <div class="col-12 col-sm-6 col-md-2">
                <label for="catalog-sort" class="form-label">Sort by</label>
                <select id="catalog-sort" class="form-select" name="sort">
                    <option value="newest" @selected(($catalogFilters['sort'] ?? 'newest') === 'newest')>Newest</option>
                    <option value="price_asc" @selected(($catalogFilters['sort'] ?? '') === 'price_asc')>Price: low to high</option>
                    <option value="price_desc" @selected(($catalogFilters['sort'] ?? '') === 'price_desc')>Price: high to low</option>
                    <option value="rating" @selected(($catalogFilters['sort'] ?? '') === 'rating')>Top rated</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-2">
                <label for="catalog-per-page" class="form-label">Per page</label>
                <select id="catalog-per-page" class="form-select" name="per_page">
                    @foreach ([12, 24, 48] as $pageSize)
                        <option value="{{ $pageSize }}" @selected((int) ($catalogFilters['per_page'] ?? 12) === $pageSize)>{{ $pageSize }} items</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 d-flex gap-2 catalog-filter-actions">
                <button class="store-button store-button-primary" type="submit">Apply filters</button>
                <a class="store-button store-button-quiet" href="{{ route('products.index') }}">Clear</a>
            </div>
            </div>
        </form>

        <div class="catalog-results-heading" aria-live="polite">
            <h2>{{ ($catalogFilters['q'] ?? '') !== '' ? 'Search results' : 'On the menu' }}</h2>
            <span>{{ number_format($products->total()) }} {{ \Illuminate\Support\Str::plural('dish', $products->total()) }}</span>
        </div>

        <div class="store-product-grid catalog-product-grid">
            @forelse ($products as $product)
                @php
                    $minimumVariant = $product->variants->first();
                    $priceMinor = $minimumVariant?->price_minor ?? $product->price_cents;
                    $availableQuantity = $product->variants->isNotEmpty()
                        ? $product->variants->sum(fn ($variant) => $variant->inventory?->available_quantity ?? 0)
                        : $product->stock_quantity;
                @endphp
                <article class="store-product-card catalog-product-card" data-aos="fade-up" data-aos-delay="{{ min($loop->index * 45, 270) }}">
                    <a href="{{ route('products.show', ['slug' => $product->slug]) }}" class="catalog-product-link">
                        <span class="store-product-image"><img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" decoding="async"></span>
                        <div class="catalog-product-copy">
                            <span class="catalog-product-category">{{ $product->category }}</span>
                            <h3>{{ $product->name }}</h3>
                            <p>{{ $product->description }}</p>
                        </div>
                    </a>
                    <div class="store-product-meta">
                        <strong>₦{{ number_format($priceMinor / 100, 2) }}</strong>
                        <span class="catalog-stock"><i class="fas fa-circle" aria-hidden="true"></i>{{ $availableQuantity }} available</span>
                    </div>
                    <a href="{{ route('products.show', ['slug' => $product->slug]) }}" class="catalog-product-cta">View dish <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                </article>
            @empty
                <div class="catalog-empty">
                    <span class="catalog-empty-icon"><i class="fas fa-bowl-food" aria-hidden="true"></i></span>
                    <h3>No dishes found</h3>
                    <p>Try a different search or clear the filters to see the full menu.</p>
                    <a class="store-button store-button-primary" href="{{ route('products.index') }}">Show all dishes</a>
                </div>
            @endforelse
        </div>

        @if ($products->hasPages())
            <nav class="catalog-pagination" aria-label="Product pages">{{ $products->links('pagination::bootstrap-5') }}</nav>
        @endif
    </div>
</section>
@endsection
