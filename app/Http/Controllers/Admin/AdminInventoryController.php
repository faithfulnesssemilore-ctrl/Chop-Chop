<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustInventoryRequest;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminInventoryController extends Controller
{
    public function index(): View
    {
        $inventory = Inventory::query()
            ->with('variant.product')
            ->orderByRaw('(quantity_on_hand - reserved_quantity) asc')
            ->paginate(30);
        $movements = InventoryMovement::query()
            ->with(['variant.product', 'actor'])
            ->latest('id')
            ->limit(20)
            ->get();

        return view('admin.inventory.index', compact('inventory', 'movements'));
    }

    public function adjust(AdjustInventoryRequest $request, ProductVariant $variant, InventoryService $inventory): RedirectResponse
    {
        $validated = $request->validated();

        $inventory->adjust(
            $variant->id,
            (int) $validated['quantity_delta'],
            $validated['reason'],
            $request->user()->id,
        );

        return back()->with('status', 'Inventory adjusted.');
    }
}
