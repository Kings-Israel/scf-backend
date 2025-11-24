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
        Schema::table('system_configurations', function (Blueprint $table) {
            $table->boolean('admin_maker_checker')->default(false)->nullable()->after('help_contact_email');
            // $table->string('help_whatsapp_number')->nullable()->after('help_contact_email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('system_configurations', function (Blueprint $table) {
            $table->dropColumn('admin_maker_checker');
            // $table->dropColumn('help_whatsapp_number');
        });
    }
};
