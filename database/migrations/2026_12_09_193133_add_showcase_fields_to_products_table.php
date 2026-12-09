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
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('show_on_showcase')->default(false)->index();
            $table->unsignedInteger('showcase_priority')->default(100);
            $table->string('showcase_title', 255)->nullable();
            $table->text('showcase_description')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['show_on_showcase']);
            $table->dropColumn([
                'show_on_showcase',
                'showcase_priority',
                'showcase_title',
                'showcase_description',
            ]);
        });
    }
};
