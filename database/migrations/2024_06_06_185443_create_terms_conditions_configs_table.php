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
        Schema::create('terms_conditions_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('product_type');
            $table->longText('terms_conditions')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->nullable();
            $table->string('section')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('terms_conditions_configs');
    }
};
