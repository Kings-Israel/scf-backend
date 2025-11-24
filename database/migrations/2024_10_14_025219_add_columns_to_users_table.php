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
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_id')->nullable();
            $table->json('applicable_product')->nullable();
            $table->string('reporting_manager')->nullable();
            $table->string('record_visibility')->nullable();
            $table->enum('receive_notifications', ['email', 'sms', 'email_and_sms'])->nullable()->default('email_and_sms');
            $table->string('location_type')->nullable();
            $table->string('location')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('employee_id');
            $table->dropColumn('applicable_product');
            $table->dropColumn('reporting_manager');
            $table->dropColumn('record_visibility');
            $table->dropColumn('receive_notifications');
            $table->dropColumn('location_type');
            $table->dropColumn('location');
        });
    }
};
