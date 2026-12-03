@extends('layouts.app')

@section('title', 'Menu | Chop Chop Naija')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="mb-4">
            <p class="text-uppercase text-danger fw-bold small mb-1">Our menu</p>
            <h1 class="h2 mb-1">Find your next favorite</h1>
            <p class="text-secondary mb-0">{{ number_format($products->total()) }} available products</p>
        </div>

        <form method="GET" action="{{ route('products.index') }}" class="row g-3 align-items-end border-bottom pb-4 mb-4">
            <div class="col-12 col-md-4">
                <label for="catalog-search" class="form-label">Search menu</label>
                <input id="catalog-search" class="form-control" type="search" name="q" value="{{ $catalogFilters['q'] ?? '' }}" maxlength="100" placeholder="Name, description or SKU">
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
                <label for="catalog-min" class="form-label">Min</label>
                <input id="catalog-min" class="form-control" type="number" name="min_price_minor" min="0" value="{{ $catalogFilters['min_price_minor'] ?? '' }}" aria-label="Minimum price in minor units">
            </div>
            <div class="col-6 col-sm-3 col-md-1">
                <label for="catalog-max" class="form-label">Max</label>
                <input id="catalog-max" class="form-control" type="number" name="max_price_minor" min="0" value="{{ $catalogFilters['max_price_minor'] ?? '' }}" aria-label="Maximum price in minor units">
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
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-dark" type="submit">Apply filters</button>
                <a class="btn btn-outline-secondary" href="{{ route('products.index') }}">Clear</a>
            </div>
        </form>

        <div class="row g-4">
            @forelse ($products as $product)
                @php
                    $minimumVariant = $product->variants->first();
                    $priceMinor = $minimumVariant?->price_minor ?? $product->price_cents;
                    $availableQuantity = $product->variants->isNotEmpty()
                        ? $product->variants->sum(fn ($variant) => $variant->inventory?->available_quantity ?? 0)
                        : $product->stock_quantity;
                @endphp
                <div class="col-12 col-sm-6 col-lg-4">
                    <article class="h-100 border p-3">
                        <a href="{{ route('products.show', ['slug' => $product->slug]) }}" class="text-decoration-none text-dark">
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-100 object-fit-cover rounded" style="height: 230px">
                            <p class="text-uppercase small text-danger fw-bold mt-3 mb-1">{{ $product->category }}</p>
                            <h2 class="h5">{{ $product->name }}</h2>
                        </a>
                        <p class="text-secondary">{{ $product->description }}</p>
                        <div class="d-flex justify-content-between align-items-center gap-3">
                            <strong>${{ number_format($priceMinor / 100, 2) }}</strong>
                            <span class="small text-secondary">{{ $availableQuantity }} available</span>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <p class="border p-4 text-secondary">No products match these filters.</p>
                </div>
            @endforelse
        </div>

        @if ($products->hasPages())
            <nav class="mt-4" aria-label="Product pages">{{ $products->links('pagination::bootstrap-5') }}</nav>
        @endif
    </div>
</section>
@endsection
