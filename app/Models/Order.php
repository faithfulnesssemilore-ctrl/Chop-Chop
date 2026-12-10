<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class Order extends Model
{
    protected $fillable = [
        'user_id',
        'uuid',
        'idempotency_key',
        'cart_session_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'delivery_address',
        'status',
        'total_cents',
        'promotion_id',
        'promotion_code',
        'subtotal_cents',
        'discount_cents',
    ];

    protected function casts(): array
    {
        return [
            'total_cents' => 'integer',
            'subtotal_cents' => 'integer',
            'discount_cents' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('created_at');
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
