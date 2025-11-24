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
        Schema::table('payment_requests', function (Blueprint $table) {
            $table->double('anchor_discount_bearing')->nullable();
            $table->double('vendor_discount_bearing')->nullable();
            $table->double('anchor_fee_bearing')->nullable();
            $table->double('vendor_fee_bearing')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_requests', function (Blueprint $table) {
            $table->dropColumn('anchor_discount_bearing');
            $table->dropColumn('vendor_discount_bearing');
            $table->dropColumn('anchor_fee_bearing');
            $table->dropColumn('vendor_fee_bearing');
        });
    }
};
