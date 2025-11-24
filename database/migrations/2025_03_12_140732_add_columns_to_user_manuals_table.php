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
        Schema::table('user_manuals', function (Blueprint $table) {
            $table->string('anchor_user_manual')->after('dealer_user_manual')->nullable();
            DB::statement("ALTER TABLE user_manuals CHANGE COLUMN status status ENUM('active', 'inactive', 'waiting_checker_approval') NULL DEFAULT 'active'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_manuals', function (Blueprint $table) {
            $table->dropColumn('anchor_user_manuals');
            DB::statement("ALTER TABLE user_manuals CHANGE COLUMN status status ENUM('active', 'inactive') NULL DEFAULT 'active'");
        });
    }
};
