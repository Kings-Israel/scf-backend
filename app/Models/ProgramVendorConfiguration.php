<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class ProgramVendorConfiguration extends Model
{
    use HasFactory;

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'request_auto_finance' => 'bool',
        'auto_approve_finance' => 'bool',
    ];

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * Get the utilized amount
     *
     * @param  string  $value
     * @return string
     */
    public function getUtilizedAmountAttribute($value)
    {
        if ($value < 0) {
        return 0;
        }

        return $value;
    }

    /**
     * Get the pipeline amount
     *
     * @param  string  $value
     * @return string
     */
    public function getPipelineAmountAttribute($value)
    {
        if ($value < 0) {
        return 0;
        }

        return $value;
    }

    /**
     * Get the program that owns the ProgramVendorBankDetail
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * Get the company that owns the ProgramVendorBankDetail
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }


    /**
     * Get the buyer that owns the Invoice
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'buyer_id', 'id');
    }

    /**
     * Get the user that owns the ProgramVendorConfiguration
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * Get the can approve
     *
     * @param  string  $value
     * @return string
     */
    public function getCanApproveAttribute()
    {
        if (auth()->check()) {
        if ($this->created_by == auth()->id()) {
            return false;
        }

        return true;
        }

        return false;
    }

    public function paidAmount(): float
    {
        $paid_amount = Invoice::where('program_id', $this->program_id)
        ->where('company_id', $this->company_id)
        ->whereIn('financing_status', ['financed', 'closed'])
        ->whereHas('payments')
        ->get()
        ->sum(function ($invoice) {
            return $invoice->payments->sum('amount');
        });

        return round($paid_amount, 2);
    }
}
