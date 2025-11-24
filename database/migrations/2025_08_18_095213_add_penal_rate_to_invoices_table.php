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
        Schema::table('invoices', function (Blueprint $table) {
            $table->double('penal_rate', 15, 8)->nullable();
            $table->double('grace_period', 15, 8)->nullable();
            $table->double('grace_period_discount', 15, 8)->nullable();
            $table->bigInteger('days_before_penal')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('penal_rate');
            $table->dropColumn('grace_period');
            $table->dropColumn('grace_period_discount');
            $table->dropColumn('days_before_penal');
        });
    }
};
