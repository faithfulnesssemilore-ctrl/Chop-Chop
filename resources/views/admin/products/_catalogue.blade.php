<section class="admin-panel mt-4">
    <div class="admin-panel-header"><h2>Variants</h2></div>
    <div class="admin-panel-body">
        @if ($errors->any())
            <div class="admin-alert" role="alert">{{ $errors->first() }}</div>
        @endif
        @forelse ($product->variants as $variant)
            <div class="border-bottom py-3">
                <div class="d-flex justify-content-between gap-3 flex-wrap">
                    <div>
                        <strong>{{ $variant->title }}</strong>
                        <div class="text-secondary small">{{ $variant->sku }} · ₦{{ number_format($variant->price_minor / 100, 2) }}</div>
                        <div class="text-secondary small">{{ number_format($variant->inventory?->available_quantity ?? 0) }} available · {{ json_encode($variant->attributes) }}</div>
                    </div>
                    <span class="admin-status {{ $variant->is_active ? '' : 'draft' }}">{{ $variant->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
                <form method="POST" action="{{ route('admin.variants.update', $variant) }}" class="admin-form-grid mt-3">
                    @csrf
                    @method('PATCH')
                    <div class="admin-field"><label for="variant-sku-{{ $variant->id }}">SKU</label><input id="variant-sku-{{ $variant->id }}" name="sku" value="{{ $variant->sku }}" required maxlength="100"></div>
                    <div class="admin-field"><label for="variant-title-{{ $variant->id }}">Title</label><input id="variant-title-{{ $variant->id }}" name="title" value="{{ $variant->title }}" required maxlength="255"></div>
                    <div class="admin-field"><label for="variant-size-{{ $variant->id }}">Size</label><input id="variant-size-{{ $variant->id }}" name="attributes[size]" value="{{ $variant->attributes['size'] ?? '' }}" maxlength="100"></div>
                    <div class="admin-field"><label for="variant-slices-{{ $variant->id }}">Slices</label><input id="variant-slices-{{ $variant->id }}" name="attributes[slices]" type="number" min="1" value="{{ $variant->attributes['slices'] ?? '' }}"></div>
                    <div class="admin-field"><label for="variant-crust-{{ $variant->id }}">Crust</label><input id="variant-crust-{{ $variant->id }}" name="attributes[crust]" value="{{ $variant->attributes['crust'] ?? '' }}" maxlength="100"></div>
                    <div class="admin-field"><label for="variant-price-{{ $variant->id }}">Price (NGN)</label><input id="variant-price-{{ $variant->id }}" name="price" type="number" min="0.01" max="42949672.95" step="0.01" value="{{ number_format($variant->price_minor / 100, 2, '.', '') }}" required></div>
                    <div class="admin-field"><label for="variant-compare-price-{{ $variant->id }}">Compare-at price (NGN)</label><input id="variant-compare-price-{{ $variant->id }}" name="compare_at_price" type="number" min="0.01" max="42949672.95" step="0.01" value="{{ $variant->compare_at_price_minor === null ? '' : number_format($variant->compare_at_price_minor / 100, 2, '.', '') }}"></div>
                    <div class="admin-field full">
                        <label class="d-flex align-items-center gap-2"><input name="is_active" type="checkbox" value="1" @checked($variant->is_active) style="width:auto;min-height:auto"> Active variant</label>
                        <label class="d-flex align-items-center gap-2 mt-2"><input name="is_default" type="checkbox" value="1" @checked($variant->is_default) style="width:auto;min-height:auto"> Default variant</label>
                    </div>
                    <div class="admin-form-actions full"><button class="admin-button secondary" type="submit">Save variant</button></div>
                </form>
            </div>
        @empty
            <p class="text-secondary mb-0">No variants have been added yet. Existing product stock and price remain available until variants are configured.</p>
        @endforelse

        <form method="POST" action="{{ route('admin.products.variants.store', $product) }}" class="admin-form-grid mt-4">
            @csrf
            <div class="admin-field"><label for="variant-sku">SKU</label><input id="variant-sku" name="sku" required maxlength="100" placeholder="PIZ-TRUF-MED"></div>
            <div class="admin-field"><label for="variant-title">Title</label><input id="variant-title" name="title" required maxlength="255" placeholder="Medium / Classic"></div>
            <div class="admin-field"><label for="variant-size">Size</label><input id="variant-size" name="attributes[size]" maxlength="100" placeholder="Medium"></div>
            <div class="admin-field"><label for="variant-slices">Slices</label><input id="variant-slices" name="attributes[slices]" type="number" min="1" placeholder="6"></div>
            <div class="admin-field"><label for="variant-crust">Crust</label><input id="variant-crust" name="attributes[crust]" maxlength="100" placeholder="Classic"></div>
            <div class="admin-field"><label for="variant-price">Price (NGN)</label><input id="variant-price" name="price" type="number" min="0.01" max="42949672.95" step="0.01" required placeholder="2299.00"></div>
            <div class="admin-field"><label for="variant-compare-price">Compare-at price (NGN)</label><input id="variant-compare-price" name="compare_at_price" type="number" min="0.01" max="42949672.95" step="0.01" placeholder="2650.00"></div>
            <div class="admin-field full">
                <label class="d-flex align-items-center gap-2"><input name="is_active" type="checkbox" value="1" checked style="width:auto;min-height:auto"> Active variant</label>
                <label class="d-flex align-items-center gap-2 mt-2"><input name="is_default" type="checkbox" value="1" style="width:auto;min-height:auto"> Default variant</label>
            </div>
            <div class="admin-form-actions full"><button class="admin-button" type="submit">Add variant</button></div>
        </form>
    </div>
</section>

<section class="admin-panel mt-4">
    <div class="admin-panel-header"><h2>Product media</h2></div>
    <div class="admin-panel-body">
        <div class="d-flex flex-wrap gap-3 mb-4">
            @forelse ($product->images()->orderBy('sort_order')->get() as $media)
                <div class="border p-2 rounded" style="width:180px">
                    @if ($media->media_type === 'image')
                        <img src="{{ $media->url() }}" alt="{{ $media->alt_text }}" class="w-100 rounded" style="height:120px;object-fit:cover">
                    @else
                        <div class="text-secondary text-center py-4"><i class="fa-solid fa-video"></i> Video</div>
                    @endif
                    <form method="POST" action="{{ route('admin.product-images.destroy', $media) }}" class="mt-2">
                        @csrf
                        @method('DELETE')
                        <button class="admin-button secondary w-100 justify-content-center" type="submit">Remove</button>
                    </form>
                </div>
            @empty
                <p class="text-secondary mb-0">No additional media has been added.</p>
            @endforelse
        </div>

        <form method="POST" action="{{ route('admin.products.images.store', $product) }}" enctype="multipart/form-data" class="admin-form-grid">
            @csrf
            <div class="admin-field"><label for="media-type">Media type</label><select id="media-type" name="media_type" required><option value="image">Image</option><option value="video">Video</option></select></div>
            <div class="admin-field"><label for="media-file">File</label><input id="media-file" name="file" type="file" required></div>
            <div class="admin-field"><label for="media-variant">Variant</label><select id="media-variant" name="variant_id"><option value="">Entire product</option>@foreach ($product->variants as $variant)<option value="{{ $variant->id }}">{{ $variant->title }}</option>@endforeach</select></div>
            <div class="admin-field"><label for="media-alt">Alt text</label><input id="media-alt" name="alt_text" maxlength="255"></div>
            <div class="admin-field"><label for="media-sort">Sort order</label><input id="media-sort" name="sort_order" type="number" min="0" value="0"></div>
            <div class="admin-form-actions full"><button class="admin-button" type="submit">Upload media</button></div>
        </form>
    </div>
</section>
