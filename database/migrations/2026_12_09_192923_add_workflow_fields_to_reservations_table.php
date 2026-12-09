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
        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->foreignId('confirmed_by')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->string('status', 32)->default('pending')->after('special_requests');
            $table->json('items')->nullable()->after('status');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->index(['status', 'date', 'time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['confirmed_by']);
            $table->dropIndex(['status', 'date', 'time']);
            $table->dropColumn([
                'user_id',
                'confirmed_by',
                'status',
                'items',
                'confirmed_at',
                'cancelled_at',
                'rejection_reason',
            ]);
        });
    }
};
