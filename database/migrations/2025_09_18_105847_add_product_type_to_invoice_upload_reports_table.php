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
        Schema::table('invoice_upload_reports', function (Blueprint $table) {
            $table->string('product_type')->nullable()->after('company_id');
            $table->string('product_code')->nullable()->after('product_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_upload_reports', function (Blueprint $table) {
            $table->dropColumn('product_type');
            $table->dropColumn('product_code');
        });
    }
};
