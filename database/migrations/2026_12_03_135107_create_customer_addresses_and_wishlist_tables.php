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
        if (! Schema::hasTable('addresses')) {
            Schema::create('addresses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('recipient_name');
                $table->string('phone', 40);
                $table->string('address_line_1');
                $table->string('address_line_2')->nullable();
                $table->string('city');
                $table->string('state');
                $table->string('postal_code')->nullable();
                $table->string('delivery_instructions', 300)->nullable();
                $table->boolean('is_default')->default(false);
                $table->timestamps();
                $table->index(['user_id', 'is_default']);
            });
        }

        if (! Schema::hasTable('wishlist_items')) {
            Schema::create('wishlist_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->timestamp('created_at')->useCurrent();
                $table->unique(['user_id', 'product_id']);
            });
        }

        if (! Schema::hasIndex('cart_items', ['cart_id', 'product_id', 'variant_id'], 'unique')) {
            Schema::table('cart_items', function (Blueprint $table): void {
                $table->unique(['cart_id', 'product_id', 'variant_id'], 'cart_items_cart_product_variant_unique');
            });
        }

        if (Schema::hasIndex('cart_items', ['cart_id', 'product_id'], 'unique')) {
            Schema::table('cart_items', function (Blueprint $table): void {
                $table->dropUnique('cart_items_cart_id_product_id_unique');
            });
        }

        if (! Schema::hasColumn('cart_items', 'special_instructions')) {
            Schema::table('cart_items', function (Blueprint $table): void {
                $table->string('special_instructions', 300)->nullable();
            });
        }

        if (! Schema::hasColumn('order_items', 'special_instructions')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->string('special_instructions', 300)->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('special_instructions');
        });

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->dropUnique('cart_items_cart_product_variant_unique');
            $table->unique(['cart_id', 'product_id']);
            $table->dropColumn('special_instructions');
        });

        Schema::dropIfExists('wishlist_items');
        Schema::dropIfExists('addresses');
    }
};
