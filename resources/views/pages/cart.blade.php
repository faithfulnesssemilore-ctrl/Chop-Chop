@extends('layouts.app')

@section('title', 'Your Cart | Chop Chop Naija')

@section('content')
<section class="py-5 store-cart-page">
    <div class="container">
        <div class="mb-4">
            <span class="slbl">Your Order</span>
            <h1 class="stitle">Shopping <span>Cart</span></h1>
        </div>

        @if ($cartItems->isEmpty())
            <div class="border-top border-bottom py-5 text-center">
                <p class="sdesc mb-4">Your cart is empty.</p>
                <a class="btn-red" href="{{ route('home') }}#menu"><i class="fas fa-utensils" aria-hidden="true"></i>Browse the menu</a>
            </div>
        @else
            <div class="row g-5">
                <div class="col-lg-7">
                    @foreach ($cartItems as $item)
                            <article class="store-cart-item d-flex flex-column flex-sm-row gap-3 border-bottom py-4">
                            <img src="{{ $item->product->imageUrl() }}" alt="{{ $item->product->name }}" width="132" height="112" class="object-fit-cover rounded">
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between gap-3">
                                    <div>
                                        <span class="mcat">{{ $item->product->category }}</span>
                                        <h2 class="h5">{{ $item->product->name }}</h2>
                                        @if ($item->variant_label)
                                            <p class="small text-secondary mb-1">{{ $item->variant_label }}</p>
                                        @endif
                                    </div>
                                    <strong>₦{{ number_format($item->display_unit_price_cents * $item->quantity / 100, 2) }}</strong>
                                </div>
                                <p class="sdesc mb-3">{{ $item->product->description }}</p>
                                <div class="d-flex align-items-center gap-2">
                                    <form action="{{ route('cart.line-items.update', $item) }}" method="POST" class="d-flex align-items-center gap-2 flex-wrap">
                                        @csrf
                                        @method('PATCH')
                                        <label class="small" for="quantity-{{ $item->id }}">Qty</label>
                                        <input id="quantity-{{ $item->id }}" class="form-control form-control-sm" type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="20" required style="width: 76px">
                                        <label class="visually-hidden" for="instructions-{{ $item->id }}">Special instructions</label>
                                        <input id="instructions-{{ $item->id }}" class="form-control form-control-sm" type="text" name="special_instructions" value="{{ $item->special_instructions }}" maxlength="300" placeholder="Special instructions" style="width: min(100%, 220px)">
                                        <button class="btn btn-outline-dark btn-sm" type="submit">Update</button>
                                    </form>
                                    <form action="{{ route('cart.line-items.destroy', $item) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-link btn-sm text-danger" type="submit">Remove</button>
                                    </form>
                                </div>
                                @if ($item->special_instructions)
                                    <p class="small text-secondary mt-2 mb-0">Instructions: {{ $item->special_instructions }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="col-lg-5">
                    <div class="store-checkout-panel">
                        <h2 class="h4 mb-3">Checkout</h2>
                        <form action="{{ route('cart.promotion.apply') }}" method="POST" class="d-flex gap-2 mb-3">
                            @csrf
                            <label class="visually-hidden" for="promotion-code">Promotion code</label>
                            <input id="promotion-code" name="promotion_code" class="form-control" maxlength="50" value="{{ old('promotion_code', $promotionCode) }}" placeholder="Promotion code">
                            <button type="submit" class="btn btn-outline-dark">Apply</button>
                        </form>
                        @if ($promotionCode)
                            <form action="{{ route('cart.promotion.remove') }}" method="POST" class="mb-3">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-link btn-sm text-danger p-0">Remove {{ $promotionCode }}</button>
                            </form>
                        @endif
                        <div class="d-flex justify-content-between border-bottom pb-2 mb-2">
                            <span>Subtotal</span>
                            <strong>₦{{ number_format($cartTotalCents / 100, 2) }}</strong>
                        </div>
                        @if ($discountCents > 0)
                            <div class="d-flex justify-content-between border-bottom pb-2 mb-2 text-success">
                                <span>Discount</span>
                                <strong>-₦{{ number_format($discountCents / 100, 2) }}</strong>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between border-bottom pb-3 mb-4">
                            <span>Total</span>
                            <strong>₦{{ number_format($checkoutTotalCents / 100, 2) }}</strong>
                        </div>
                        @if ($paystackConfigured)
                            <p class="small text-secondary">Secure payment is processed by CHeckOut. Your order is confirmed after payment verification.</p>
                        @else
                            <p class="small text-danger" role="alert">Online payment setup is not complete yet. Checkout is temporarily unavailable.</p>
                        @endif
                        <form action="{{ route('checkout.store') }}" method="POST" class="vstack gap-3">
                            @csrf
                            <input type="hidden" name="idempotency_key" value="{{ $checkoutKey }}">
                            @if ($promotionCode)
                                <input type="hidden" name="promotion_code" value="{{ $promotionCode }}">
                            @endif
                            <div>
                                <label class="form-label" for="customer-name">Full name</label>
                                <input class="form-control" id="customer-name" name="customer_name" value="{{ old('customer_name', auth()->user()?->name) }}" autocomplete="name" required maxlength="255">
                            </div>
                            <div>
                                <label class="form-label" for="customer-email">Email</label>
                                <input class="form-control" id="customer-email" name="customer_email" type="email" value="{{ old('customer_email', auth()->user()?->email) }}" autocomplete="email" required maxlength="255">
                            </div>
                            <div>
                                <label class="form-label" for="customer-phone">Phone</label>
                                <input class="form-control" id="customer-phone" name="customer_phone" type="tel" value="{{ old('customer_phone') }}" autocomplete="tel" required maxlength="40">
                            </div>
                            <div>
                                <label class="form-label" for="delivery-address">Delivery address</label>
                                @if ($savedAddresses->isNotEmpty())
                                    <select class="form-select mb-2" id="saved-address" name="address_id">
                                        <option value="">Enter a delivery address</option>
                                        @foreach ($savedAddresses as $address)
                                            <option value="{{ $address->id }}" data-recipient="{{ $address->recipient_name }}" data-address="{{ implode(', ', array_filter([$address->address_line_1, $address->address_line_2, $address->city, $address->state, $address->postal_code, $address->delivery_instructions])) }}" data-phone="{{ $address->phone }}" @selected($address->is_default)>{{ $address->recipient_name }} · {{ $address->address_line_1 }}, {{ $address->city }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                <textarea class="form-control" id="delivery-address" name="delivery_address" rows="3" autocomplete="street-address" required maxlength="2000">{{ old('delivery_address') }}</textarea>
                            </div>
                            <button class="btn-red w-100 justify-content-center" type="submit" @disabled(! $paystackConfigured)>Continue to Paystack · ₦{{ number_format($checkoutTotalCents / 100, 2) }}</button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>
@if ($savedAddresses->isNotEmpty())
    @push('scripts')
        <script>
            document.getElementById('saved-address')?.addEventListener('change', function () {
                const option = this.selectedOptions[0];
                if (!this.value) return;
                document.getElementById('customer-name').value = option.dataset.recipient;
                document.getElementById('delivery-address').value = option.dataset.address;
                document.getElementById('customer-phone').value = option.dataset.phone;
            });

                const savedAddress = document.getElementById('saved-address');
                const defaultOption = savedAddress?.selectedOptions[0];
                if (savedAddress?.value && !document.getElementById('delivery-address').value.trim()) {
                    document.getElementById('customer-name').value = defaultOption.dataset.recipient;
                    document.getElementById('delivery-address').value = defaultOption.dataset.address;
                    document.getElementById('customer-phone').value = defaultOption.dataset.phone;
                }
        </script>
    @endpush
@endif
@endsection