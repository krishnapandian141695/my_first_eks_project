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
        Schema::create('usage_daily_aggregates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('subscription_id')->nullable()->constrained();
            $table->date('date');
            $table->unsignedBigInteger('total_units')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['customer_id', 'date']);
            $table->unique(['customer_id', 'subscription_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usage_daily_aggregates');
    }
};
