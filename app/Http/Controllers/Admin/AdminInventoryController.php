<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustInventoryRequest;
use App\Models\ProductVariant;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;

class AdminInventoryController extends Controller
{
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
