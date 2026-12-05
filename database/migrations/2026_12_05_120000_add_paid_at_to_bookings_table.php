<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('paid_at')->nullable()->after('stripe_payment_intent');
            $table->index('paid_at');
            $table->index('start_datetime');
        });

        // Backfill existing confirmed/completed bookings using updated_at (or created_at if refunded later)
        DB::table('bookings')
            ->whereNull('paid_at')
            ->whereIn('status', ['confirmed', 'completed'])
            ->update([
                'paid_at' => DB::raw('CASE WHEN refunded_at IS NOT NULL THEN created_at ELSE COALESCE(updated_at, created_at) END'),
            ]);

        // Backfill bookings that were paid and later refunded
        DB::table('bookings')
            ->whereNull('paid_at')
            ->whereNotNull('refunded_at')
            ->update([
                'paid_at' => DB::raw('COALESCE(created_at, updated_at)'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['paid_at']);
            $table->dropIndex(['start_datetime']);
            $table->dropColumn('paid_at');
        });
    }
};
