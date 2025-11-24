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
            $table->double('pipeline_amount')->nullable()->default(0);
            $table->double('utilized_amount')->nullable()->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_vendor_configurations', function (Blueprint $table) {
            $table->dropColumn('pipeline_amount');
            $table->dropColumn('utilized_amount');
        });
    }
};
