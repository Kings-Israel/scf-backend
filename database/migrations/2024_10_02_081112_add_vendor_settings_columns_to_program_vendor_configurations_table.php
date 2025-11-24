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
        Schema::table('program_vendor_configurations', function (Blueprint $table) {
            $table->double('withholding_vat')->after('withholding_tax')->nullable()->default(0);
            $table->double('payment_terms')->after('withholding_vat')->nullable()->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_vendor_configurations', function (Blueprint $table) {
            $table->dropColumn('withholding_vat');
            $table->dropColumn('payment_terms');
        });
    }
};
