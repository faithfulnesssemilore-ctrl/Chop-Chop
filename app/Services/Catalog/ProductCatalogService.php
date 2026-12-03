<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ProductCatalogService
{
    /** @param array<string, mixed> $filters */
    public function search(array $filters): LengthAwarePaginator
    {
        $query = Product::query()
            ->where('status', 'active')
            ->where('is_active', true)
            ->with(['variants' => fn ($variantQuery) => $variantQuery
                ->where('is_active', true)
                ->with('inventory')
                ->orderBy('price_minor')
                ->orderBy('id'),
                'images' => fn ($imageQuery) => $imageQuery->orderBy('sort_order'),
                'categories',
            ]);

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery->where('name', 'like', '%'.$search.'%')
                    ->orWhere('category', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhereHas('variants', function (Builder $variantQuery) use ($search): void {
                        $variantQuery->where('is_active', true)
                            ->where(function (Builder $variantFields) use ($search): void {
                                $variantFields->where('title', 'like', '%'.$search.'%')
                                    ->orWhere('sku', 'like', '%'.$search.'%');
                            });
                    });
            });
        }

        $categorySlug = trim((string) ($filters['category'] ?? ''));
        if ($categorySlug !== '') {
            $categoryNames = Category::query()
                ->where('slug', $categorySlug)
                ->where('is_active', true)
                ->pluck('name')
                ->all();
            $categoryNames = array_merge(
                $categoryNames,
                Product::query()
                    ->where('status', 'active')
                    ->where('is_active', true)
                    ->distinct()
                    ->pluck('category')
                    ->filter(fn (string $name): bool => Str::slug($name) === $categorySlug)
                    ->all(),
            );

            $query->where(function (Builder $categoryQuery) use ($categorySlug, $categoryNames): void {
                $categoryQuery->whereHas('categories', fn (Builder $relation) => $relation->where('slug', $categorySlug));

                foreach ($categoryNames as $categoryName) {
                    $categoryQuery->orWhere('category', $categoryName);
                }

                if ($categoryNames === []) {
                    $categoryQuery->orWhereRaw('LOWER(category) = ?', [strtolower(str_replace('-', ' ', $categorySlug))]);
                }
            });
        }

        $minimum = $filters['min_price_minor'] ?? null;
        $maximum = $filters['max_price_minor'] ?? null;

        if ($minimum !== null || $maximum !== null) {
            $query->whereHas('variants', function (Builder $variantQuery) use ($minimum, $maximum): void {
                $variantQuery->where('is_active', true);

                if ($minimum !== null) {
                    $variantQuery->where('price_minor', '>=', (int) $minimum);
                }

                if ($maximum !== null) {
                    $variantQuery->where('price_minor', '<=', (int) $maximum);
                }
            });
        }

        $priceSubquery = ProductVariant::query()
            ->select('price_minor')
            ->whereColumn('product_variants.product_id', 'products.id')
            ->where('is_active', true)
            ->orderBy('price_minor')
            ->limit(1);

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy($priceSubquery)->orderByDesc('products.id'),
            'price_desc' => $query->orderByDesc($priceSubquery)->orderByDesc('products.id'),
            'rating' => $query->orderByDesc('average_rating')->orderByDesc('review_count')->orderByDesc('products.id'),
            default => $query->orderByDesc('created_at')->orderByDesc('products.id'),
        };

        return $query->paginate((int) ($filters['per_page'] ?? 12), ['*'], 'page', (int) ($filters['page'] ?? 1))
            ->withQueryString();
    }

    public function getPublishedProductBySlug(string $slug): ?Product
    {
        return Product::query()
            ->where('slug', $slug)
            ->where('status', 'active')
            ->where('is_active', true)
            ->with([
                'variants' => fn ($query) => $query->where('is_active', true)->with('inventory')->orderByDesc('is_default')->orderBy('id'),
                'images' => fn ($query) => $query->orderBy('sort_order'),
                'categories',
            ])
            ->first();
    }
}
