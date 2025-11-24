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
        Schema::create('pipeline_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pipeline_id')->references('id')->on('pipelines')->onDelete('cascade')->onUpdate('cascade');
            $table->foreignId('product_type_id')->references('id')->on('program_types')->onDelete('cascade')->onUpdate('cascade');
            $table->foreignId('product_code_id')->nullable()->references('id')->on('program_codes')->onDelete('cascade')->onUpdate('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pipeline_products');
    }
};
