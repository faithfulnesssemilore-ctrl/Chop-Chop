(function () {
    'use strict';

    var basePrice = parseInt(document.getElementById('pdp-add-cart')?.dataset.basePrice || '0', 10);
    if (!basePrice) {
        var priceText = document.getElementById('pdp-price')?.textContent || '0';
        basePrice = Math.round(parseFloat(priceText.replace(/[^0-9.]/g, '')) * 100);
    }

    var activeVariant = document.querySelector('.variant-option.active');
    var state = {
        quantity: 1,
        size: 'medium',
        crust: 'hand-tossed',
        crustLabel: 'Classic Hand-Tossed',
        variantId: activeVariant?.dataset.variantId || null
    };

    function formatMoney(cents) {
        return '$' + (cents / 100).toFixed(2);
    }

    function recalculate() {
        var sizeButton = document.querySelector('.size-option.active');
        var crustButton = document.querySelector('.crust-option.active');
        var selectedVariant = document.querySelector('.variant-option.active');
        var sizeDelta = parseInt(sizeButton?.dataset.delta || '0', 10);
        var crustSurcharge = parseInt(crustButton?.dataset.surcharge || '0', 10);
        var unitPrice = selectedVariant
            ? parseInt(selectedVariant.dataset.priceMinor, 10)
            : Math.max(100, basePrice + sizeDelta + crustSurcharge);
        var total = unitPrice * state.quantity;
        document.getElementById('pdp-price').textContent = formatMoney(unitPrice);
        document.getElementById('pdp-total').textContent = formatMoney(total);

        var addButton = document.getElementById('pdp-add-cart');
        if (selectedVariant && addButton) {
            state.variantId = selectedVariant.dataset.variantId;
            addButton.dataset.stock = selectedVariant.dataset.stock || '0';
            state.quantity = Math.min(state.quantity, parseInt(addButton.dataset.stock, 10) || 1);
            document.getElementById('pdp-qty').textContent = state.quantity;
            addButton.disabled = parseInt(addButton.dataset.stock, 10) < 1;
        }
    }

    document.querySelectorAll('.variant-option').forEach(function (button) {
        button.addEventListener('click', function () {
            document.querySelectorAll('.variant-option').forEach(function (item) { item.classList.remove('active'); });
            button.classList.add('active');
            state.variantId = button.dataset.variantId;
            recalculate();
        });
    });

    document.querySelectorAll('.crust-option').forEach(function (button) {
        button.addEventListener('click', function () {
            document.querySelectorAll('.crust-option').forEach(function (item) { item.classList.remove('active'); });
            button.classList.add('active');
            state.crust = button.dataset.crust;
            state.crustLabel = button.querySelector('span').textContent;
            document.getElementById('pdp-crust-label').textContent = state.crustLabel;
            recalculate();
        });
    });

    document.querySelectorAll('.size-option').forEach(function (button) {
        button.addEventListener('click', function () {
            document.querySelectorAll('.size-option').forEach(function (item) { item.classList.remove('active'); });
            button.classList.add('active');
            state.size = button.dataset.size;
            document.getElementById('pdp-size-label').textContent = button.querySelector('span').textContent;
            recalculate();
        });
    });

    document.getElementById('pdp-minus')?.addEventListener('click', function () {
        state.quantity = Math.max(1, state.quantity - 1);
        document.getElementById('pdp-qty').textContent = state.quantity;
        recalculate();
    });

    document.getElementById('pdp-plus')?.addEventListener('click', function () {
        var button = document.getElementById('pdp-add-cart');
        var stock = parseInt(button?.dataset.stock || '0', 10);
        state.quantity = Math.min(20, stock || 20, state.quantity + 1);
        document.getElementById('pdp-qty').textContent = state.quantity;
        recalculate();
    });

    document.querySelectorAll('.pdp-thumb').forEach(function (button) {
        button.addEventListener('click', function () {
            document.querySelectorAll('.pdp-thumb').forEach(function (item) { item.classList.remove('active'); });
            button.classList.add('active');
            document.getElementById('pdp-main-image').src = button.dataset.image;
        });
    });

    document.querySelectorAll('.pdp-tab').forEach(function (button) {
        button.addEventListener('click', function () {
            document.querySelectorAll('.pdp-tab').forEach(function (item) {
                item.classList.remove('active');
                item.setAttribute('aria-selected', 'false');
            });
            document.querySelectorAll('.pdp-panel').forEach(function (panel) { panel.classList.remove('active'); });
            button.classList.add('active');
            button.setAttribute('aria-selected', 'true');
            document.getElementById('pdp-panel-' + button.dataset.tab)?.classList.add('active');
        });
    });

    document.querySelectorAll('.pdp-faq > button').forEach(function (button) {
        button.addEventListener('click', function () {
            var item = button.parentElement;
            item.classList.toggle('active');
            var icon = button.querySelector('i');
            icon.className = item.classList.contains('active') ? 'fas fa-minus' : 'fas fa-plus';
        });
    });

    document.getElementById('pdp-wishlist')?.addEventListener('click', function () {
        var button = this;
        if (button.dataset.canWishlist !== '1') {
            window.location.assign(button.dataset.loginUrl);
            return;
        }

        var wasWishlisted = button.dataset.wishlisted === '1';
        button.disabled = true;
        fetch(wasWishlisted ? button.dataset.wishlistDeleteUrl : button.dataset.wishlistAddUrl, {
            method: wasWishlisted ? 'DELETE' : 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: wasWishlisted ? undefined : JSON.stringify({ product_id: document.getElementById('pdp-add-cart').dataset.productId })
        }).then(function (response) {
            if (!response.ok) throw new Error('Unable to update your wishlist.');
            return response.json();
        }).then(function (data) {
            button.dataset.wishlisted = data.saved ? '1' : '0';
            button.setAttribute('aria-label', data.saved ? 'Remove from wishlist' : 'Save to wishlist');
            button.querySelector('i').className = (data.saved ? 'fas' : 'far') + ' fa-heart';
            button.classList.toggle('active', data.saved);
            button.disabled = false;
        }).catch(function () {
            button.disabled = false;
        });
    });

    document.getElementById('pdp-add-cart')?.addEventListener('click', function () {
        var button = this;
        var message = document.getElementById('pdp-cart-message');
        button.disabled = true;
        message.textContent = 'Adding to cart...';

        fetch(button.dataset.cartUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                product_slug: button.dataset.slug,
                variant_id: state.variantId,
                quantity: state.quantity,
                size: state.size,
                crust: state.crust,
                special_instructions: document.getElementById('special-instructions')?.value.trim() || null
            })
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok) {
                    throw new Error(data.errors?.quantity?.[0] || data.errors?.size?.[0] || data.errors?.crust?.[0] || data.message || 'Unable to add this item.');
                }
                return data;
            });
        }).then(function (data) {
            var cartCount = document.getElementById('cartCount');
            if (cartCount) {
                cartCount.textContent = data.count;
                cartCount.closest('a')?.setAttribute('aria-label', 'Shopping cart, ' + data.count + ' ' + (data.count === 1 ? 'item' : 'items'));
            }
            message.textContent = 'Added to your order.';
            button.disabled = false;
        }).catch(function (error) {
            message.textContent = error.message;
            button.disabled = false;
        });
    });

    var fulfillmentModal = document.getElementById('pdp-fulfillment-modal');
    document.getElementById('pdp-fulfillment')?.addEventListener('click', function () {
        fulfillmentModal.classList.add('active');
        document.body.style.overflow = 'hidden';
    });

    function closeFulfillment() {
        fulfillmentModal.classList.remove('active');
        document.body.style.overflow = '';
    }

    document.getElementById('pdp-modal-close')?.addEventListener('click', closeFulfillment);
    fulfillmentModal?.addEventListener('click', function (event) { if (event.target === fulfillmentModal) closeFulfillment(); });

    document.querySelectorAll('.pdp-mode').forEach(function (button) {
        button.addEventListener('click', function () {
            document.querySelectorAll('.pdp-mode').forEach(function (item) { item.classList.remove('active'); });
            button.classList.add('active');
            var address = document.getElementById('pdp-address');
            var label = document.getElementById('pdp-address-label');
            if (button.dataset.mode === 'pickup') {
                label.textContent = 'Pickup location';
                address.value = 'Chop Chop Naija Kitchen';
            } else {
                label.textContent = 'Delivery address';
                address.value = '42 Flavor Street, NY';
            }
        });
    });

    document.getElementById('pdp-confirm-location')?.addEventListener('click', function () {
        var modeButton = document.querySelector('.pdp-mode.active');
        var mode = modeButton?.dataset.mode || 'delivery';
        var address = document.getElementById('pdp-address').value.trim();
        document.getElementById('pdp-mode').textContent = mode === 'pickup' ? 'Pickup' : 'Delivery';
        document.getElementById('pdp-location').textContent = mode === 'pickup' ? (address || 'Chop Chop Naija Kitchen') : ('Deliver to ' + (address || '42 Flavor Street'));
        document.getElementById('pdp-estimate').textContent = mode === 'pickup' ? 'Ready in 15-20 min' : 'Estimated 25-35 min';
        closeFulfillment();
    });

    document.querySelectorAll('.pdp-video-card').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('pdp-video-title').textContent = button.dataset.title;
            document.getElementById('pdp-video-desc').textContent = button.dataset.desc;
            document.getElementById('pdp-video-modal').classList.add('active');
        });
    });

    document.getElementById('pdp-video-close')?.addEventListener('click', function () {
        document.getElementById('pdp-video-modal').classList.remove('active');
    });

    document.getElementById('pdp-question-form')?.addEventListener('submit', function (event) {
        event.preventDefault();
        var input = document.getElementById('pdp-question');
        var question = input.value.trim();
        if (!question) return;
        document.getElementById('pdp-question-result').textContent = 'Question received: "' + question + '". A kitchen response will require a connected support workflow.';
        input.value = '';
    });

    recalculate();
})();
