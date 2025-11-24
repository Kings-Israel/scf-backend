<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CbsTransaction extends Model
{
    use HasFactory;

    const PLATFORM_CHARGES = 'Platform Charges';
    // const ACCRUAL_POSTED_INTEREST = 'Accrual/Posted Interest';
    const ACCRUAL_POSTED_INTEREST = 'Discount Charge';
    const OD_DRAWDOWN = 'OD Drawdown';
    const FEES_CHARGES = 'Fees/Charges';
    const REPAYMENT = 'Repayment';
    const PAYMENT_DISBURSEMENT = 'Payment Disbursement';
    const BALANCE_DF_INVOICE_PAYMENT = 'Balance DF Invoice Payment';
    const BANK_INVOICE_PAYMENT = 'Bank Invoice Payment';
    const OD_ACCOUNT_DEBIT = 'OD Account Debit';
    const OVERDUE_ACCOUNT = 'Overdue Account';
    const FUNDS_TRANSFER = 'Funds Transfer';
    const ADVANCE_DISCOUNT_SETTLEMENT = 'Advance Discount Settlement';
    const UNREALIZED_DISCOUNT_SETTLEMENT = 'Unrealized Discount Settlement';

    /**
     * Get the bank that owns the CbsTransaction
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * Get the paymentRequest that owns the CbsTransaction
     */
    public function paymentRequest(): BelongsTo
    {
        return $this->belongsTo(PaymentRequest::class);
    }

    /**
     * Scope a query to only include vendorFinancing
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVendorFinancing($query)
    {
        return $query->whereHas('paymentRequest', function ($query) {
        $query->whereHas('invoice', function ($query) {
            $query->whereHas('program', function ($query) {
            $query
                ->whereHas('programType', fn($query) => $query->where('name', Program::VENDOR_FINANCING))
                ->whereHas('programCode', fn($query) => $query->where('name', Program::VENDOR_FINANCING_RECEIVABLE));
            });
        });
        });
    }

    /**
     * Scope a query to only include Factoring
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeFactoring($query)
    {
        return $query->whereHas('paymentRequest', function ($query) {
        $query->whereHas('invoice', function ($query) {
            $query->whereHas('program', function ($query) {
            $query->whereHas(
                'programCode',
                fn($query) => $query
                ->where('name', Program::FACTORING_WITH_RECOURSE)
                ->orWhere('name', Program::FACTORING_WITHOUT_RECOURSE)
            );
            });
        });
        });
    }

    /**
     * Scope a query to only include vendorFinancing
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeDealerFinancing($query)
    {
        return $query->whereHas('paymentRequest', function ($query) {
        $query->whereHas('invoice', function ($query) {
            $query->whereHas('program', function ($query) {
            $query->whereHas('programType', fn($query) => $query->where('name', Program::DEALER_FINANCING));
            });
        });
        });
    }
}
