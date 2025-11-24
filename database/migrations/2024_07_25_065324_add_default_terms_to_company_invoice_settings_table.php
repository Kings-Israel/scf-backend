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
        Schema::table('company_invoice_settings', function (Blueprint $table) {
            $table->bigInteger('default_payment_terms')->after('purchase_order_acceptance')->nullable()->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_invoice_settings', function (Blueprint $table) {
            $table->dropColumn('default_payment_terms');
        });
    }
};
