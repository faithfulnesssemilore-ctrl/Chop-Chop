<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\NotificationController as AccountNotificationController;
use App\Http\Controllers\Account\OrderController as AccountOrderController;
use App\Http\Controllers\Account\WishlistController;
use App\Http\Controllers\Admin\AdminAuditLogController;
use App\Http\Controllers\Admin\AdminInventoryController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminProductImageController;
use App\Http\Controllers\Admin\AdminProductVariantController;
use App\Http\Controllers\Admin\AdminPromotionController;
use App\Http\Controllers\Admin\AdminReservationController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\BulkProductImportController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SecurityEventController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Payments\PaystackController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReservationController;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/products', [PageController::class, 'index'])->name('products.index');
Route::get('/products/{slug}', [PageController::class, 'product'])->name('products.show');
Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
Route::post('/cart/items', [CartController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('cart.items.store');
Route::patch('/cart/items/{product:slug}', [CartController::class, 'update'])->name('cart.items.update');
Route::delete('/cart/items/{product:slug}', [CartController::class, 'destroy'])->name('cart.items.destroy');
Route::patch('/cart/line-items/{cartItem}', [CartController::class, 'updateLineItem'])->name('cart.line-items.update');
Route::delete('/cart/line-items/{cartItem}', [CartController::class, 'destroyLineItem'])->name('cart.line-items.destroy');
Route::post('/cart/promotion', [CartController::class, 'applyPromotion'])
    ->middleware('throttle:10,1')
    ->name('cart.promotion.apply');
Route::delete('/cart/promotion', [CartController::class, 'removePromotion'])
    ->name('cart.promotion.remove');
Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('checkout.store');
Route::get('/orders/{order:uuid}', [CheckoutController::class, 'show'])->name('orders.show');
Route::get('/orders/{order}/receipt', [ReceiptController::class, 'download'])->name('orders.receipt.download');
Route::post('/orders/{order:uuid}/pay', [PaystackController::class, 'retry'])
    ->middleware('throttle:10,1')
    ->name('orders.pay');
Route::get('/payments/paystack/callback', [PaystackController::class, 'callback'])
    ->middleware('throttle:20,1')
    ->name('payments.paystack.callback');
Route::post('/webhooks/paystack', [PaystackController::class, 'webhook'])
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->name('payments.paystack.webhook');
Route::redirect('/menu', '/products')->name('menu');
Route::post('/email/verify-code', [EmailVerificationController::class, 'verify'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('email-verification.verify-code');

Route::middleware(['auth', 'verified', 'account.active'])
    ->prefix('account')
    ->name('account.')
    ->group(function (): void {
        Route::get('/', [AccountController::class, 'index'])->name('index');
        Route::get('/settings', [AccountController::class, 'settings'])->name('settings');
        Route::get('/orders', [AccountOrderController::class, 'index'])->name('orders.index');
        Route::get('/notifications', [AccountNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [AccountNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [AccountNotificationController::class, 'read'])->name('notifications.read');
        Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
        Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
        Route::patch('/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
        Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
        Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
        Route::post('/wishlist', [WishlistController::class, 'store'])->name('wishlist.store');
        Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
        Route::get('/security', function (Request $request): View {
            return view('pages.account-security', [
                'googleIdentity' => $request->user()->userIdentities()->where('provider', 'google')->first(),
            ]);
        })->name('security');
        Route::get('/security/google/redirect', [GoogleController::class, 'linkRedirect'])
            ->middleware('password.confirm')
            ->name('security.google.redirect');
        Route::get('/security/google/callback', [GoogleController::class, 'linkCallback'])
            ->middleware('password.confirm')
            ->name('security.google.callback');
    });
Route::post('/reservations', [ReservationController::class, 'store'])
    ->middleware(['auth', 'verified', 'account.active', 'throttle:10,1'])
    ->name('reservations.store');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('contact.store');
Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('newsletter.store');

Route::get('/admin/login', function (): View {
    session([
        'url.intended' => route('admin.dashboard'),
        'auth.login_context' => 'admin',
    ]);

    return view('auth.admin-login');
})->middleware('guest')->name('admin.login');

Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])
    ->middleware('guest')
    ->name('google.redirect');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])
    ->middleware('guest')
    ->name('google.callback');
Route::get('/home', fn () => redirect()->route('home'));

Route::middleware(['auth', 'verified', 'account.active', 'privileged.mfa'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', DashboardController::class)
            ->middleware('can:view_admin_dashboard')
            ->name('dashboard');

        Route::resource('products', AdminProductController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])
            ->middleware('can:manage_products');

        Route::get('/products/import', [BulkProductImportController::class, 'create'])
            ->middleware('can:manage_products')
            ->name('products.import');
        Route::get('/products/import/products-template', [BulkProductImportController::class, 'productsTemplate'])
            ->middleware('can:manage_products')
            ->name('products.import.products-template');
        Route::get('/products/import/images-template', [BulkProductImportController::class, 'imagesTemplate'])
            ->middleware('can:manage_products')
            ->name('products.import.images-template');
        Route::post('/products/import/preview', [BulkProductImportController::class, 'preview'])
            ->middleware(['can:manage_products', 'throttle:10,1'])
            ->name('products.import.preview');
        Route::post('/products/import', [BulkProductImportController::class, 'store'])
            ->middleware(['can:manage_products', 'throttle:10,1'])
            ->name('products.import.store');

        Route::get('/reservations', [AdminReservationController::class, 'index'])
            ->middleware('can:manage_reservations')
            ->name('reservations.index');
        Route::patch('/reservations/{reservation}/status', [AdminReservationController::class, 'updateStatus'])
            ->middleware('can:manage_reservations')
            ->name('reservations.status');

        Route::get('/notifications', [AdminNotificationController::class, 'index'])
            ->middleware('can:manage_store_settings')
            ->name('notifications.index');
        Route::post('/notifications', [AdminNotificationController::class, 'store'])
            ->middleware(['can:manage_store_settings', 'throttle:5,1'])
            ->name('notifications.store');

        Route::resource('promotions', AdminPromotionController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])
            ->middleware('can:manage_store_settings');

        Route::post('/products/{product}/variants', [AdminProductVariantController::class, 'store'])
            ->middleware('can:manage_products')
            ->name('products.variants.store');
        Route::patch('/variants/{variant}', [AdminProductVariantController::class, 'update'])
            ->middleware('can:manage_products')
            ->name('variants.update');
        Route::get('/inventory', [AdminInventoryController::class, 'index'])
            ->middleware('can:manage_inventory')
            ->name('inventory.index');
        Route::post('/inventory/{variant}/adjust', [AdminInventoryController::class, 'adjust'])
            ->middleware('can:manage_inventory')
            ->name('inventory.adjust');
        Route::get('/orders', [AdminOrderController::class, 'index'])
            ->middleware('can:manage_orders')
            ->name('orders.index');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])
            ->middleware('can:manage_orders')
            ->name('orders.show');
        Route::get('/orders/{order}/receipt', [ReceiptController::class, 'adminDownload'])
            ->middleware('can:manage_orders')
            ->name('orders.receipt.download');
        Route::post('/orders/{order}/receipt/resend', [ReceiptController::class, 'resend'])
            ->middleware(['can:manage_orders', 'throttle:10,1'])
            ->name('orders.receipt.resend');
        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])
            ->middleware('can:manage_orders')
            ->name('orders.status');
        Route::post('/products/{product}/images', [AdminProductImageController::class, 'store'])
            ->middleware('can:manage_products')
            ->name('products.images.store');
        Route::delete('/product-images/{image}', [AdminProductImageController::class, 'destroy'])
            ->middleware('can:manage_products')
            ->name('product-images.destroy');

        Route::get('/users', [AdminUserController::class, 'index'])
            ->middleware('can:manage_roles')
            ->name('users.index');
        Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])
            ->middleware(['can:view_audit_logs', 'password.confirm'])
            ->name('audit-logs.index');
        Route::get('/security-events', [SecurityEventController::class, 'index'])
            ->middleware(['can:view_audit_logs', 'password.confirm'])
            ->name('security-events.index');
        Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus'])
            ->middleware(['can:suspend_users', 'password.confirm'])
            ->name('users.status');
        Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])
            ->middleware(['can:manage_roles', 'password.confirm'])
            ->name('users.role');
        Route::delete('/users/{user}/sessions', [AdminUserController::class, 'logoutSessions'])
            ->middleware(['can:suspend_users', 'password.confirm'])
            ->name('users.sessions');
    });

require __DIR__.'/api.php';
