@extends('layouts.admin')

@section('title', 'Products')
@section('breadcrumb', 'Products')

@section('content')
<section class="admin-heading">
    <div>
        <p class="admin-eyebrow">Store catalog</p>
        <h1>Products</h1>
        <p class="admin-subtitle">Manage the products shown on your storefront.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="admin-button secondary" href="{{ route('admin.products.import') }}"><i class="fa-solid fa-file-import" aria-hidden="true"></i> Bulk import</a>
        <a class="admin-button" href="{{ route('admin.products.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add product</a>
    </div>
</section>

<section class="admin-panel">
    <div class="admin-panel-header">
        <h2>{{ number_format($products->total()) }} catalog items</h2>
        <form class="admin-search" method="GET" action="{{ route('admin.products.index') }}">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search products" aria-label="Search products">
            <select name="status" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="draft" @selected(request('status') === 'draft')>Draft</option>
            </select>
            <button class="admin-button secondary" type="submit">Filter</button>
        </form>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            <span class="d-inline-flex align-items-center gap-2"><img class="admin-product-thumb" src="{{ $product->imageUrl() }}" alt=""><span><strong>{{ $product->name }}</strong>@if ($product->product_code)<small class="d-block text-secondary">{{ $product->product_code }}</small>@endif</span></span>
                        </td>
                        <td>{{ $product->category }}</td>
                        @if ($product->variants->isNotEmpty())
                            <td>From ₦{{ number_format($product->variants->min('price_minor') / 100, 2) }}</td>
                            <td>{{ number_format($product->variants->sum(fn ($variant) => $variant->inventory?->available_quantity ?? 0)) }} units across {{ $product->variants->count() }} variants</td>
                        @else
                            <td>₦{{ number_format($product->price_cents / 100, 2) }}</td>
                            <td>{{ number_format($product->stock_quantity) }} units</td>
                        @endif
                        <td><span class="admin-status {{ $product->is_active ? '' : 'draft' }}">{{ $product->is_active ? 'Active' : 'Draft' }}</span></td>
                        <td><a class="admin-button secondary" href="{{ route('admin.products.edit', $product) }}" aria-label="Edit {{ $product->name }}"><i class="fa-solid fa-pen" aria-hidden="true"></i> Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-5 text-secondary">No matching products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($products->hasPages())<div class="p-3">{{ $products->links() }}</div>@endif
</section>
@endsection