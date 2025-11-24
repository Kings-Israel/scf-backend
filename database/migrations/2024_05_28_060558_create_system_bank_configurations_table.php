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
        Schema::create('admin_bank_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->references('id')->on('banks')->onDelete('cascade')->onUpdate('cascade');
            $table->string('page_title')->nullable();
            $table->string('primary_color')->nullable();
            $table->string('secondary_color')->nullable();
            $table->string('logo')->nullable();
            $table->string('favicon')->nullable();
            $table->string('web_banner')->nullable();
            $table->string('date_format')->nullable();
            $table->string('help_contact_email')->nullable();
            $table->string('help_contact_number')->nullable();
            $table->string('languages')->nullable();
            $table->string('offdays')->nullable();
            $table->string('selectedCurrencyIds')->nullable();
            $table->string('selectedRateIds')->nullable();
            $table->string('selectedTaxIds')->nullable();
            $table->text('terms_and_conditions')->nullable();
            $table->text('terms_and_conditions_companies')->nullable();
            $table->text('terms_and_conditions_vendors')->nullable();
            // TODO: Remove fields below
            $table->string('anchor_user_manual')->nullable();
            $table->string('bank_user_manual')->nullable();
            $table->string('vendor_user_manual')->nullable();
            $table->string('dealer_user_manual')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admin_bank_configurations', function (Blueprint $table) {
            $table->dropForeign(['bank_id']);
        });

        Schema::dropIfExists('admin_bank_configurations');
    }
};
