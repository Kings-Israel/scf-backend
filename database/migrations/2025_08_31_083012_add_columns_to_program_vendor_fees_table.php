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
        Schema::table('program_vendor_fees', function (Blueprint $table) {
            $table->enum('charge_type', ['daily', 'fixed'])->nullable()->default('fixed');
            $table->string('account_name')->nullable();
            $table->string('account_number')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_vendor_fees', function (Blueprint $table) {
            $table->dropColumn('charge_type');
            $table->dropColumn('account_name');
            $table->dropColumn('account_number');
        });
    }
};
