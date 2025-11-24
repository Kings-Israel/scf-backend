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
        Schema::table('bank_documents', function (Blueprint $table) {
            $table->foreignId('product_type_id')->nullable()->after('requires_expiry_date')->references('id')->on('program_types')->onDelete('cascade')->onUpdate('cascade');
            $table->foreignId('product_code_id')->nullable()->after('requires_expiry_date')->references('id')->on('program_codes')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bank_documents', function (Blueprint $table) {
            $table->dropColumn('product_type_id');
            $table->dropColumn('product_code_id');
        });
    }
};
