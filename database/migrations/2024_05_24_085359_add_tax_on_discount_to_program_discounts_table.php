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
        Schema::table('program_discounts', function (Blueprint $table) {
            $table->double('tax_on_discount')->after('total_roi')->nullable()->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_discounts', function (Blueprint $table) {
            $table->dropColumn('tax_on_discount');
        });
    }
};
