<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductImageRequest;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\PublicStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AdminProductImageController extends Controller
{
    public function store(StoreProductImageRequest $request, Product $product, PublicStorageService $publicStorage): RedirectResponse
    {
        abort_unless(
            $publicStorage->persistentPublicDiskAvailable(),
            503,
            'Configure persistent public object storage before uploading product media in production.',
        );

        $data = $request->validated();

        if (! empty($data['variant_id'])) {
            $variant = ProductVariant::query()->findOrFail($data['variant_id']);
            if ($variant->product_id !== $product->id) {
                throw ValidationException::withMessages([
                    'variant_id' => 'The selected variant does not belong to this product.',
                ]);
            }
        }

        $mediaType = $data['media_type'];
        $file = $request->file('file');

        if ($mediaType === 'image' && ! $file->isValid()) {
            throw ValidationException::withMessages(['file' => 'The uploaded image is invalid.']);
        }

        $allowed = $mediaType === 'image'
            ? ['image/jpeg', 'image/png', 'image/webp']
            : ['video/mp4', 'video/webm', 'video/quicktime'];

        if (! in_array($file->getMimeType(), $allowed, true)) {
            throw ValidationException::withMessages([
                'file' => 'Unsupported '.$mediaType.' file type.',
            ]);
        }

        $directory = $mediaType === 'image' ? 'products' : 'products/videos';
        $path = $file->store($directory, 'public');

        $product->images()->create([
            'variant_id' => $data['variant_id'] ?? null,
            'media_type' => $mediaType,
            'path' => $path,
            'alt_text' => $data['alt_text'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        return back()->with('status', 'Product media uploaded.');
    }

    public function destroy(ProductImage $image): RedirectResponse
    {
        if (str_starts_with($image->path, 'products/')) {
            Storage::disk('public')->delete($image->path);
        }

        $image->delete();

        return back()->with('status', 'Product media removed.');
    }
}
