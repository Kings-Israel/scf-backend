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
        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url')->nullable()->unique();
            $table->string('email')->nullable();
            $table->foreignId('contact_person_id')->nullable()->references('id')->on('users')->onDelete('set null')->onUpdate('cascade');
            $table->string('current_request')->nullable();
            $table->string('current_reason')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banks');
    }
};
