@extends('layouts.app')

@section('title', 'Saved Addresses | Chop Chop Naija')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="mb-4">
            <p class="text-uppercase text-danger fw-bold small mb-1">My account</p>
            <h1 class="h2 mb-1">Saved addresses</h1>
            <p class="text-secondary">Manage delivery details for your orders.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-5">
                <form method="POST" action="{{ route('account.addresses.store') }}" class="border p-4">
                    @csrf
                    <h2 class="h5 mb-3">Add an address</h2>
                    <div class="vstack gap-3">
                        <div><label class="form-label" for="recipient-name">Recipient name</label><input id="recipient-name" class="form-control" name="recipient_name" value="{{ old('recipient_name') }}" required maxlength="255"></div>
                        <div><label class="form-label" for="address-phone">Phone</label><input id="address-phone" class="form-control" name="phone" value="{{ old('phone') }}" required maxlength="40"></div>
                        <div><label class="form-label" for="address-line-1">Address</label><input id="address-line-1" class="form-control" name="address_line_1" value="{{ old('address_line_1') }}" required maxlength="255"></div>
                        <div><label class="form-label" for="address-line-2">Apartment, suite or landmark</label><input id="address-line-2" class="form-control" name="address_line_2" value="{{ old('address_line_2') }}" maxlength="255"></div>
                        <div class="row g-3">
                            <div class="col-sm-6"><label class="form-label" for="address-city">City</label><input id="address-city" class="form-control" name="city" value="{{ old('city') }}" required maxlength="120"></div>
                            <div class="col-sm-6"><label class="form-label" for="address-state">State</label><input id="address-state" class="form-control" name="state" value="{{ old('state') }}" required maxlength="120"></div>
                        </div>
                        <div><label class="form-label" for="postal-code">Postal code</label><input id="postal-code" class="form-control" name="postal_code" value="{{ old('postal_code') }}" maxlength="30"></div>
                        <div><label class="form-label" for="delivery-instructions">Delivery instructions</label><textarea id="delivery-instructions" class="form-control" name="delivery_instructions" maxlength="300" rows="2">{{ old('delivery_instructions') }}</textarea></div>
                        <label class="form-check"><input class="form-check-input" type="checkbox" name="is_default" value="1"><span class="form-check-label">Set as default</span></label>
                        <button class="btn btn-dark" type="submit">Save address</button>
                    </div>
                </form>
            </div>
            <div class="col-lg-7">
                <div class="vstack gap-3">
                    @forelse ($addresses as $address)
                        <article class="border p-4">
                            <div class="d-flex justify-content-between gap-3">
                                <div>
                                    <h2 class="h5 mb-1">{{ $address->recipient_name }} @if ($address->is_default)<span class="badge text-bg-light border">Default</span>@endif</h2>
                                    <p class="mb-1">{{ $address->address_line_1 }}@if ($address->address_line_2), {{ $address->address_line_2 }}@endif</p>
                                    <p class="text-secondary mb-1">{{ $address->city }}, {{ $address->state }} {{ $address->postal_code }}</p>
                                    <p class="text-secondary mb-0">{{ $address->phone }}</p>
                                </div>
                                <form method="POST" action="{{ route('account.addresses.destroy', $address) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Remove address for {{ $address->recipient_name }}">Remove</button>
                                </form>
                            </div>
                            <details class="mt-3">
                                <summary class="text-decoration-underline">Edit address</summary>
                                <form method="POST" action="{{ route('account.addresses.update', $address) }}" class="vstack gap-3 mt-3">
                                    @csrf
                                    @method('PATCH')
                                    <div><label class="form-label" for="edit-recipient-{{ $address->id }}">Recipient name</label><input id="edit-recipient-{{ $address->id }}" class="form-control" name="recipient_name" value="{{ $address->recipient_name }}" required maxlength="255"></div>
                                    <div><label class="form-label" for="edit-phone-{{ $address->id }}">Phone</label><input id="edit-phone-{{ $address->id }}" class="form-control" name="phone" value="{{ $address->phone }}" required maxlength="40"></div>
                                    <div><label class="form-label" for="edit-line-1-{{ $address->id }}">Address</label><input id="edit-line-1-{{ $address->id }}" class="form-control" name="address_line_1" value="{{ $address->address_line_1 }}" required maxlength="255"></div>
                                    <div><label class="form-label" for="edit-line-2-{{ $address->id }}">Apartment, suite or landmark</label><input id="edit-line-2-{{ $address->id }}" class="form-control" name="address_line_2" value="{{ $address->address_line_2 }}" maxlength="255"></div>
                                    <div class="row g-3">
                                        <div class="col-sm-6"><label class="form-label" for="edit-city-{{ $address->id }}">City</label><input id="edit-city-{{ $address->id }}" class="form-control" name="city" value="{{ $address->city }}" required maxlength="120"></div>
                                        <div class="col-sm-6"><label class="form-label" for="edit-state-{{ $address->id }}">State</label><input id="edit-state-{{ $address->id }}" class="form-control" name="state" value="{{ $address->state }}" required maxlength="120"></div>
                                    </div>
                                    <div><label class="form-label" for="edit-postal-{{ $address->id }}">Postal code</label><input id="edit-postal-{{ $address->id }}" class="form-control" name="postal_code" value="{{ $address->postal_code }}" maxlength="30"></div>
                                    <div><label class="form-label" for="edit-instructions-{{ $address->id }}">Delivery instructions</label><textarea id="edit-instructions-{{ $address->id }}" class="form-control" name="delivery_instructions" maxlength="300" rows="2">{{ $address->delivery_instructions }}</textarea></div>
                                    <label class="form-check"><input class="form-check-input" type="checkbox" name="is_default" value="1" @checked($address->is_default)><span class="form-check-label">Set as default</span></label>
                                    <button class="btn btn-dark align-self-start" type="submit">Save changes</button>
                                </form>
                            </details>
                        </article>
                    @empty
                        <p class="border p-4 text-secondary">You haven't saved an address yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
