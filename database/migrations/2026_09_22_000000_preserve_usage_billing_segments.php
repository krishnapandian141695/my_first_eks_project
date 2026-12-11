<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('usage_events', 'subscription_id')) {
            Schema::table('usage_events', function (Blueprint $table): void {
                $table->foreignId('subscription_id')->after('customer_id')->constrained();
                $table->index(['subscription_id', 'occurred_at']);
            });
        }

        try {
            Schema::table('usage_daily_aggregates', function (Blueprint $table): void {
                $table->dropUnique('usage_daily_aggregates_customer_id_date_unique');
            });
        } catch (Throwable) {
            // Fresh installs already use the segment-aware unique key.
        }

        try {
            Schema::table('usage_daily_aggregates', function (Blueprint $table): void {
                $table->unique(['customer_id', 'subscription_id', 'date']);
            });
        } catch (Throwable) {
            // The key already exists on a fresh install.
        }
    }

    public function down(): void
    {
        // Existing usage cannot be safely reassigned to a plan segment.
    }
};
