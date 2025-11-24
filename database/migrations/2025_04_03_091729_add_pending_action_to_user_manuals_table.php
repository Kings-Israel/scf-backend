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
            $table->string('pending_action')->after('status')->nullable();
            $table->string('created_by')->after('pending_action')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_manuals', function (Blueprint $table) {
            $table->dropColumn('pending_action');
            $table->dropColumn('created_by');
        });
    }
};
