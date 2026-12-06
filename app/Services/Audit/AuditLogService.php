<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditLogService
{
    /**
     * @param  array<string, mixed>  $beforeValues
     * @param  array<string, mixed>  $afterValues
     * @param  array<string, mixed>  $changes
     */
    public function record(
        ?User $actor,
        string $action,
        ?Model $subject,
        ?string $reason,
        array $beforeValues,
        array $afterValues,
        ?Request $request,
        array $changes = [],
    ): AuditLog {
        $auditLog = AuditLog::query()->create([
            'user_id' => $actor?->id,
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'reason' => $reason,
            'before_values' => $beforeValues,
            'after_values' => $afterValues,
            'changes' => $changes,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);

        DB::table('security_events')->insert([
            'user_id' => $actor?->id,
            'event' => $action,
            'type' => 'admin_action',
            'ip_address' => $request?->ip(),
            'meta' => json_encode([
                'audit_log_id' => $auditLog->id,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'reason' => $reason,
                'before' => $beforeValues,
                'after' => $afterValues,
                'changes' => $changes,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $auditLog;
    }
}
