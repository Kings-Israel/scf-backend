<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PaymentRequest extends Model
{
    use HasFactory;

    /**
     * Get the invoice that owns the PaymentRequest
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * Get all of the paymentAccounts for the PaymentRequest
     */
    public function paymentAccounts(): HasMany
    {
        return $this->hasMany(PaymentRequestAccount::class);
    }

    /**
     * Get all of the cbsTransactions for the PaymentRequest
     */
    public function cbsTransactions(): HasMany
    {
        return $this->hasMany(CbsTransaction::class);
    }

    public function getDiscountAttribute()
    {
        // Get Eligibility
        $vendor_configuration = $this->invoice->program->vendorConfigurations()->where('company_id', $this->invoice->company->id)->first();

        $vendor_discount_details = $this->invoice->program->vendorDiscountDetails()->where('company_id', $this->invoice->company->id)->first();

        $total_amount = $this->invoice->total + $this->invoice->total_invoice_taxes - $this->invoice->total_invoice_fees - $this->invoice->total_invoice_discount;

        // $total_discount = (($vendor_configuration->eligibility / 100) * ($this->invoice->total + $this->invoice->total_invoice_taxes - $this->invoice->total_invoice_fees - $this->invoice->total_invoice_discount)) - $this->amount;
        // $total_discount = 0;
        // foreach ($this->paymentAccounts as $paymentAccount) {
        //   if ($paymentAccount->type == 'discount') {
        //     $total_discount += $paymentAccount->amount;
        //   }
        // }
        $total_discount = (($vendor_configuration->eligibility / 100) * $total_amount) * ($vendor_discount_details->total_roi / 100) * ((Carbon::parse($this->payment_request_date)->diffInDays(Carbon::parse($this->invoice->due_date))) / 365);

        return $total_discount;
    }
}
