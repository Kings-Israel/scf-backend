<?php

namespace App\Models;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Oddvalue\LaravelDrafts\Concerns\HasDrafts;

class Program extends Model
{
    use HasFactory, Searchable, HasDrafts;

    // Set program types and codes
    const VENDOR_FINANCING = 'Vendor Financing';
    const VENDOR_FINANCING_RECEIVABLE = 'Vendor Financing Receivable';
    const FACTORING_WITH_RECOURSE = 'Factoring With Recourse';
    const FACTORING_WITHOUT_RECOURSE = 'Factoring Without Recourse';
    const DEALER_FINANCING = 'Dealer Financing';

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'request_auto_finance' => 'bool',
        'auto_debit_anchor_financed_invoices' => 'bool',
        'auto_debit_anchor_non_financed_invoices' => 'bool',
        'anchor_can_change_due_date' => 'bool',
        'anchor_can_change_payment_term' => 'bool',
        'mandatory_invoice_attachment' => 'bool',
    ];

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['utilized', 'pipeline'];

    /**
     * The attributes to append to the model's array form.
     *
     * @var array
     */

    /**
     * The attributes to include in the searchable array.
     *
     * @var array
     */
    protected $searchable = [
        'name',
        'programType.name',
    ];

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
     * Get the programType that owns the Program
     */
    public function programType(): BelongsTo
    {
        return $this->belongsTo(ProgramType::class);
    }

    /**
     * Get the programCode that owns the Program
     */
    public function programCode(): BelongsTo
    {
        return $this->belongsTo(ProgramCode::class);
    }

    /**
     * Get the bank that owns the Program
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * Get all of the companies for the Program
     */
    public function companies(): HasManyThrough
    {
        return $this->hasManyThrough(Company::class, ProgramCompanyRole::class, 'program_id', 'id');
    }

    /**
     * Get all of the discountDetails for the Program
     */
    public function discountDetails(): HasMany
    {
        return $this->hasMany(ProgramDiscount::class);
    }

    public function dealerDiscountRates(): HasMany
    {
      return $this->hasMany(ProgramDealerDiscountRate::class);
    }

    /**
     * Get all of the fees for the Program
     */
    public function fees(): HasMany
    {
        return $this->hasMany(ProgramFee::class);
    }

    /**
     * Get all of the anchorDetails for the Program
     */
    public function anchorDetails(): HasMany
    {
        return $this->hasMany(ProgramAnchorDetails::class);
    }

    public function anchor(): HasOneThrough
    {
        $anchor_role = ProgramRole::where('name', 'anchor')->first();

        return $this->hasOneThrough(Company::class, ProgramCompanyRole::class, 'program_id', 'id', 'id', 'company_id')->where('role_id', $anchor_role->id);
    }

    /**
     * Get all of the bankUserDetails for the Program
     */
    public function bankUserDetails(): HasMany
    {
        return $this->hasMany(ProgramBankUserDetails::class);
    }

    /**
     * Get all of the bankDetails for the Program
     */
    public function bankDetails(): HasMany
    {
        return $this->hasMany(ProgramBankDetails::class);
    }

    /**
     * Get all of the vendorDiscountDetails for the Program
     */
    public function vendorDiscountDetails(): HasMany
    {
        return $this->hasMany(ProgramVendorDiscount::class);
    }

    /**
     * Get all of the vendorFeeDetails for the Program
     */
    public function vendorFeeDetails(): HasMany
    {
        return $this->hasMany(ProgramVendorFee::class);
    }

    /**
     * Get all of the vendorConfigurations for the Program
     */
    public function vendorConfigurations(): HasMany
    {
        return $this->hasMany(ProgramVendorConfiguration::class);
    }

    /**
     * Get all of the vendorBankDetails for the Program
     */
    public function vendorBankDetails(): HasMany
    {
        return $this->hasMany(ProgramVendorBankDetail::class);
    }

    /**
     * Get all of the vendorContactDetails for the Program
     */
    public function vendorContactDetails(): HasMany
    {
        return $this->hasMany(ProgramVendorContactDetail::class);
    }

    /**
     * Get all of the invoices for the Program
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function getFactoringProgramLimit(Company $company)
    {
        return $this->vendorConfigurations()->where('company_id', $company->id)->first()->sanctioned_limit;
    }

    public function getAnchor(): Company | null
    {
        $company = null;

        $anchor_role = ProgramRole::where('name', 'anchor')->first();

        $anchor_id = ProgramCompanyRole::where('role_id', $anchor_role->id)->where('program_id', $this->id)->first()->company_id;

        if ($anchor_id) {
            $company = Company::find($anchor_id);
        }

        return $company;
    }

    public function getVendors(): Collection
    {
        $vendor_role = ProgramRole::where('name', 'vendor')->first();

        $vendors_ids = ProgramCompanyRole::where('role_id', $vendor_role->id)->where('program_id', $this->id)->get()->pluck('company_id');

        return Company::whereIn('id', $vendors_ids)->get();
    }

    public function getBuyers(): Collection
    {
        $vendor_role = ProgramRole::where('name', 'buyer')->first();

        $vendors_ids = ProgramCompanyRole::where('role_id', $vendor_role->id)->where('program_id', $this->id)->get()->pluck('company_id');

        return Company::whereIn('id', $vendors_ids)->get();
    }

    public function getDealers(): Collection
    {
        $vendor_role = ProgramRole::where('name', 'dealer')->first();

        $vendors_ids = ProgramCompanyRole::where('role_id', $vendor_role->id)->where('program_id', $this->id)->get()->pluck('company_id');

        return Company::whereIn('id', $vendors_ids)->get();
    }


    public function getActiveDealers(): Collection
    {
        $dealers = [];
        foreach ($this->getDealers() as $dealer) {
            if ($dealer->utilizedAmount($this) > 0) {
                array_push($dealers, $dealer);
            }
        }

        return collect($dealers);
    }

    public function getActiveVendors(): Collection
    {
        $dealers = [];
        foreach ($this->getVendors() as $dealer) {
            if ($dealer->utilizedAmount($this) > 0) {
                array_push($dealers, $dealer);
            }
        }

        return collect($dealers);
    }

    public function getActiveBuyers(): Collection
    {
        $dealers = [];
        foreach ($this->getBuyers() as $dealer) {
            if ($dealer->utilizedAmount($this) > 0) {
                array_push($dealers, $dealer);
            }
        }

        return collect($dealers);
    }

    public function getPassiveDealers(): Collection
    {
        $dealers = [];
        foreach ($this->getDealers() as $dealer) {
            if ($dealer->utilizedAmount($this) <= 0) {
                array_push($dealers, $dealer);
            }
        }

        return collect($dealers);
    }

    public function getPassiveVendors(): Collection
    {
        $dealers = [];
        foreach ($this->getVendors() as $dealer) {
            if ($dealer->utilizedAmount($this) <= 0) {
                array_push($dealers, $dealer);
            }
        }

        return collect($dealers);
    }

    public function getPassiveBuyers(): Collection
    {
        $dealers = [];
        foreach ($this->getBuyers() as $dealer) {
            if ($dealer->utilizedAmount($this) <= 0) {
                array_push($dealers, $dealer);
            }
        }

        return collect($dealers);
    }

    public function getUtilizationAmount(): float
    {
        $amount = 0;

        $invoices = Invoice::where('program_id', $this->id)
        ->whereIn('financing_status', ['financed', 'pending', 'submitted'])
        ->whereHas('paymentRequests', function ($query) {
            $query->whereIn('status', ['approved', 'paid']);
        })
        ->get();

        if ($this->programType) {
            if ($this->programType->name == self::DEALER_FINANCING) {
                foreach ($invoices as $key => $invoice) {
                    if ($invoice->financing_status == 'financed') {
                        $amount += $invoice->disbursed_amount - $invoice->calculated_paid_amount;
                    } else {
                        $amount += $invoice->drawdown_amount - $invoice->calculated_paid_amount;
                    }
                }
            } else {
                foreach ($invoices as $key => $invoice) {
                    if ($invoice->financing_status == 'financed') {
                        $amount += $invoice->disbursed_amount - $invoice->calculated_paid_amount;
                    } else {
                        $amount += $invoice->eligibility
                        ? ($invoice->eligibility / 100) * $invoice->invoice_total_amount - $invoice->calculated_paid_amount
                        : $invoice->invoice_total_amount - $invoice->calculated_paid_amount;
                    }
                }
            }
        }

      return round($amount, 2);
    }

    public function getUtilizedAttribute(): float
    {
        $amount = 0;

        $invoices = Invoice::where('program_id', $this->id)
            ->whereIn('financing_status', ['financed', 'pending', 'submitted'])
            ->whereHas('paymentRequests', function ($query) {
                $query->whereIn('status', ['approved', 'paid']);
            })
            ->get();

        if ($this->programType) {
            if ($this->programType->name == self::DEALER_FINANCING) {
                foreach ($invoices as $key => $invoice) {
                    if ($invoice->financing_status == 'financed') {
                        $amount += $invoice->disbursed_amount - $invoice->calculated_paid_amount;
                    } else {
                        $amount += $invoice->drawdown_amount - $invoice->calculated_paid_amount;
                    }
                }
            } else {
                foreach ($invoices as $key => $invoice) {
                    if ($invoice->financing_status == 'financed') {
                        $amount += $invoice->disbursed_amount - $invoice->calculated_paid_amount;
                    } else {
                        $amount += $invoice->eligibility
                        ? ($invoice->eligibility / 100) * $invoice->invoice_total_amount - $invoice->calculated_paid_amount
                        : $invoice->invoice_total_amount - $invoice->calculated_paid_amount;
                    }
                }
            }
        }

        return round($amount, 2);
    }

    public function getPipelineAttribute(): float
    {
      $amount = 0;

      $amount = Invoice::where('program_id', $this->id)
        ->whereDate('due_date', '>=', now())
        ->whereIn('financing_status', ['pending', 'submitted'])
        ->whereHas('paymentRequests', function ($query) {
          $query->whereIn('status', ['created']);
        })
        ->sum('calculated_total_amount');

      return round($amount, 2);
    }

    // public function getUtilizedAmountAttribute(): float
    // {
    //   $amount = 0;

    //   $invoices = Invoice::where('program_id', $this->id)->whereHas('paymentRequests', function ($query) {
    //     $query->whereIn('status', ['approved', 'paid']);
    //   })
    //     ->get();

    //   if ($this->programType) {
    //     if ($this->programType->name == 'Dealer Financing') {
    //       foreach ($invoices as $key => $invoice) {
    //         if ($invoice->disbursed_amount < $invoice->drawdown_amount) {
    //           $amount += $invoice->drawdown_amount - $invoice->paid_amount;
    //         } else {
    //           $amount += $invoice->disbursed_amount - $invoice->paid_amount;
    //         }
    //       }
    //     } else {
    //       foreach ($invoices as $key => $invoice) {
    //         if ($invoice->disbursed_amount < $invoice->invoice_total_amount) {
    //           $amount += $invoice->invoice_total_amount - $invoice->paid_amount;
    //         } else {
    //           $amount += $invoice->disbursed_amount - $invoice->paid_amount;
    //         }
    //       }
    //     }
    //   }

    //   return round($amount, 2);
    // }

    // public function getPipelineAmountAttribute(): float
    // {
    //   $amount = 0;

    //   $invoices = Invoice::where('program_id', $this->id)
    //     ->whereHas('paymentRequests', function ($query) {
    //       $query->whereIn('status', ['created']);
    //     })
    //     ->get();

    //   foreach ($invoices as $invoice) {
    //     if ($invoice->program->programType->name === 'Dealer Financing') {
    //       $amount += $invoice->drawdown_amount;
    //     } else {
    //       $amount += $invoice->invoice_total_amount;
    //     }
    //   }

    //   return round($amount, 2);
    // }

    public function changes()
    {
        return $this->hasMany(ProgramChange::class);
    }

}
