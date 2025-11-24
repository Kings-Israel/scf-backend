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
            $table->boolean('request_financing_maker_checker')->nullable()->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_invoice_settings', function (Blueprint $table) {
            $table->dropColumn('request_financing_maker_checker');
        });
    }
};
