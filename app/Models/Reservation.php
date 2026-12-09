<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Reservation extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'email',
        'guests',
        'date',
        'time',
        'special_requests',
        'user_id',
        'confirmed_by',
        'status',
        'items',
        'confirmed_at',
        'cancelled_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'date' => 'date',
            'guests' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
