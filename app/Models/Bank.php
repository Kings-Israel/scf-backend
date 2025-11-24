<?php

namespace App\Models;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOffice\PhpSpreadsheet\Calculation\DateTimeExcel\Current;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat\Wizard\Currency;

class Bank extends Model
{
    use HasFactory, Searchable;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    protected $searchable = [
        'name',
        'email',
    ];

    protected static function booted()
    {
        $product_configurations = config('bank.programs_configurations');
        $repayment_priorities = config('bank.repayment_priorities');
        static::created(function ($model) use ($product_configurations, $repayment_priorities) {
            // Create Bank GL Accounts //

            // $model->withholdingTaxConfigurations()->create([
            //     'name' => 'TDS Net - TDS receivable GL',
            //     'branch_specific' => false
            // ]);

            // $model->withholdingTaxConfigurations()->create([
            //     'name' => 'TDS Net - TDS payable GL',
            //     'branch_specific' => false
            // ]);

            // $model->withholdingTaxConfigurations()->create([
            //     'name' => 'TDS Gross - TDS receivable GL',
            //     'branch_specific' => false
            // ]);

            $model->paymentAccounts()->create([
                'account_name' => 'Advanced Discount Account',
                'account_number' => 'Adv_Disc_Acc'
            ]);

            $model->paymentAccounts()->create([
                'account_name' => 'Fees Income Account',
                'account_number' => 'Acc_Fee_Inc'
            ]);

            $model->paymentAccounts()->create([
                'account_name' => 'Discount Receivable Account',
                'account_number' => 'Disc_Rec_Acc'
            ]);

            $model->paymentAccounts()->create([
                'account_name' => 'Discount Income Account',
                'account_number' => 'Acc_Disc_Inc'
            ]);

            $model->paymentAccounts()->create([
                'account_name' => 'Tax Income Account',
                'account_number' => 'Acc_Tax_Inc'
            ]);

            // Product Configurations
            $vendor_financing = ProgramType::where('name', Program::VENDOR_FINANCING)->first();
            $vendor_financing_receivable = ProgramCode::where('name', Program::VENDOR_FINANCING_RECEIVABLE)->first();
            $dealer_financing = ProgramType::where('name', Program::DEALER_FINANCING)->first();
            $factoring_with_recourse = ProgramCode::where('name', Program::FACTORING_WITH_RECOURSE)->first();
            $factoring_without_recourse = ProgramCode::where('name', Program::FACTORING_WITHOUT_RECOURSE)->first();

            foreach ($product_configurations as $key => $configuration) {
                if ($key == 'Vendor Financing') {
                    foreach ($configuration as $key => $config) {
                        foreach ($config as $conf) {
                            $model->productsConfiguration()->create([
                                'product_type_id' => $vendor_financing->id,
                                'product_code_id' => $key == 'Vendor Finance Receivable' ? $vendor_financing_receivable->id : null,
                                'section' => $key,
                                'name' => $conf
                            ]);
                        }
                    }
                }

                if ($key == 'Factoring With Recourse') {
                    foreach ($configuration as $conf) {
                        $model->productsConfiguration()->create([
                            'product_type_id' => $vendor_financing->id,
                            'product_code_id' => $factoring_with_recourse->id,
                            'section' => $key,
                            'name' => $conf
                        ]);
                    }
                }

                if ($key == 'Factoring Without Recourse') {
                    foreach ($configuration as $conf) {
                        $model->productsConfiguration()->create([
                            'product_type_id' => $vendor_financing->id,
                            'product_code_id' => $factoring_without_recourse->id,
                            'section' => $key,
                            'name' => $conf
                        ]);
                    }
                }

                if ($key == 'Dealer Financing') {
                    foreach ($configuration as $key => $config) {
                        $model->productsConfiguration()->create([
                            'product_type_id' => $dealer_financing->id,
                            'name' => $key,
                            'description' => array_key_exists('Description', $config) ? $config['Description'] : NULL,
                        ]);
                    }
                }
            }

            // Repayment priorities configuration
            foreach ($repayment_priorities as $key => $priority) {
                foreach ($priority as $value => $details) {
                    if ($key == 'Vendor Financing') {
                        $model->repaymentPriorities()->create([
                            'product_type_id' => $vendor_financing->id,
                            'particulars' => $value,
                            'premature_priority' => $details['priority'],
                        ]);
                    }

                    if ($key == 'Dealer Financing') {
                        $model->repaymentPriorities()->create([
                            'product_type_id' => $dealer_financing->id,
                            'particulars' => $value,
                            'premature_priority' => $details['priority'],
                        ]);
                    }
                }
            }

            $model->generalConfigurations()->create([
                'product_type_id' => $vendor_financing->id,
                'name' => 'payment reminder to anchor',
                'description' => 'No. of days before which reminder mail for invoices nearing due date will be sent to anchor.',
                'value' => '5',
                'input_type' => 'select-multiple',
                'input_options' => ["1","2","3","4","5","6","7","8","9","10"]
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $vendor_financing->id,
                'name' => 'send daily payment reminder for overdue loans',
                'description' => 'If selected Yes, an email reminder will be sent daily until payment is closed.',
                'value' => 'yes',
                'input_type' => 'checkbox',
                'input_options' => ['yes', 'no'],
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $vendor_financing->id,
                'name' => 'retain limit',
                'description' => 'Percentage mentioned here will be retained from the Vendor\'s Available Limit for handling of Discount Postings. Remaining amount will be available to the Vendor to request finance.',
                'value' => '0',
                'input_type' => 'number',
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $vendor_financing->id,
                'name' => 'maturity handling on weekend',
                'description' => 'Select when do you wish to mature the payment if it falls on a Weekend or Holiday.',
                'value' => 'no effect',
                'input_type' => 'select',
                'input_options' => ['prepone to previous working day', 'no effect', 'postpone to next working day'],
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $vendor_financing->id,
                'name' => 'allow finance if overdue',
                'description' => 'If set to NO, a vendor having any open overdue payment will not be allowed to take further finance',
                'value' => 'yes',
                'input_type' => 'checkbox',
                'input_options' => ['yes', 'no'],
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $vendor_financing->id,
                'name' => 'finance request approval',
                'value' => 'yes',
                'section' => 'Maker/Checker',
                'input_type' => 'checkbox',
                'input_options' => ['yes', 'no'],
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $vendor_financing->id,
                'name' => 'VF takeover transactions',
                'value' => 'no',
                'section' => 'Maker/Checker',
                'input_type' => 'checkbox',
                'input_options' => ['yes', 'no'],
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $dealer_financing->id,
                'name' => 'payment reminder to dealer',
                'description' => 'No. of days before which reminder mail for Drawdowns nearing Due date/Tenor end date will be sent to Dealers.',
                'value' => '5',
                'input_type' => 'select-multiple',
                'input_options' => ["1","2","3","4","5","6","7","8","9","10"]
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $dealer_financing->id,
                'name' => 'send daily payment reminder for overdue loans',
                'description' => 'If selected Yes, an email reminder will be sent daily until payment is closed.',
                'value' => 'yes',
                'input_type' => 'checkbox',
                'input_options' => ['yes', 'no'],
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $dealer_financing->id,
                'name' => 'tenor end discount posting',
                'description' => 'Should the discount be posted during Tenor end of the Drawdown or should wait till that month end to Post the Discount.',
                'value' => 'yes',
                'input_type' => 'checkbox',
                'input_options' => ['yes', 'no'],
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $dealer_financing->id,
                'name' => 'on closure posting',
                'description' => 'If Dealer\'s Repayment results into clearing the Drawdown amount (Principal), should discount on that Drawdown be posted immediately or should wait till that month end to Post the Discount.',
                'value' => 'yes',
                'input_type' => 'checkbox',
                'input_options' => ['yes', 'no'],
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $dealer_financing->id,
                'name' => 'mature drawdowns on limit expiry',
                'description' => 'If set to Yes, on Limit Expiry Date, all respective Drawdowns will be marked as matured.',
                'value' => 'yes',
                'input_type' => 'checkbox',
                'input_options' => ['yes', 'no'],
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $dealer_financing->id,
                'name' => 'mature adhoc drawdowns on limit expiry',
                'description' => 'If set to yes, On Limit Expiry, all respective payments will be marked as matured.',
                'value' => 'yes',
                'input_type' => 'checkbox',
                'input_options' => ['yes', 'no'],
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $dealer_financing->id,
                'name' => 'allow repayment against drawdown level',
                'description' => 'If set to Yes, give option at Program mapping level whether the OD Repayment will be done at Drawdown level or at OD level',
                'value' => 'yes',
                'input_type' => 'checkbox',
                'input_options' => ['yes', 'no'],
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $dealer_financing->id,
                'name' => 'round off repayments',
                'description' => 'Amount mentioned here will be adjusted when the Dealer makes repayment. Recommended value has to be less than 1',
                'value' => '0',
                'input_type' => 'number',
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $dealer_financing->id,
                'name' => 'retain limit',
                'description' => 'Percentage mentioned here will be retained from the Dealer\'s Available Limit for handling of Discount Postings. Remaining amount will be available to the Dealer to request finance.',
                'value' => '0',
                'input_type' => 'number',
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $dealer_financing->id,
                'name' => 'maturity handling on weekend',
                'description' => 'Select when do you wish to mature the payment if it falls on a Weekend or Holiday.',
                'value' => 'no effect',
                'input_type' => 'select',
                'input_options' => ['prepone to previous working day', 'no effect', 'postpone to next working day'],
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $dealer_financing->id,
                'name' => 'days before penal',
                'value' => '0',
                'input_type' => 'number',
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $dealer_financing->id,
                'name' => 'finance request approval',
                'value' => 'yes',
                'section' => 'Maker/Checker',
                'input_type' => 'checkbox',
                'input_options' => ['yes', 'no'],
            ]);

            $model->generalConfigurations()->create([
                'product_type_id' => $dealer_financing->id,
                'name' => 'DF takeover transactions',
                'value' => 'no',
                'section' => 'Maker/Checker',
                'input_type' => 'checkbox',
                'input_options' => ['yes', 'no'],
            ]);

            $admin_configuration = $model->adminConfiguration;
            // If no default currency is set, set it to KES

            $kes = Currencies::where('name', 'Kenyan Shilling')->first();

            if ($admin_configuration) {
                $default_currency = $admin_configuration->defaultCurrency;
                if (!$default_currency) {
                    // Set Default currency as KES
                    $admin_configuration->update([
                        'defaultCurrency' => $kes->id
                    ]);
                }

                // // Add Conversion rates against the default currency.
                // $currency = explode(',', str_replace("\"", "", $model->adminConfiguration?->selectedCurrencyIds));

                // $currencies = Currencies::whereIn('id', $currency)->where('id', '!=', $admin_configuration->defaultCurrency)->get();

                // $default_currency_code = Currencies::find($admin_configuration->defaultCurrency);

                // foreach ($currencies as $currency) {
                //     $model->conversionRates()->create([
                //         'from_currency' => $currency->code,
                //         'to_currency' => $default_currency_code->code,
                //         'rate' => 0
                //     ]);
                // }
            } else {
                // Create admin configuration
                $model->adminConfiguration()->create([
                    'defaultCurrency' => $kes->id,
                    'product_type' => 'vendor_financing,factoring,dealer_financing',
                    'page_title' => $model->name
                ]);
            }
        });
    }

    /**
     * Get the maker checker status
     *
     * @return bool
     */
    public function getMakerCheckerStatusAttribute()
    {
        if (auth()->check()) {
            if (auth()->id() == $this->created_by && $this->approval_status === 'pending') {
                return false;
            }

            return true;
        }

        return false;
    }

    /**
     * Get the url
     *
     * @param  string  $value
     * @return string
     */
    public function getUrlAttribute($value)
    {
        return config('app.bank_url') . '/' . $value;
    }

    /**
     * The users that belong to the Bank
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bank_users');
    }

    /**
     * Get all of the companies for the Bank
     */
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }

    /**
     * Get all of the programs for the Bank
     */
    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    /**
     * Get all of the requiredDocuments for the Bank
     */
    public function requiredDocuments(): HasMany
    {
        return $this->hasMany(BankDocument::class);
    }

    /**
     * Get all of the paymentAccounts for the Bank
     */
    public function paymentAccounts(): HasMany
    {
        return $this->hasMany(BankPaymentAccount::class);
    }
    /**
     * Get the admin associated with the Bank
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function Admin(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'contact_person_id',);
    }

    /**
     * Get all of the withholdingTaxConfigurations for the Bank
     */
    public function withholdingTaxConfigurations(): HasMany
    {
        return $this->hasMany(BankWithholdingTaxConfiguration::class);
    }

    /**
     * Get all of the productsConfiguration for the Bank
     */
    public function productsConfiguration(): HasMany
    {
        return $this->hasMany(BankProductsConfiguration::class);
    }

    /**
     * Get all of the generalConfigurations for the Bank
     */
    public function generalConfigurations(): HasMany
    {
        return $this->hasMany(BankGeneralProductConfiguration::class);
    }

    /**
     * Get all of the repaymentPriorities for the Bank
     */
    public function repaymentPriorities(): HasMany
    {
        return $this->hasMany(BankProductRepaymentPriority::class);
    }

    /**
     * Get the adminConfiguration associated with the Bank
     */
    public function adminConfiguration(): HasOne
    {
        return $this->hasOne(AdminBankConfigurations::class, 'bank_id', 'id');
    }

    public function bankUsers(): HasMany
    {
        return $this->hasMany(BankUser::class);
    }

    /**
     * Get all of the converstionRates for the Bank
     */
    public function conversionRates(): HasMany
    {
        return $this->hasMany(BankConvertionRate::class);
    }
}
