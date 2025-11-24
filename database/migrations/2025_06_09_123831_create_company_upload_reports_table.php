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
        Schema::create('company_upload_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->references('id')->on('banks')->onDelete('cascade')->onUpdate('cascade');
            $table->bigInteger('batch_id')->nullable();
            $table->string('name')->nullable();
            $table->string('unique_identification_number')->nullable();
            $table->string('branch_code')->nullable();
            $table->string('business_identification_number')->nullable();
            $table->string('business_segment')->nullable();
            $table->string('organization_type')->nullable();
            $table->string('customer_type')->nullable();
            $table->string('kra_pin')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('address')->nullable();
            $table->string('top_level_borrower_limit')->nullable();
            $table->string('limit_expiry_date')->nullable();
            $table->string('created_by')->nullable();
            $table->string('last_updated_by')->nullable();
            $table->string('contact_person_name')->nullable();
            $table->string('email')->nullable();
            $table->string('mobile')->nullable();
            $table->enum('status', ['successful', 'failed'])->nullable()->default('successful');
            $table->longText('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_upload_reports');
    }
};
