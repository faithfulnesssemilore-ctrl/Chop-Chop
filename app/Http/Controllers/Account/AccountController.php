<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $user->loadCount(['orders', 'addresses', 'wishlistItems']);

        return view('pages.account-overview', [
            'user' => $user,
            'orderCount' => $user->orders_count,
            'addressCount' => $user->addresses_count,
            'wishlistCount' => $user->wishlist_items_count,
            'latestOrder' => $user->orders()->latest()->first(),
        ]);
    }

    public function settings(Request $request): View
    {
        return view('pages.account-settings', [
            'user' => $request->user(),
        ]);
    }
}
