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
        Schema::create('payment_request_upload_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->references('id')->on('banks')->onDelete('cascade')->onUpdate('cascade');
            $table->string('payment_reference_number')->nullable();
            $table->string('invoice_number')->nullable();
            $table->string('vendor')->nullable();
            $table->string('anchor')->nullable();
            $table->string('pi_amount')->nullable();
            $table->string('eligibility')->nullable();
            $table->string('eligible_payment_amount')->nullable();
            $table->string('requested_payment_amount')->nullable();
            $table->string('request_date')->nullable();
            $table->string('requested_disbursement_date')->nullable();
            $table->string('due_date')->nullable();
            $table->string('discount_rate')->nullable();
            $table->string('approved_by_rejected_by')->nullable();
            $table->string('rejection_remark')->nullable();
            $table->string('status')->nullable();
            $table->string('product_code')->nullable();
            $table->string('created_by')->nullable();
            $table->string('last_updated_by')->nullable();
            $table->string('last_updated_at')->nullable();
            $table->string('batch_id')->nullable();
            $table->string('upload_status')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_request_upload_reports');
    }
};
