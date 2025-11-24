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
        Schema::create('system_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('page_title');
            $table->string('web_logo')->nullable();
            $table->string('web_favicon')->nullable();
            $table->string('weekly_off')->nullable();
            $table->string('date_format')->nullable();
            $table->string('help_contact_number')->nullable();
            $table->string('help_whatsapp_number')->nullable();
            $table->string('help_contact_email')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_configurations');
    }
};
