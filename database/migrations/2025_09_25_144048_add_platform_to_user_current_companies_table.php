<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('user_current_companies', function (Blueprint $table) {
            DB::statement("ALTER TABLE user_current_companies CHANGE COLUMN platform platform ENUM('bank', 'anchor', 'anchor factoring', 'anchor dealer', 'vendor', 'buyer', 'buyer dealer') DEFAULT 'bank'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_current_companies', function (Blueprint $table) {
            DB::statement("ALTER TABLE user_current_companies CHANGE COLUMN platform platform ENUM('bank', 'anchor', 'anchor factoring', 'vendor', 'buyer', 'buyer dealer') DEFAULT 'bank'");
        });
    }
};
