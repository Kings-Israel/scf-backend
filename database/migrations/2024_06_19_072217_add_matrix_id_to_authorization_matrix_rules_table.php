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
        Schema::table('authorization_matrix_rules', function (Blueprint $table) {
            $table->unsignedBigInteger('matrix_id')->after('group_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('authorization_matrix_rules', function (Blueprint $table) {
            $table->dropColumn('matrix_id');
        });
    }
};
