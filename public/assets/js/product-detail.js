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
        variantId: activeVariant?.dataset.variantId || null
    };

    function formatMoney(cents) {
        return new Intl.NumberFormat('en-NG', {
            style: 'currency',
            currency: 'NGN'
        }).format(cents / 100);
    }

    function showGalleryMedia(button) {
        var image = document.getElementById('pdp-main-image');
        var video = document.getElementById('pdp-main-video');

        if (button.dataset.mediaType === 'video') {
            video.replaceChildren();
            var source = document.createElement('source');
            source.src = button.dataset.mediaUrl;
            source.type = button.dataset.mediaMime || 'video/mp4';
            video.appendChild(source);
            image.hidden = true;
            video.hidden = false;
            video.load();
            return;
        }

        video.pause();
        video.replaceChildren();
        video.hidden = true;
        image.src = button.dataset.mediaUrl;
        image.hidden = false;
    }

    function showGalleryForVariant(variantId) {
        var thumbnails = Array.from(document.querySelectorAll('.pdp-thumb'));
        var visibleThumbnails = thumbnails.filter(function (button) {
            var visible = !button.dataset.variantId || button.dataset.variantId === variantId;
            button.hidden = !visible;
            button.classList.remove('active');
            return visible;
        });
        var selectedThumbnail = visibleThumbnails.find(function (button) {
            return button.dataset.variantId === variantId;
        }) || visibleThumbnails[0];

        if (selectedThumbnail) {
            selectedThumbnail.classList.add('active');
            showGalleryMedia(selectedThumbnail);
        }
    }

    function recalculate() {
        var selectedVariant = document.querySelector('.variant-option.active');
        var unitPrice = selectedVariant
            ? parseInt(selectedVariant.dataset.priceMinor, 10)
            : basePrice;
        var total = unitPrice * state.quantity;
        document.getElementById('pdp-price').textContent = formatMoney(unitPrice);
        document.getElementById('pdp-total').textContent = formatMoney(total);

        var addButton = document.getElementById('pdp-add-cart');
        var availableQuantity = parseInt(selectedVariant?.dataset.stock || addButton?.dataset.stock || '0', 10);
        var stockLabel = document.getElementById('pdp-stock');
        var availabilityLabel = document.getElementById('pdp-availability');
        if (stockLabel) stockLabel.textContent = availableQuantity + ' available';
        if (availabilityLabel) availabilityLabel.textContent = availableQuantity > 0 ? 'In stock' : 'Unavailable';

        if (selectedVariant && addButton) {
            state.variantId = selectedVariant.dataset.variantId;
            addButton.dataset.stock = String(availableQuantity);
            state.quantity = Math.min(state.quantity, availableQuantity || 1);
            document.getElementById('pdp-qty').textContent = state.quantity;
            addButton.disabled = availableQuantity < 1;
        }
    }

    document.querySelectorAll('.variant-option').forEach(function (button) {
        button.addEventListener('click', function () {
            document.querySelectorAll('.variant-option').forEach(function (item) { item.classList.remove('active'); });
            button.classList.add('active');
            state.variantId = button.dataset.variantId;
            showGalleryForVariant(state.variantId);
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
            showGalleryMedia(button);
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
            document.querySelectorAll('.cart-count').forEach(function (cartCount) {
                cartCount.textContent = data.count;
                cartCount.closest('a')?.setAttribute('aria-label', 'Shopping cart, ' + data.count + ' ' + (data.count === 1 ? 'item' : 'items'));
            });
            message.textContent = 'Added to your order.';
            button.disabled = false;
        }).catch(function (error) {
            message.textContent = error.message;
            button.disabled = false;
        });
    });

    recalculate();
})();
