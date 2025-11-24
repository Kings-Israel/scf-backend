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
        Schema::table('bank_branches', function (Blueprint $table) {
            $table->string('city')->nullable()->after('status');
            $table->string('address')->nullable()->after('city');
            $table->foreignId('created_by')->nullable()->after('address')->references('id')->on('users')->onDelete('set null')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bank_branches', function (Blueprint $table) {
            $table->dropColumn('city');
            $table->dropColumn('address');
            $table->dropColumn('created_by');
        });
    }
};
