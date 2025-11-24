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
        Schema::table('company_purchase_order_settings', function (Blueprint $table) {
            $table->boolean('request_finance_add_repayment')->nullable()->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_purchase_order_settings', function (Blueprint $table) {
            $table->dropColumn('request_finance_add_repayment');
        });
    }
};
