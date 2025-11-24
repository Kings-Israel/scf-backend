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
        Schema::table('payment_request_accounts', function (Blueprint $table) {
            $table->foreignId('credit_account_request_id')->nullable()->after('payment_request_id')->references('id')->on('credit_account_requests')->onDelete('cascade')->onUpdate('cascade');
            $table->unsignedBigInteger('payment_request_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_request_accounts', function (Blueprint $table) {
            $table->dropColumn('credit_account_request_id');
            $table->unsignedBigInteger('payment_request_id')->nullable(false)->change();
        });
    }
};
