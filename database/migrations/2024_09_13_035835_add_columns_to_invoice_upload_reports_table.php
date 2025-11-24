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
        Schema::table('invoice_upload_reports', function (Blueprint $table) {
            $table->date('invoice_date')->nullable()->after('invoice_number');
            $table->bigInteger('net_invoice_amount')->nullable()->after('invoice_date');
            $table->string('currency')->nullable()->after('net_invoice_amount');
            $table->string('due_date')->nullable()->after('currency');
            $table->string('type')->nullable()->after('due_date');
            $table->string('loan_od_account')->nullable()->after('type');
            $table->date('pay_date')->nullable()->after('loan_od_account');
            $table->double('tax_amount')->nullable()->after('pay_date');
            $table->double('total_payable')->nullable()->after('tax_amount');
            $table->double('credit_note_amount')->nullable()->after('total_payable');
            $table->string('dealer_code')->nullable()->after('credit_note_amount');
            $table->string('credit_to')->nullable()->after('dealer_code');
            $table->string('attachments', 500)->nullable()->after('credit_to');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_upload_reports', function (Blueprint $table) {
            $table->dropColumn('invoice_date');
            $table->dropColumn('net_invoice_amount');
            $table->dropColumn('currency');
            $table->dropColumn('due_date');
            $table->dropColumn('type');
            $table->dropColumn('loan_od_account');
            $table->dropColumn('pay_date');
            $table->dropColumn('tax_amount');
            $table->dropColumn('total_payable');
            $table->dropColumn('credit_note_amount');
            $table->dropColumn('dealer_code');
            $table->dropColumn('credit_to');
            $table->dropColumn('attachments');
        });
    }
};
