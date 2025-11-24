<?php

namespace App\Models;

use App\Traits\Searchable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Invoice extends Model implements HasMedia
{
    use HasFactory, Searchable, InteractsWithMedia;

    const FRONT_ENDED = 'Front Ended';
    const REAR_ENDED = 'Rear Ended';

    const WITH_RECOURSE = 'With Recourse';
    const WITHOUT_RECOURSE = 'Without Recourse';

    const ANCHOR_DISCOUNT_BEARING = 'Anchor Discount Bearing';
    const VENDOR_DISCOUNT_BEARING = 'Vendor Discount Bearing';
    const BUYER_DISCOUNT_BEARING = 'Buyer Discount Bearing';
    const DEALER_DISCOUNT_BEARING = 'Dealer Discount Bearing';

    const ANCHOR_FEE_BEARING = 'Anchor Fee Bearing';
    const VENDOR_FEE_BEARING = 'Vendor Fee Bearing';
    const BUYER_FEE_BEARING = 'Buyer Fee Bearing';
    const DEALER_FEE_BEARING = 'Dealer Fee Bearing';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    protected $appends = ['paid_amount', 'balance', 'total', 'total_invoice_discount', 'total_invoice_taxes', 'total_invoice_fees'];

    /**
     * Get the program that owns the Invoice
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * Get the company that owns the Invoice
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get all of the invoiceItems for the Invoice
     */
    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * Get all of the invoiceFees for the Invoice
     */
    public function invoiceFees(): HasMany
    {
        return $this->hasMany(InvoiceFee::class);
    }

    /**
     * Get all of the invoiceTaxes for the Invoice
     */
    public function invoiceTaxes(): HasMany
    {
        return $this->hasMany(InvoiceTax::class);
    }

    /**
     * Get all of the invoiceDiscounts for the Invoice
     */
    public function invoiceDiscounts(): HasMany
    {
        return $this->hasMany(InvoiceDiscount::class);
    }

    /**
     * Get the buyer that owns the Invoice
     */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'buyer_id', 'id');
    }

    /**
     * Get all of the paymentRequests for the Invoice
     */
    public function paymentRequests(): HasMany
    {
        return $this->hasMany(PaymentRequest::class);
    }

    /**
     * Get all of the payments for the Invoice
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Get the purchaseOrder that owns the Invoice
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function getDiscountAttribute()
    {
      $amount = 0;

      if ($this->paymentRequests->count() > 0) {
        $amount = PaymentRequestAccount::whereHas('paymentRequest', function ($query) {
                $query->where('invoice_id', $this->id);
            })
            ->whereDate('created_at', '<', Carbon::parse($this->due_date))
            ->where('type', 'discount')
            ->sum('amount');
      }

      return round($amount, 2);
    }

    public function getProgramFeesAttribute()
    {
        $amount = 0;

        $amount = PaymentRequestAccount::whereHas('paymentRequest', function ($q) {
            $q->where('invoice_id', $this->id);
        })
            ->whereDate('created_at', '<', Carbon::parse($this->due_date))
            ->whereIn('type', ['program_fees', 'program_fees_taxes', 'tax_on_fees', 'tax_on_discount'])
            ->sum('amount');

        return round($amount, 2);
    }

    public function getDaysPastDueAttribute()
    {
        if ($this->financing_status === 'financed' && now()->greaterThan(Carbon::parse($this->due_date))) {
        return now()->diffInDays(Carbon::parse($this->due_date));
        }

        return 0;
    }

    public function getEligibleForFinanceAttribute()
    {
        if ($this->eligibility) {
        $amount = ($this->eligibility / 100) * $this->invoice_total_amount;
        } else {
        if ($this->program->programType->name == Program::DEALER_FINANCING) {
            $vendor_configuration = ProgramVendorConfiguration::where('company_id', '=', $this->company_id)
            ->where('program_id', $this->program_id)
            ->first();
        } else {
            if ($this->program->programCode->name == Program::VENDOR_FINANCING_RECEIVABLE) {
            $vendor_configuration = ProgramVendorConfiguration::where('company_id', '=', $this->company_id)
                ->where('program_id', $this->program_id)
                ->first();
            } else {
            $vendor_configuration = ProgramVendorConfiguration::where('company_id', '=', $this->company_id)
                ->where('buyer_id', $this->buyer_id)
                ->where('program_id', $this->program_id)
                ->first();
            }
        }

        $amount = ($vendor_configuration?->eligibility / 100) * $this->invoice_total_amount;
        }

        return round($amount, 2);
    }

    // Used in calculation of balance of invoice
    public function getOverdueAmountAttribute()
    {
        $amount = 0;

        if ($this->financing_status == 'financed' || $this->financing_status == 'closed') {
        // Get payments requests that were created past the due date
        $amount = PaymentRequest::where('invoice_id', $this->id)
            ->whereDate('created_at', '>', Carbon::parse($this->due_date))
            ->whereIn('status', ['approved', 'created'])
            ->sum('amount');
        }

        return round($amount, 2);
    }

    // Calculation for general over due amount
    public function getOverdueAttribute()
    {
        $amount = 0;

        if ($this->financing_status == 'financed' || $this->financing_status == 'closed') {
        // Get payments requests that were created past the due date
        $amount = PaymentRequest::where('invoice_id', $this->id)
            ->whereDate('created_at', '>', Carbon::parse($this->due_date))
            ->whereIn('status', ['approved', 'created', 'paid'])
            ->sum('amount');
        }

        return round($amount, 2);
    }

    public function getTotalInvoiceDiscountAttribute(): float
    {
      $total_invoice_discount = 0;

      foreach ($this->invoiceDiscounts as $invoice_discount) {
        if (!$invoice_discount->invoiceItem) {
          if ($invoice_discount->type == 'percentage') {
            $total_invoice_discount += ($invoice_discount->value / 100) * $this->total;
          } else {
            $total_invoice_discount += $invoice_discount->value;
          }
        } else {
          // Calculate invoice discount on item
          $item_total = $invoice_discount->invoiceItem->quantity * $invoice_discount->invoiceItem->price_per_quantity;
          if ($invoice_discount->type == 'percentage') {
            $total_invoice_discount += ($invoice_discount->value / 100) * $item_total;
          } else {
            $total_invoice_discount += $invoice_discount->value;
          }
        }
      }

      return round($total_invoice_discount, 2);
    }

    public function getInvoiceTotalAmountAttribute(): float
    {
      return round(
        $this->total + $this->total_invoice_taxes - $this->total_invoice_fees - $this->total_invoice_discount,
        2
      );
    }

    public function getTotalAttribute(): float
    {
        $amount = 0;

        if ($this->total_amount) {
            $amount = $this->total_amount;
        } else {
            foreach ($this->invoiceItems as $invoice_item) {
                $amount += $invoice_item->quantity * $invoice_item->price_per_quantity;
            }
        }

        return $amount;
    }

    /**
     * Get the requested amount
     *
     * @param  string  $value
     * @return string
     */
    public function getRequestedAmountAttribute()
    {
        if ($this->paymentRequests->count() > 0) {
            return $this->paymentRequests->first()->amount;
        }

        return 0;
    }

    /**
     * Get the request fees
     *
     * @param  string  $value
     * @return string
     */
    public function getPaymentRequestFeesAttribute()
    {
        $amount = 0;

      if ($this->paymentRequests->count() > 0) {
        $amount = PaymentRequestAccount::whereHas('paymentRequest', function ($query) {
                $query->where('invoice_id', $this->id);
            })
            ->whereIn('type', ['program_fees', 'tax_on_fees', 'program_fees_taxes', 'tax_on_discount'])
            ->sum('amount');
      }

      return round($amount, 2);
    }

    public function getTotalInvoiceTaxesAttribute(): float
    {
        $taxes = 0;

        foreach ($this->invoiceTaxes as $tax) {
            $taxes += $tax->value;
        }

        return $taxes;
    }

    public function getTotalInvoiceFeesAttribute(): float
    {
        $deductions = 0;

        foreach ($this->invoiceFees as $fee) {
            $deductions += $fee->amount;
        }

        return $deductions;
    }

    public function getPaidAmountAttribute(): float
    {
        $amount = 0;

        foreach ($this->payments as $payment) {
            $amount += $payment->amount;
        }

        return $amount;
    }

    public function getBalanceAttribute(): float
    {
        $amount = 0;

        if ($this->financing_status == 'financed') {
        if ($this->program->programType->name == Program::DEALER_FINANCING) {
            if ($this->discount_charge_type == Invoice::FRONT_ENDED) {
            // Front ended
            $amount = $this->drawdown_amount;
            } else {
            // Rear ended
            $amount = $this->disbursed_amount + $this->discount;
            }

            if ($this->fee_charge_type == Invoice::REAR_ENDED) {
            $amount = $amount + $this->program_fees;
            }
        } else {
            if ($this->discount_charge_type == Invoice::FRONT_ENDED) {
            // Front ended
            $amount = $this->invoice_total_amount;
            } else {
            // Rear ended
            $amount = $this->disbursed_amount + $this->discount;
            }

            if ($this->fee_charge_type == Invoice::REAR_ENDED) {
            $amount = $amount + $this->program_fees;
            }
        }

        $amount = $amount + $this->overdue_amount - $this->paid_amount;
        }

        return round($amount, 2);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function approvals()
    {
        return $this->hasMany(InvoiceApproval::class, 'invoice_id')->with('user');
    }


    public function getApprovalStageAttribute()
    {
        $status = '';
        if (Carbon::parse($this->due_date)->lessThan(now()->subDay())) {
            if ($this->financing_status == 'closed') {
                $status = $this->financing_status;
            } else {
                $status = 'overdue';
            }
        } elseif (
        $this->financing_status == 'financed' &&
        Carbon::parse($this->due_date)->greaterThanOrEqualTo(now()->format('Y-m-d'))
        ) {
        $status = 'disbursed';
        } elseif ($this->financing_status == 'closed') {
        $status = 'closed';
        } else {
        if ($this->status === 'submitted') {
            $anchor_approvals_count = $this->approvals()->count();
            if ($this->program->programType->name == Program::VENDOR_FINANCING) {
            $invoice_setting = $this->company->invoiceSetting;
            if ($this->program->programCode->name == Program::VENDOR_FINANCING_RECEIVABLE) {
                if ($invoice_setting) {
                if (!$invoice_setting->maker_checker_creating_updating) {
                    if ($anchor_approvals_count == 1) {
                    $status = 'pending maker';
                    } elseif ($anchor_approvals_count >= 2) {
                    $status = 'pending checker';
                    } else {
                    $status = $this->status;
                    }
                } else {
                    if ($anchor_approvals_count < 3) {
                    $status = 'pending maker';
                    } elseif ($anchor_approvals_count >= 3) {
                    $status = 'pending checker';
                    } else {
                    $status = $this->status;
                    }
                }
                } else {
                if ($anchor_approvals_count == 0) {
                    $status = 'pending maker';
                } elseif ($anchor_approvals_count >= 1) {
                    $status = 'pending checker';
                } else {
                    $status = $this->status;
                }
                }
            }
            if (
                $this->program->programCode->name == Program::FACTORING_WITH_RECOURSE ||
                $this->program->programCode->name == Program::FACTORING_WITHOUT_RECOURSE
            ) {
                if ($invoice_setting) {
                if (!$invoice_setting->maker_checker_creating_updating) {
                    if ($anchor_approvals_count == 1) {
                    $status = 'pending maker';
                    } elseif ($anchor_approvals_count >= 2) {
                    $status = 'pending checker';
                    } else {
                    $status = $this->status;
                    }
                } else {
                    if ($anchor_approvals_count <= 2) {
                    $status = 'pending maker';
                    } elseif ($anchor_approvals_count > 2) {
                    $status = 'pending checker';
                    } else {
                    $status = $this->status;
                    }
                }
                } else {
                if ($anchor_approvals_count == 0) {
                    $status = 'pending maker';
                } elseif ($anchor_approvals_count >= 1) {
                    $status = 'pending checker';
                } else {
                    $status = $this->status;
                }
                }
            }
            } else {
            if ($anchor_approvals_count > 0) {
                $status = 'pending checker';
            } else {
                $status = 'pending maker';
            }
            }
        } elseif ($this->status == 'disbursed') {
            if (Carbon::parse($this->due_date)->lessThan(now()->subDay())) {
            $status = 'overdue';
            } elseif ($this->financing_status == 'closed') {
            $status = 'closed';
            } else {
            $status = $this->status;
            }
        } elseif ($this->status == 'denied') {
            if ($this->approvals->count() == 0) {
            $status = 'internal reject';
            } else {
            $status = $this->status;
            }
        } else {
            if (Carbon::parse($this->due_date)->lessThan(now()->subDay())) {
            $status = 'overdue';
            } else {
            $status = $this->status;
            }
        }
        }

        return Str::headline($status);
    }

    /**
     * Scope a query to only include vendorFinancing
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVendorFinancing($query)
    {
        return $query->whereHas('program', function ($query) {
        $query
            ->whereHas('programType', fn($query) => $query->where('name', Program::VENDOR_FINANCING))
            ->whereHas('programCode', fn($query) => $query->where('name', Program::VENDOR_FINANCING_RECEIVABLE));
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
        return $query->whereHas('program', function ($query) {
        $query
            ->whereHas(
            'programCode',
            fn($query) => $query->whereIn('name', [Program::FACTORING_WITH_RECOURSE, Program::FACTORING_WITHOUT_RECOURSE])
            );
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
        return $query->whereHas('program', function ($query) {
            $query->whereHas('programType', fn($query) => $query->where('name', Program::DEALER_FINANCING));
        });
    }

    public function getTaxPercentage($tax_amount)
    {
        return round(($tax_amount / $this->total + $this->total_invoice_taxes - $this->total_invoice_discount) * 100, 2);
    }
}
