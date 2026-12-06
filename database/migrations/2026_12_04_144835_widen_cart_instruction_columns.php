<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table): void {
            $table->text('special_instructions')->nullable()->change();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->text('special_instructions')->nullable()->change();
        });
    }

    public function down(): void
    {
        $hasLongCartInstructions = DB::table('cart_items')
            ->whereRaw('length(special_instructions) > 300')
            ->exists();
        $hasLongOrderInstructions = DB::table('order_items')
            ->whereRaw('length(special_instructions) > 300')
            ->exists();

        if ($hasLongCartInstructions || $hasLongOrderInstructions) {
            throw new RuntimeException('Cannot shrink instruction columns while long customer notes exist.');
        }

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->string('special_instructions', 300)->nullable()->change();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->string('special_instructions', 300)->nullable()->change();
        });
    }
};
