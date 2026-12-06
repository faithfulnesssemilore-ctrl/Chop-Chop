<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\DB;

final class RecordFailedPrivilegedLogin
{
    public function handle(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;
        if (! is_string($email) || $email === '') {
            return;
        }

        $user = $event->user ?? User::query()->where('email', $email)->first();
        if (! $user?->hasAnyRole(['admin', 'super_admin'])) {
            return;
        }

        DB::table('security_events')->insert([
            'user_id' => $user->id,
            'event' => 'admin.login_failed',
            'type' => 'authentication',
            'ip_address' => request()->ip(),
            'meta' => json_encode([
                'reason' => 'invalid_credentials',
                'user_agent' => request()->userAgent(),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
