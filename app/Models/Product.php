<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = [
        'product_code',
        'slug',
        'name',
        'category',
        'description',
        'image_path',
        'price_cents',
        'stock_quantity',
        'is_active',
        'status',
        'prep_time_minutes',
        'average_rating',
        'review_count',
        'show_on_showcase',
        'showcase_priority',
        'showcase_title',
        'showcase_description',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'stock_quantity' => 'integer',
            'is_active' => 'boolean',
            'prep_time_minutes' => 'integer',
            'average_rating' => 'float',
            'review_count' => 'integer',
            'show_on_showcase' => 'boolean',
            'showcase_priority' => 'integer',
        ];
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'product_categories');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function imageUrl(): string
    {
        if (Str::startsWith($this->image_path ?? '', 'products/')) {
            return Storage::disk('public')->url($this->image_path);
        }

        $imagePath = $this->image_path ?? 'assets/images/menu/1.jpg';

        return is_file(public_path($imagePath))
            ? asset($imagePath)
            : asset('assets/images/menu/1.jpg');
    }
}
