<section class="admin-panel">
    <div class="admin-panel-header"><h2>Product details</h2></div>
    <div class="admin-panel-body">
        @if ($product?->variants?->isNotEmpty())
            <div class="admin-alert" role="status">Active variants determine the storefront price and stock. Edit variant prices below and adjust variant stock in Inventory.</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data">
            @csrf
            @if ($method !== 'POST')@method($method)@endif
            <div class="admin-form-grid">
                <div class="admin-field">
                    <label for="product_code">Product code</label>
                    <input id="product_code" name="product_code" value="{{ old('product_code', $product?->product_code) }}" maxlength="100" autocomplete="off">
                    <span class="text-secondary small">Optional unique code; use it to identify products in bulk imports.</span>
                    @error('product_code')<span class="admin-field-error">{{ $message }}</span>@enderror
                </div>
                <div class="admin-field">
                    <label for="name">Product name</label>
                    <input id="name" name="name" value="{{ old('name', $product?->name) }}" required maxlength="255">
                    @error('name')<span class="admin-field-error">{{ $message }}</span>@enderror
                </div>
                <div class="admin-field">
                    <label for="category">Category</label>
                    <input id="category" name="category" value="{{ old('category', $product?->category) }}" required maxlength="120">
                    @error('category')<span class="admin-field-error">{{ $message }}</span>@enderror
                </div>
                @if ($product === null || $product->variants->isEmpty())
                    <div class="admin-field">
                        <label for="price">Price (NGN)</label>
                        <input id="price" name="price" type="number" min="0.01" max="42949672.95" step="0.01" value="{{ old('price', $product ? number_format($product->price_cents / 100, 2, '.', '') : '') }}" required>
                        @error('price')<span class="admin-field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="admin-field">
                        <label for="stock_quantity">Stock quantity</label>
                        <input id="stock_quantity" name="stock_quantity" type="number" min="0" step="1" value="{{ old('stock_quantity', $product?->stock_quantity ?? 0) }}" required>
                        @error('stock_quantity')<span class="admin-field-error">{{ $message }}</span>@enderror
                    </div>
                @endif
                <div class="admin-field full">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" required maxlength="5000">{{ old('description', $product?->description) }}</textarea>
                    @error('description')<span class="admin-field-error">{{ $message }}</span>@enderror
                </div>
                <div class="admin-field full">
                    <label for="image">Product image</label>
                    @if ($product?->image_path)
                        <img src="{{ $product->imageUrl() }}" alt="Current image for {{ $product->name }}" width="120" height="120" class="admin-product-thumb">
                    @endif
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
                    <span class="text-secondary small">JPG, PNG, or WebP; maximum 5 MB.</span>
                    @error('image')<span class="admin-field-error">{{ $message }}</span>@enderror
                </div>
                <div class="admin-field full">
                    <label class="d-flex align-items-center gap-2" for="show_on_showcase">
                        <input id="show_on_showcase" name="show_on_showcase" type="checkbox" value="1" @checked(old('show_on_showcase', $product?->show_on_showcase ?? false)) style="width:auto;min-height:auto">
                        Feature this product in the Food Showcase
                    </label>
                </div>
                <div class="admin-field">
                    <label for="showcase_priority">Showcase priority</label>
                    <input id="showcase_priority" name="showcase_priority" type="number" min="1" max="9999" value="{{ old('showcase_priority', $product?->showcase_priority ?? 100) }}">
                </div>
                <div class="admin-field">
                    <label for="showcase_title">Showcase title</label>
                    <input id="showcase_title" name="showcase_title" maxlength="255" value="{{ old('showcase_title', $product?->showcase_title) }}" placeholder="Defaults to the product name">
                </div>
                <div class="admin-field full">
                    <label for="showcase_description">Showcase description</label>
                    <textarea id="showcase_description" name="showcase_description" maxlength="1000" rows="3">{{ old('showcase_description', $product?->showcase_description) }}</textarea>
                </div>
                <div class="admin-field full">
                    <label class="d-flex align-items-center gap-2" for="is_active">
                        <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $product?->is_active ?? true)) style="width:auto;min-height:auto">
                        Show this product on the storefront
                    </label>
                </div>
            </div>
            <div class="admin-form-actions">
                <a class="admin-button secondary" href="{{ route('admin.products.index') }}">Cancel</a>
                <button class="admin-button" type="submit">{{ $product ? 'Save changes' : 'Add product' }}</button>
            </div>
        </form>
    </div>
</section>