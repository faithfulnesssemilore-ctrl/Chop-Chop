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
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('promotion_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->string('promotion_code', 50)->nullable()->after('promotion_id');
            $table->unsignedBigInteger('subtotal_cents')->nullable()->after('total_cents');
            $table->unsignedBigInteger('discount_cents')->default(0)->after('subtotal_cents');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['promotion_id']);
            $table->dropColumn(['promotion_id', 'promotion_code', 'subtotal_cents', 'discount_cents']);
        });
    }
};
