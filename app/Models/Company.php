<?php

namespace App\Models;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Oddvalue\LaravelDrafts\Concerns\HasDrafts;
use Spatie\Permission\Traits\HasRoles;
use Carbon\Carbon;

class Company extends Model
{
    use HasFactory, HasRoles, Searchable, HasDrafts;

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
    protected $appends = ['total_program_limit'];

    protected $searchable = [
        'name',
        'unique_identification_number',
        'branch_code',
        'business_identification_number',
        'organization_type',
        'customer_type',
        'bank.name',
    ];

    public function companyUsers()
    {
        return $this->hasMany(CompanyUser::class);
    }


    /**
     * Get the bank that owns the Company
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * The users that belong to the Company
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_users', 'user_id', 'company_id');
    }

    /**
     * Get all of the documents for the Company
     */
    public function documents(): HasMany
    {
        return $this->hasMany(CompanyDocument::class);
    }

    /**
     * Get all of the requestedDocuments for the Company
     */
    public function requestedDocuments(): HasMany
    {
        return $this->hasMany(RequestDocument::class);
    }

    /**
     * Get the pipeline associated with the Company
     */
    public function pipeline(): HasOne
    {
        return $this->hasOne(Pipeline::class, 'id', 'pipeline_id');
    }

    /**
   * Get all of the invoices for the Company
   */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Get all of the relationshipManagers for the Company
     */
    public function relationshipManagers(): HasMany
    {
        return $this->hasMany(CompanyRelationshipManager::class);
    }

    /**
     * The roles that belong to the Company
     */
    public function roles(): HasManyThrough
    {
      return $this->hasManyThrough(ProgramRole::class, ProgramCompanyRole::class, 'company_id', 'id', 'id', 'role_id')
      ->whereHas('programs', function ($query) {
        $query->where('programs.is_published', true);
      });
    }

    public function programs(): BelongsToMany
    {
      return $this->belongsToMany(Program::class, 'program_company_roles', 'company_id', 'program_id');
    }

    public function bankDetails(): HasMany
    {
      return $this->hasMany(CompanyBank::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function changes()
    {
        return $this->hasMany(CompanyChange::class); // Adjust the model name if necessary
    }

    public function getPublishedAtAttribute($value)
    {
        return Carbon::parse($value)->format('M d Y, h:i A');
    }

    public function scopeAnchor($query)
    {
      return $query->where('approval_status', 'approved')
        ->where('status', 'active')
        ->whereHas('roles', function ($query) {
          $query->where('name', 'anchor');
        })
        ->whereHas('programs', function ($query) {
          $query->whereHas('programCode', function ($query) {
            $query->where('name', 'Vendor Financing Receivable');
          });
        });
    }

    /**
     * Scope a query to only include companies in factoring programs
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeAnchorFactoring($query)
    {
      return $query->where('approval_status', 'approved')
        ->where('status', 'active')
        ->whereHas('roles', function ($query) {
          $query->where('name', 'anchor');
        })
        ->whereHas('programs', function ($query) {
          $query->whereHas('programCode', function ($query) {
            $query->where('name', 'Factoring With Recourse')
              ->orWhere('name', 'Factoring Without Recourse');
          });
        });
    }

    /**
     * Scope a query to only include companies with anchor role
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVendor($query)
    {
      return $query->where('approval_status', 'approved')
        ->where('status', 'active')
        ->whereHas('roles', function ($query) {
          $query->where('name', 'vendor');
        })
        ->whereHas('programs', function ($query) {
          $query->whereHas('programCode', function ($query) {
            $query->where('name', 'Vendor Financing Receivable');
          });
        });
    }

    /**
     * Scope a query to only include companies in dealer financing programs
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeDealerFinancing($query)
    {
      return $query->where('approval_status', 'approved')
        ->where('status', 'active')
        ->whereHas('roles', function ($query) {
          $query->where('name', 'anchor');
        })
        ->whereHas('programs', function ($query) {
          $query->whereHas('programType', function ($query) {
            $query->where('name', 'Dealer Financing');
          });
        });
    }

    /**
     * Scope a query to only include companies with buyer role
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeBuyerFactoring($query)
    {
      return $query->where('approval_status', 'approved')
        ->where('status', 'active')
        ->whereHas('roles', function ($query) {
          $query->where('name', 'buyer');
        })
        ->whereHas('programs', function ($query) {
          $query->whereHas('programCode', function ($query) {
            $query->where('name', 'Factoring With Recourse')
              ->orWhere('name', 'Factoring Without Recourse');
          });
        });
    }

    /**
     * Scope a query to only include companies with dealer role
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeBuyer($query)
    {
      return $query->where('approval_status', 'approved')
        ->where('status', 'active')
        ->whereHas('roles', function ($query) {
          $query->where('name', 'dealer');
        })
        ->whereHas('programs', function ($query) {
          $query->whereHas('programType', function ($query) {
            $query->where('name', 'Dealer Financing');
          });
        });
    }

    /**
     * Get the createdBy that owns the Company
     */
    public function createdBy(): BelongsTo
    {
      return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * Get the can view companies
     *
     * @param  string  $value
     * @return string
     */
    public function getCanViewAttribute()
    {
      if (auth()->check()) {
        return auth()->user()->hasPermissionTo('View Companies');
      }

      return false;
    }

    /**
     * Get the can edit companies
     *
     * @param  string  $value
     * @return string
     */
    public function getCanEditAttribute()
    {
      if (auth()->check()) {
        return auth()->user()->hasPermissionTo('Add/Edit Companies');
      }

      return false;
    }

    /**
     * Get the can activate companies
     *
     * @param  string  $value
     * @return string
     */
    public function getCanActivateAttribute()
    {
      if (auth()->check()) {
        return auth()->user()->hasPermissionTo('Activate/Deactivate Companies');
      }

      return false;
    }

    /**
     * Get the can activate companies
     *
     * @param  string  $value
     * @return string
     */
    public function getCanApproveAttribute()
    {
      if (auth()->check()) {
        return ($this->approval_status == 'pending') && auth()->user()->hasPermissionTo('Activate/Deactivate Companies') && $this->created_by != auth()->id();
      }

      return false;
    }

    public function getProgramLimit(Program $program, Company $buyer = NULL)
    {
      if ($program->programType->name == 'Dealer Financing') {
        return $this->programConfigurations()->where('program_id', $program->id)->first()->sanctioned_limit;
      } else {
        if ($program->programCode->name == 'Vendor Financing Receivable') {
          return $this->programConfigurations()->where('program_id', $program->id)->first()->sanctioned_limit;
        } else {
          return $program->vendorConfigurations()->where('buyer_id', $buyer->id)->first()->sanctioned_limit;
        }
      }
    }

    public function getUtilizedAmount(Program $program)
    {
      $amount = 0;

      if ($program->programType->name == 'Vendor Financing') {
        if ($program->programCode->name == 'Vendor Financing Receivable') {
          $invoices = Invoice::where('company_id', $this->id)
            ->where('program_id', $program->id)
            ->whereHas('paymentRequests', function ($query) {
              $query->whereIn('status', ['approved', 'paid']);
            })
            ->get();
        } else {
          $invoices = Invoice::where('buyer_id', $this->id)
            ->whereHas('paymentRequests', function ($query) {
              $query->whereIn('status', ['approved', 'paid']);
            })
            ->where('program_id', $program->id)
            ->get();
        }

        foreach ($invoices as $invoice) {
          if ($invoice->disbursed_amount < $invoice->invoice_total_amount) {
            $amount += $invoice->invoice_total_amount - $invoice->paid_amount;
          } else {
            $amount += $invoice->disbursed_amount - $invoice->paid_amount;
          }
        }
      } else {
        $invoices = Invoice::where('company_id', $this->id)
          ->where('program_id', $program->id)
          ->whereHas('paymentRequests', function ($query) {
            $query->whereIn('status', ['approved', 'paid']);
          })
          ->get();

        foreach ($invoices as $key => $invoice) {
          if ($invoice->disbursed_amount < $invoice->drawdown_amount) {
            $amount += $invoice->drawdown_amount - $invoice->paid_amount;
          } else {
            $amount += $invoice->disbursed_amount - $invoice->paid_amount;
          }
        }
      }


      return round($amount, 2);
    }

    public function resolveApprovalStatus(): string
    {
      switch ($this->approval_status) {
        case 'pending':
          return 'bg-label-primary';
          break;
        case 'approved':
          return 'bg-label-success';
          break;
        case 'rejected':
          return 'bg-label-danger';
          break;
        default:
          return 'bg-label-secondary';
          break;
      }
    }

    public function resolveStatus(): string
    {
      switch ($this->approval_status) {
        case 'active':
          return 'bg-label-primary';
          break;
        case 'inactive':
          return 'bg-label-secondary';
          break;
        default:
          return 'bg-label-primary';
          break;
      }
    }

    public function IsMappedToProgram(): bool
    {
      if ($this->roles()->exists()) {
        return true;
      }

      return false;
    }

    public function utilizedPercentage(Program $program): float
    {
      $invoices = Invoice::where('company_id', $this->id)
        ->where('program_id', $program->id)
        ->where('financing_status', 'financed')
        ->sum('disbursed_amount');

      if ($program->vendorConfigurations->where('company_id', $this->id)->first()) {
        return round(($invoices / $program->vendorConfigurations->where('company_id', $this->id)->first()->sanctioned_limit) * 100, 2);
      }

      return 0;
    }

    public function daysPastDue(Program $program)
    {
      $days = 0;

      $invoices = Invoice::where(['program_id' => $program->id, 'company_id' => $this->id])
        ->whereDate('due_date', '<', now()->format('Y-m-d'))
        ->where('financing_status', 'financed')
        ->get();

      foreach ($invoices as $invoice) {
        $days += $invoice->days_past_due;
      }

      return $days;
    }

    public function overdueAmount(Program $program)
    {
      $amount = 0;

      $invoices = Invoice::where(['program_id' => $program->id, 'company_id' => $this->id])
        ->whereDate('due_date', '<', now())
        ->where('financing_status', 'financed')
        ->get();

      foreach ($invoices as $invoice) {
        $amount += $invoice->overdue_amount;
      }

      return round($amount, 2);
    }

    /**
     * Get the default currency from Bank
     * @return string
     */
    public function getDefaultCurrencyAttribute()
    {
      $currency = 'KES';

      if ($this->bank && $this->bank->adminConfiguration) {
        if ($this->bank->adminConfiguration->defaultCurrency) {
          $currency = Currency::find($this->bank->adminConfiguration->defaultCurrency)->code;
        } elseif ($this->bank->adminConfiguration->selectedCurrencyIds) {
          $currency = Currency::find(explode(',', str_replace("\"", "", $this->bank->adminConfiguration->selectedCurrencyIds))[0])->code;
        }
      }

      return $currency;
    }

    public function getTotalProgramLimitAttribute()
    {
      $total_amount = 0;

      $programs = $this->programs;

      if ($programs->count() > 0) {
        $config = ProgramVendorConfiguration::where(function ($query) {
          $query->where('company_id', $this->id)
            ->orWhere('buyer_id', $this->id);
        })
          ->count();

        if ($config > 0) {
          foreach ($programs as $program) {
            if ($program->programType->name == 'Vendor Financing') {
              if ($program->programCode->name == 'Vendor Financing Receivable') {
                $total_amount += ProgramVendorConfiguration::where('company_id', $this->id)->where('program_id', $program->id)->sum('sanctioned_limit');
              } else {
                $total_amount += ProgramVendorConfiguration::where('program_id', $program->id)->where('buyer_id', $this->id)->sum('sanctioned_limit');
              }
            } else {
              $total_amount += ProgramVendorConfiguration::where('company_id', $this->id)->where('program_id', $program->id)->sum('sanctioned_limit');
            }
          }
        }
      }

      return round($total_amount, 2);
    }

    public function getCanBlockAttribute()
    {
      if (auth()->check()) {
        if (auth()->user()->hasPermissionTo('Block/Unblock Companies')) {
          return true;
        } else {
          return false;
        }
      } else {
        return false;
      }
    }

    public function hasOverdueInvoices()
    {
      $invoices = Invoice::where('company_id', $this->id)
        ->where('financing_status', 'financed')
        ->whereDate('due_date', '<', now()->format('Y-m-d'))
        ->count();

      return $invoices > 0 ? true : false;
    }

    public function utilizedAmount(Program $program): float
    {
        $amount = 0;

        if ($program->programType->name == Program::VENDOR_FINANCING) {
        if ($program->programCode->name == Program::VENDOR_FINANCING_RECEIVABLE) {
            $invoices = Invoice::where('company_id', $this->id)
            ->where('program_id', $program->id)
            ->whereIn('financing_status', ['financed', 'pending'])
            ->whereHas('paymentRequests', function ($query) {
                $query->whereIn('status', ['approved', 'paid']);
            })
            ->get();
        } else {
            $invoices = Invoice::where('buyer_id', $this->id)
            ->whereHas('paymentRequests', function ($query) {
                $query->whereIn('status', ['approved', 'paid']);
            })
            ->whereIn('financing_status', ['financed', 'pending'])
            ->where('program_id', $program->id)
            ->get();
        }
        foreach ($invoices as $invoice) {
            if ($invoice->financing_status == 'financed') {
            $amount += $invoice->disbursed_amount - $invoice->calculated_paid_amount;
            } else {
            $amount += $invoice->eligibility
                ? ($invoice->eligibility / 100) * $invoice->invoice_total_amount - $invoice->calculated_paid_amount
                : $invoice->invoice_total_amount - $invoice->calculated_paid_amount;
            }
            // if ($invoice->disbursed_amount < $invoice->invoice_total_amount) {
            //   $amount += $invoice->invoice_total_amount - $invoice->calculated_paid_amount;
            // } else {
            //   $amount += $invoice->disbursed_amount - $invoice->calculated_paid_amount;
            // }
        }
        } else {
        $invoices = Invoice::where('company_id', $this->id)
            ->where('program_id', $program->id)
            ->whereIn('financing_status', ['financed', 'pending'])
            ->whereHas('paymentRequests', function ($query) {
            $query->whereIn('status', ['approved', 'paid']);
            })
            ->get();

        foreach ($invoices as $key => $invoice) {
            // if ($invoice->disbursed_amount < $invoice->drawdown_amount) {
            //   $amount += $invoice->drawdown_amount - $invoice->calculated_paid_amount;
            // } else {
            //   $amount += $invoice->disbursed_amount - $invoice->calculated_paid_amount;
            // }
            if ($invoice->financing_status == 'financed') {
            $amount += $invoice->disbursed_amount - $invoice->calculated_paid_amount;
            } else {
            $amount += $invoice->drawdown_amount - $invoice->calculated_paid_amount;
            }
        }
        }

        return round($amount, 2);
    }

    public function pipelineAmount(Program $program): float
    {
        $amount = 0;

        if ($program->programType->name == Program::DEALER_FINANCING) {
        $amount += Invoice::where('company_id', $this->id)
            ->whereDate('due_date', '>=', now()->format('Y-m-d'))
            ->whereIn('financing_status', ['pending', 'submitted'])
            ->where('program_id', $program->id)
            ->whereHas('paymentRequests', function ($query) {
            $query->whereIn('status', ['created']);
            })
            ->sum('calculated_total_amount');
        } else {
        if ($program->programCode->name == Program::VENDOR_FINANCING_RECEIVABLE) {
            $amount += Invoice::where('company_id', $this->id)
            ->whereDate('due_date', '>=', now()->format('Y-m-d'))
            ->whereIn('financing_status', ['pending', 'submitted'])
            ->where('program_id', $program->id)
            ->whereHas('paymentRequests', function ($query) {
                $query->whereIn('status', ['created']);
            })
            ->sum('calculated_total_amount');
        } else {
            $amount += Invoice::where('buyer_id', $this->id)
            ->whereDate('due_date', '>=', now()->format('Y-m-d'))
            ->whereIn('financing_status', ['pending', 'submitted'])
            ->where('program_id', $program->id)
            ->whereHas('paymentRequests', function ($query) {
                $query->whereIn('status', ['created']);
            })
            ->sum('calculated_total_amount');
        }
        }

        return round($amount, 2);
    }

}
