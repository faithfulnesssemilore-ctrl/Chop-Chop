<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    protected $fillable = [
        'order_id',
        'payment_id',
        'receipt_number',
        'snapshot',
        'pdf_path',
        'emailed_at',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'emailed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
