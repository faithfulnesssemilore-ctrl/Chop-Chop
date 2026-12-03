<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->index(['status', 'is_active', 'created_at'], 'products_discovery_newest_idx');
            $table->index(['status', 'is_active', 'average_rating', 'review_count'], 'products_discovery_rating_idx');
        });

        Schema::table('product_variants', function (Blueprint $table): void {
            $table->index(['is_active', 'price_minor'], 'variants_discovery_price_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->dropIndex('variants_discovery_price_idx');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('products_discovery_newest_idx');
            $table->dropIndex('products_discovery_rating_idx');
        });
    }
};
