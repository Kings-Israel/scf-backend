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
        Schema::create('company_authorization_matrices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->references('id')->on('companies')->onDelete('cascade')->onUpdate('cascade');
            $table->foreignId('program_type_id')->references('id')->on('program_types')->onDelete('cascade')->onUpdate('cascade');
            $table->string('name');
            $table->enum('status', ['active', 'inactive'])->nullable()->default('active');
            $table->bigInteger('min_pi_amount');
            $table->bigInteger('max_pi_amount');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_authorization_matrices');
    }
};
