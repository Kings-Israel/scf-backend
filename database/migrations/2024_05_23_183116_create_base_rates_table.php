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
        Schema::create('base_rates', function (Blueprint $table) {
            $table->id();
            $table->string('rate_code');
            $table->string('rate');
            $table->string('future_rate');
            $table->date('effective_date');
            $table->enum('status', ['active', 'inactive', 'waiting_checker_approval'])->nullable()->default('active');
            $table->string('pending_action')->nullable();
            $table->bigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('base_rates');
    }
};
