<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Api\AuthApiController;
use Illuminate\Support\Facades\Route;

Route::get('/api/health', fn () => [
    'status' => 'ok',
    'service' => 'chop-chop-storefront',
]);

Route::post('/api/auth/register', [AuthApiController::class, 'register'])
    ->middleware('throttle:10,1');
Route::post('/api/auth/login', [AuthApiController::class, 'login'])
    ->middleware('throttle:10,1');

Route::middleware('auth')->group(function () {
    Route::get('/api/me', [AuthApiController::class, 'me']);

    Route::middleware(['verified', 'account.active', 'privileged.mfa', 'can:suspend_users', 'password.confirm'])->group(function () {
        Route::patch('/api/admin/users/{user}/status', [AdminUserController::class, 'updateStatus'])
            ->name('api.admin.users.status');
        Route::delete('/api/admin/users/{user}/sessions', [AdminUserController::class, 'logoutSessions'])
            ->name('api.admin.users.sessions');
    });
});
