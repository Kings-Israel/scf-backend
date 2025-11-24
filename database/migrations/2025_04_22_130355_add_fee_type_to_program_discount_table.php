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
            $table->enum('fee_type', ['Front Ended', 'Rear Ended'])->nullable()->default('Front Ended')->after('discount_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_discounts', function (Blueprint $table) {
            $table->dropColumn('fee_type');
        });
    }
};
