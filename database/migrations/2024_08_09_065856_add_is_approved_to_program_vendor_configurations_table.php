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
        Schema::table('program_vendor_configurations', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->references('id')->on('users')->onDelete('set null')->onUpdate('cascade');
            $table->boolean('is_approved')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_vendor_configurations', function (Blueprint $table) {
            $table->dropColumn('created_by');
            $table->dropColumn('is_approved');
        });
    }
};
