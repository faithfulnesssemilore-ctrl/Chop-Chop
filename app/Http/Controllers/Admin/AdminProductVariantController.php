<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductVariantRequest;
use App\Http\Requests\Admin\UpdateProductVariantRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Audit\AuditLogService;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminProductVariantController extends Controller
{
    public function store(StoreProductVariantRequest $request, Product $product, AuditLogService $audit, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validated();
        $attributes = $this->normalizeAttributes($data['attributes']);

        $this->rejectDuplicateConfiguration($product, $attributes);

        DB::transaction(function () use ($product, $data, $attributes, $request, $audit, $inventory): void {
            $hasActiveVariants = $product->variants()->where('is_active', true)->exists();

            if ($requestIsDefault = (bool) ($data['is_default'] ?? false)) {
                $product->variants()->update(['is_default' => false]);
            }

            $variant = $product->variants()->create([
                'sku' => $data['sku'],
                'title' => $data['title'],
                'attributes' => $attributes,
                'price_minor' => $this->moneyToMinorUnits((string) $data['price']),
                'compare_at_price_minor' => isset($data['compare_at_price'])
                    ? $this->moneyToMinorUnits((string) $data['compare_at_price'])
                    : null,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'is_default' => $requestIsDefault,
            ]);

            if ($variant->is_active && ! $hasActiveVariants) {
                $this->transferLegacyStock($product, $variant, $request->user()->id, $inventory);
            }

            $audit->record(
                $request->user(),
                'product_variant.created',
                $variant,
                null,
                [],
                $this->auditValues($variant),
                $request,
            );
        });

        return back()->with('status', 'Product variant added.');
    }

    public function update(UpdateProductVariantRequest $request, ProductVariant $variant, AuditLogService $audit, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validated();
        $attributes = $this->normalizeAttributes($data['attributes']);

        $this->rejectDuplicateConfiguration($variant->product, $attributes, $variant->id);

        DB::transaction(function () use ($variant, $data, $attributes, $request, $audit, $inventory): void {
            $beforeValues = $this->auditValues($variant);
            $wasActive = $variant->is_active;
            $hasOtherActiveVariants = $variant->product->variants()
                ->where('is_active', true)
                ->whereKeyNot($variant->id)
                ->exists();

            if ((bool) ($data['is_default'] ?? false)) {
                $variant->product->variants()->update(['is_default' => false]);
            }

            $variant->update([
                'sku' => $data['sku'],
                'title' => $data['title'],
                'attributes' => $attributes,
                'price_minor' => $this->moneyToMinorUnits((string) $data['price']),
                'compare_at_price_minor' => isset($data['compare_at_price'])
                    ? $this->moneyToMinorUnits((string) $data['compare_at_price'])
                    : null,
                'is_active' => (bool) ($data['is_active'] ?? false),
                'is_default' => (bool) ($data['is_default'] ?? false),
            ]);

            if (! $wasActive && $variant->is_active && ! $hasOtherActiveVariants) {
                $this->transferLegacyStock($variant->product, $variant, $request->user()->id, $inventory);
            }

            $audit->record(
                $request->user(),
                'product_variant.updated',
                $variant,
                null,
                $beforeValues,
                $this->auditValues($variant),
                $request,
            );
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

    private function moneyToMinorUnits(string $amount): int
    {
        $amount = trim($amount);
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');
        $fraction = str_pad(substr($fraction, 0, 2), 2, '0');

        return ((int) $whole * 100) + (int) $fraction;
    }

    private function transferLegacyStock(Product $product, ProductVariant $variant, int $actorId, InventoryService $inventory): void
    {
        $product->refresh();
        $legacyStock = $product->stock_quantity;
        $record = $variant->inventory()->first();

        if ($legacyStock < 1 || ($record !== null && ($record->quantity_on_hand > 0 || $record->reserved_quantity > 0))) {
            return;
        }

        $inventory->adjust(
            $variant->id,
            $legacyStock,
            'Initial stock transferred from product to first active variant',
            $actorId,
        );

        $product->update(['stock_quantity' => 0]);
    }

    /** @return array<string, mixed> */
    private function auditValues(ProductVariant $variant): array
    {
        return [
            'sku' => $variant->sku,
            'title' => $variant->title,
            'attributes' => $variant->attributes,
            'price_minor' => $variant->price_minor,
            'compare_at_price_minor' => $variant->compare_at_price_minor,
            'is_active' => $variant->is_active,
            'is_default' => $variant->is_default,
        ];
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
