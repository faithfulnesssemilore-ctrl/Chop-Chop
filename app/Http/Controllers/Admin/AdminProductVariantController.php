<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductVariantRequest;
use App\Http\Requests\Admin\UpdateProductVariantRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminProductVariantController extends Controller
{
    public function store(StoreProductVariantRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        $attributes = $this->normalizeAttributes($data['attributes']);

        $this->rejectDuplicateConfiguration($product, $attributes);

        DB::transaction(function () use ($product, $data, $attributes): void {
            if ($requestIsDefault = (bool) ($data['is_default'] ?? false)) {
                $product->variants()->update(['is_default' => false]);
            }

            $product->variants()->create([
                'sku' => $data['sku'],
                'title' => $data['title'],
                'attributes' => $attributes,
                'price_minor' => $data['price_minor'],
                'compare_at_price_minor' => $data['compare_at_price_minor'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'is_default' => $requestIsDefault,
            ]);
        });

        return back()->with('status', 'Product variant added.');
    }

    public function update(UpdateProductVariantRequest $request, ProductVariant $variant): RedirectResponse
    {
        $data = $request->validated();
        $attributes = $this->normalizeAttributes($data['attributes']);

        $this->rejectDuplicateConfiguration($variant->product, $attributes, $variant->id);

        DB::transaction(function () use ($variant, $data, $attributes): void {
            if ((bool) ($data['is_default'] ?? false)) {
                $variant->product->variants()->update(['is_default' => false]);
            }

            $variant->update([
                'sku' => $data['sku'],
                'title' => $data['title'],
                'attributes' => $attributes,
                'price_minor' => $data['price_minor'],
                'compare_at_price_minor' => $data['compare_at_price_minor'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? false),
                'is_default' => (bool) ($data['is_default'] ?? false),
            ]);
        });

        return back()->with('status', 'Product variant updated.');
    }

    /** @param array<string, mixed> $attributes */
    private function normalizeAttributes(array $attributes): array
    {
        $normalized = array_filter($attributes, fn ($value): bool => $value !== null && $value !== '');
        ksort($normalized);

        return $normalized;
    }

    /** @param array<string, mixed> $attributes */
    private function rejectDuplicateConfiguration(Product $product, array $attributes, ?int $exceptVariantId = null): void
    {
        $duplicate = $product->variants()
            ->when($exceptVariantId !== null, fn ($query) => $query->whereKeyNot($exceptVariantId))
            ->get()
            ->contains(function (ProductVariant $variant) use ($attributes): bool {
                $existing = $variant->attributes ?? [];
                ksort($existing);

                return $existing === $attributes;
            });

        if ($duplicate) {
            throw ValidationException::withMessages([
                'attributes' => 'A variant with this configuration already exists.',
            ]);
        }
    }
}
