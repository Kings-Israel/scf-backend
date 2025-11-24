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
            $table->enum('discount_charge_type', ['Front Ended', 'Rear Ended'])->default('Front Ended');
            $table->enum('fee_charge_type', ['Front Ended', 'Rear Ended'])->default('Front Ended');
            $table->double('eligibility', 15, 8)->nullable()->default(100.00);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('discount_charge_type');
            $table->dropColumn('fee_charge_type');
            $table->dropColumn('eligibility');
        });
    }
};
