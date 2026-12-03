<section class="admin-panel mt-4">
    <div class="admin-panel-header"><h2>Variants</h2></div>
    <div class="admin-panel-body">
        @forelse ($product->variants()->latest()->get() as $variant)
            <div class="border-bottom py-3">
                <div class="d-flex justify-content-between gap-3 flex-wrap">
                    <div>
                        <strong>{{ $variant->title }}</strong>
                        <div class="text-secondary small">{{ $variant->sku }} · ₦{{ number_format($variant->price_minor / 100, 2) }}</div>
                        <div class="text-secondary small">{{ json_encode($variant->attributes) }}</div>
                    </div>
                    <span class="admin-status {{ $variant->is_active ? '' : 'draft' }}">{{ $variant->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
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
            <div class="admin-field"><label for="variant-price">Price (minor units)</label><input id="variant-price" name="price_minor" type="number" min="1" required placeholder="229900"></div>
            <div class="admin-field"><label for="variant-compare-price">Compare-at price (minor units)</label><input id="variant-compare-price" name="compare_at_price_minor" type="number" min="1" placeholder="265000"></div>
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
