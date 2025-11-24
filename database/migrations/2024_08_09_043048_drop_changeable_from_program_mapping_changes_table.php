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
        Schema::table('program_mapping_changes', function (Blueprint $table) {
            $table->dropColumn('changeable_type');
            $table->dropColumn('changeable_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_mapping_changes', function (Blueprint $table) {
            $table->bigInteger('changeable_id');
            $table->string('changeable_type');
        });
    }
};
