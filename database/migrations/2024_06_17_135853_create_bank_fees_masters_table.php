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
        Schema::create('bank_fees_masters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->references('id')->on('banks')->onDelete('cascade')->onUpdate('cascade');
            $table->string('name');
            $table->string('account_number');
            $table->boolean('fee_account_branch_specific')->default(false);
            $table->boolean('discount_bearing')->default(false);
            $table->string('tax_name')->nullable();
            $table->double('tax_percent');
            $table->string('tax_account_number')->nullable();
            $table->boolean('tax_account_branch_specific')->default(false);
            $table->string('service_code')->nullable();
            $table->string('sac');
            $table->enum('status', ['active', 'inactive'])->nullable()->default('active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_fees_masters');
    }
};
