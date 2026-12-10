<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromotionRedemption extends Model
{
    protected $fillable = ['promotion_id', 'user_id', 'order_id', 'discount_cents'];

    protected function casts(): array
    {
        return ['discount_cents' => 'integer'];
    }

    public function promotion()
    {
        return $this->belongsTo(Promotion::class);
    }
}
