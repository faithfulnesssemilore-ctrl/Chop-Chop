<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'sku',
        'title',
        'attributes',
        'price_minor',
        'compare_at_price_minor',
        'is_active',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'attributes' => 'array',
            'price_minor' => 'integer',
            'compare_at_price_minor' => 'integer',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (ProductVariant $variant): void {
            if ($variant->is_active) {
                Inventory::query()->firstOrCreate(
                    ['variant_id' => $variant->id],
                    [
                        'quantity_on_hand' => 0,
                        'reserved_quantity' => 0,
                        'low_stock_threshold' => 5,
                    ],
                );
            }
        });

        static::updated(function (ProductVariant $variant): void {
            if ($variant->is_active) {
                Inventory::query()->firstOrCreate(
                    ['variant_id' => $variant->id],
                    [
                        'quantity_on_hand' => 0,
                        'reserved_quantity' => 0,
                        'low_stock_threshold' => 5,
                    ],
                );
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'variant_id');
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(Inventory::class, 'variant_id');
    }
}
