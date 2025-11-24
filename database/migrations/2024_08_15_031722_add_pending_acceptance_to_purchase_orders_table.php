<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            DB::statement("ALTER TABLE purchase_orders MODIFY COLUMN status ENUM('pending', 'pending_acceptance', 'accepted', 'invoiced', 'rejected')");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            DB::statement("ALTER TABLE purchase_orders MODIFY COLUMN status ENUM('pending', 'accepted', 'invoiced', 'rejected')");
        });
    }
};
