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
        Schema::table('invoices', function (Blueprint $table) {
            DB::statement("ALTER TABLE invoices CHANGE COLUMN status status ENUM('created', 'pending', 'submitted', 'approved', 'disbursed', 'denied', 'expired') NULL DEFAULT 'created'");
            DB::statement("ALTER TABLE invoices CHANGE COLUMN stage stage ENUM('pending', 'pending_maker', 'pending_checker', 'approved', 'disbursed', 'rejected', 'past_due', 'internal_reject', 'closed', 'expired') NULL DEFAULT 'pending'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            DB::statement("ALTER TABLE invoices CHANGE COLUMN status status ENUM('created', 'pending', 'submitted', 'approved', 'disbursed', 'denied') NULL DEFAULT 'created'");
            DB::statement("ALTER TABLE invoices CHANGE COLUMN stage stage ENUM('pending', 'pending_maker', 'pending_checker', 'approved', 'disbursed', 'rejected', 'past_due', 'internal_reject', 'closed') NULL DEFAULT 'pending'");
        });
    }
};
