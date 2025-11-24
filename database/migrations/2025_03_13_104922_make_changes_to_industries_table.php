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
        Schema::table('industries', function (Blueprint $table) {
            $table->bigInteger('created_by')->nullable();
            $table->string('pending_action')->nullable();
            DB::statement("ALTER TABLE industries CHANGE COLUMN status status ENUM('active', 'inactive', 'waiting_checker_approval') NULL DEFAULT 'active'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('industries', function (Blueprint $table) {
            $table->dropColumn('created_by');
            $table->dropColumn('pending_action');
            DB::statement("ALTER TABLE industries CHANGE COLUMN status status ENUM('active', 'inactive') NULL DEFAULT 'active'");
        });
    }
};
