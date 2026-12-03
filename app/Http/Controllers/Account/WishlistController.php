<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeCustomer($request);

        return view('pages.account-wishlist', [
            'wishlistItems' => $request->user()->wishlistItems()->with('product')->latest('created_at')->paginate(12),
            'cartItemCount' => 0,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeCustomer($request);
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);
        $product = Product::query()
            ->whereKey($validated['product_id'])
            ->where('status', 'active')
            ->where('is_active', true)
            ->firstOrFail();

        $created = $request->user()->wishlistItems()->firstOrCreate(['product_id' => $product->id])->wasRecentlyCreated;

        if ($request->expectsJson()) {
            return response()->json(['saved' => true], $created ? 201 : 200);
        }

        return to_route('account.wishlist.index')->with('status', 'Product added to your wishlist.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $this->authorizeCustomer($request);
        $request->user()->wishlistItems()->where('product_id', $product->id)->delete();

        if ($request->expectsJson()) {
            return response()->json(['saved' => false]);
        }

        return to_route('account.wishlist.index')->with('status', 'Product removed from your wishlist.');
    }

    private function authorizeCustomer(Request $request): void
    {
        abort_unless($request->user()?->hasRole('customer'), 403);
    }
}
