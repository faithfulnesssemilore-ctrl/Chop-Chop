<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Services\Customer\AddressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeCustomer($request);

        return view('pages.account-addresses', [
            'addresses' => $request->user()->addresses()->latest()->get(),
            'cartItemCount' => 0,
        ]);
    }

    public function store(Request $request, AddressService $addresses): RedirectResponse
    {
        $this->authorizeCustomer($request);
        $addresses->save($request->user(), $this->validatedAddress($request));

        return to_route('account.addresses.index')->with('status', 'Address saved.');
    }

    public function update(Request $request, Address $address, AddressService $addresses): RedirectResponse
    {
        $this->authorizeCustomer($request);
        $address = $request->user()->addresses()->whereKey($address->id)->firstOrFail();
        $addresses->save($request->user(), $this->validatedAddress($request), $address);

        return to_route('account.addresses.index')->with('status', 'Address updated.');
    }

    public function destroy(Request $request, Address $address, AddressService $addresses): RedirectResponse
    {
        $this->authorizeCustomer($request);
        $address = $request->user()->addresses()->whereKey($address->id)->firstOrFail();
        $addresses->delete($request->user(), $address);

        return to_route('account.addresses.index')->with('status', 'Address removed.');
    }

    /** @return array<string, mixed> */
    private function validatedAddress(Request $request): array
    {
        return $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'delivery_instructions' => ['nullable', 'string', 'max:300'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
    }

    private function authorizeCustomer(Request $request): void
    {
        abort_unless($request->user()?->hasRole('customer'), 403);
    }
}
