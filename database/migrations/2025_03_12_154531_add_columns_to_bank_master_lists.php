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
        Schema::table('bank_master_lists', function (Blueprint $table) {
            $table->string('pending_action')->after('status')->nullable();
            $table->bigInteger('created_by')->after('pending_action')->nullable();
            DB::statement("ALTER TABLE bank_master_lists CHANGE COLUMN status status ENUM('active', 'inactive', 'waiting_checker_approval') NULL DEFAULT 'active'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bank_master_lists', function (Blueprint $table) {
            $table->dropColumn('pending_action');
            $table->dropColumn('created_by');
            DB::statement("ALTER TABLE bank_master_lists CHANGE COLUMN status status ENUM('active', 'inactive') NULL DEFAULT 'active'");
        });
    }
};
