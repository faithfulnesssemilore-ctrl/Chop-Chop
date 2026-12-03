<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()->orders()
            ->with(['items', 'payment'])
            ->latest()
            ->paginate(12);

        return view('pages.account-orders', [
            'orders' => $orders,
            'cartItemCount' => 0,
        ]);
    }
}
