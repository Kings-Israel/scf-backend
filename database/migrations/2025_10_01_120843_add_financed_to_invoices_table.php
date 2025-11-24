<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            DB::statement("ALTER TABLE invoices CHANGE COLUMN financing_status financing_status ENUM('pending', 'submitted', 'financed', 'disbursed', 'denied', 'closed') DEFAULT 'pending'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            DB::statement("ALTER TABLE invoices CHANGE COLUMN financing_status financing_status ENUM('pending', 'submitted', 'financed', 'denied', 'closed') DEFAULT NULL");
        });
    }
};
