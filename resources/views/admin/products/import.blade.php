@extends('layouts.admin')

@section('title', 'Bulk product import')
@section('breadcrumb', 'Products / Bulk import')

@section('content')
<section class="admin-heading">
    <div>
        <p class="admin-eyebrow">Store catalog</p>
        <h1>Bulk product import</h1>
        <p class="admin-subtitle">Add products and their image galleries from CSV files and a ZIP archive.</p>
    </div>
    <a class="admin-button secondary" href="{{ route('admin.products.index') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to products</a>
</section>

@unless ($persistentStorageAvailable)
    <div class="admin-alert" role="alert">Persistent public object storage is not configured. You can preview this import, but production imports are disabled so uploaded images cannot be lost on redeploy.</div>
@endunless

<section class="admin-panel">
    <div class="admin-panel-header">
        <h2>Import files</h2>
        <div class="d-flex flex-wrap gap-2">
            <a class="admin-button secondary" href="{{ route('admin.products.import.products-template') }}"><i class="fa-solid fa-download" aria-hidden="true"></i> Products CSV</a>
            <a class="admin-button secondary" href="{{ route('admin.products.import.images-template') }}"><i class="fa-solid fa-download" aria-hidden="true"></i> Images CSV</a>
        </div>
    </div>
    <div class="admin-panel-body">
        <p class="text-secondary mb-3">Use a unique product code for each product. This import handles one price and stock value per product; add variants separately after import. Products import as drafts unless <code>is_active</code> is set to <code>1</code>. Image files must be JPG, PNG, or WebP, stored at the ZIP root, and match the filenames in images.csv.</p>

        <form id="bulk-product-import-form"
              data-preview-url="{{ route('admin.products.import.preview') }}"
              data-import-url="{{ route('admin.products.import.store') }}"
              data-storage-ready="{{ $persistentStorageAvailable ? '1' : '0' }}">
            @csrf
            <div class="admin-form-grid">
                <div class="admin-field">
                    <label for="products_csv">Products CSV</label>
                    <input id="products_csv" name="products_csv" type="file" accept=".csv,text/csv" required>
                    <span class="text-secondary small">Columns: product_code, name, category, description, price_ngn, stock_quantity, is_active. Maximum 2 MB.</span>
                </div>
                <div class="admin-field">
                    <label for="images_csv">Images CSV</label>
                    <input id="images_csv" name="images_csv" type="file" accept=".csv,text/csv" required>
                    <span class="text-secondary small">Columns: product_code, filename, alt_text, sort_order. Maximum 2 MB.</span>
                </div>
                <div class="admin-field full">
                    <label for="images_zip">Image ZIP</label>
                    <input id="images_zip" name="images_zip" type="file" accept=".zip,application/zip" required>
                    <span class="text-secondary small">Maximum 40 MB compressed; each image may be up to 5 MB and 20 megapixels. GIF and SVG are not accepted.</span>
                </div>
            </div>

            <div class="admin-form-actions">
                <button class="admin-button" id="preview-bulk-import" type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Validate and preview</button>
                <button class="admin-button" id="confirm-bulk-import" type="button" hidden @disabled(! $persistentStorageAvailable)><i class="fa-solid fa-file-import" aria-hidden="true"></i> Confirm import</button>
            </div>
        </form>

        <div id="bulk-import-status" class="mt-3" role="status" aria-live="polite"></div>
        <section id="bulk-import-preview" class="mt-4" aria-labelledby="bulk-import-preview-title" hidden>
            <h2 id="bulk-import-preview-title">Import preview</h2>
            <p id="bulk-import-summary" class="text-secondary"></p>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Product code</th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Images</th></tr></thead>
                    <tbody id="bulk-import-preview-rows"></tbody>
                </table>
            </div>
        </section>
    </div>
</section>

<script src="{{ asset('assets/js/bulk-product-import.js') }}?v={{ md5_file(public_path('assets/js/bulk-product-import.js')) }}" defer></script>
@endsection