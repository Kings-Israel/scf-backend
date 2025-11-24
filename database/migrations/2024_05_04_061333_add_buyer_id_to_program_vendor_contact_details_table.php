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
        Schema::table('program_vendor_contact_details', function (Blueprint $table) {
            $table->foreignId('buyer_id')->after('company_id')->nullable()->references('id')->on('companies')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_vendor_contact_details', function (Blueprint $table) {
            $table->dropColumn('buyer_id');
        });
    }
};
