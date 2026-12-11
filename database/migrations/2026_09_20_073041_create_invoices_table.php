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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained();
            $table->date('cycle_start');
            $table->date('cycle_end');
            $table->unsignedBigInteger('base_amount_minor');
            $table->unsignedBigInteger('overage_amount_minor');
            $table->unsignedBigInteger('total_amount_minor');
            $table->string('status')->default('generated');
            $table->timestamp('generated_at');
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['customer_id', 'cycle_start', 'cycle_end']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
