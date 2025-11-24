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
        Schema::create('authorization_matrix_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->references('id')->on('company_authorization_groups')->onDelete('cascade')->onUpdate('cascade');
            $table->string('operator')->nullable();
            $table->string('min_approval');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('authorization_matrix_rules');
    }
};
