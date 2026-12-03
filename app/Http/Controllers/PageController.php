<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use App\Services\Catalog\ProductCatalogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class PageController extends Controller
{
    public function product(Request $request, string $slug, ProductCatalogService $catalog): View
    {
        $product = $catalog->getPublishedProductBySlug($slug);
        abort_if($product === null, 404);
        $defaultVariant = $product->variants->firstWhere('is_default', true) ?? $product->variants->first();

        $cart = Cart::query()
            ->where('session_id', $request->session()->getId())
            ->with('items')
            ->first();

        $recommendations = Product::query()
            ->where('status', 'active')
            ->where('is_active', true)
            ->whereKeyNot($product->id)
            ->where('category', $product->category)
            ->latest()
            ->limit(4)
            ->get();

        if ($recommendations->count() < 4) {
            $recommendations = $recommendations->merge(
                Product::query()
                    ->where('status', 'active')
                    ->where('is_active', true)
                    ->whereKeyNot([$product->id, ...$recommendations->modelKeys()])
                    ->latest()
                    ->limit(4 - $recommendations->count())
                    ->get()
            );
        }

        return view('pages.product', [
            'product' => $product,
            'defaultVariant' => $defaultVariant,
            'recommendations' => $recommendations,
            'cartItemCount' => $cart?->items->sum('quantity') ?? 0,
            'isWishlisted' => $request->user()?->wishlistItems()->where('product_id', $product->id)->exists() ?? false,
            'canUseWishlist' => $request->user()?->hasRole('customer') ?? false,
        ]);
    }

    public function index(Request $request, ProductCatalogService $catalog): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'min_price_minor' => ['nullable', 'integer', 'min:0'],
            'max_price_minor' => ['nullable', 'integer', 'min:0', 'gte:min_price_minor'],
            'sort' => ['nullable', 'string', 'in:newest,price_asc,price_desc,rating'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
        ]);

        $cart = Cart::query()
            ->where('session_id', $request->session()->getId())
            ->with('items')
            ->first();

        $categoryOptions = Product::query()
            ->where('status', 'active')
            ->where('is_active', true)
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->map(fn (string $category): array => [
                'name' => $category,
                'slug' => str($category)->slug()->toString(),
            ]);

        return view('pages.products-index', [
            'products' => $catalog->search($validated),
            'cartItemCount' => $cart?->items->sum('quantity') ?? 0,
            'searchQuery' => trim($validated['q'] ?? ''),
            'catalogFilters' => $validated,
            'categoryOptions' => $categoryOptions,
        ]);
    }

    public function home(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');
        $cart = Cart::query()
            ->where('session_id', $request->session()->getId())
            ->with('items')
            ->first();

        $products = Product::query()
            ->where('status', 'active')
            ->where('is_active', true);

        if ($search !== '') {
            $products->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return view('pages.home', [
            'products' => $products
                ->orderBy('category')
                ->orderBy('name')
                ->get(),
            'cartItemCount' => $cart?->items->sum('quantity') ?? 0,
            'searchQuery' => $search,
        ]);
    }
}
