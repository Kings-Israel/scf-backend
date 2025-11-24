<?php

namespace App\Http\Controllers;

use App\Http\Resources\AssociationContactResource;
use App\Http\Resources\BankDocumentResource;
use App\Http\Resources\BankResource;
use App\Http\Resources\BankUserUIResource;
use App\Jobs\SendMail;
use App\Models\Bank;
use App\Models\BankDocument;
use App\Models\BankUser;
use App\Models\AdminBankConfigurations;
use App\Models\PermissionData;
use App\Models\User;
use App\Models\BankBaseRates;
use App\Models\BaseRates;
use App\Models\Currencies;
use App\Models\BankTaxRates;
use App\Models\Taxes;
use App\Models\BankUserManuals;
use App\Models\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;
use App\Models\BankMasterList;
use Illuminate\Support\Facades\Mail;
use App\Mail\BankStatusChanged;
use App\Models\SystemConfigurations;
use App\Helpers\NotificationHelper;
use App\Mail\BankUserMapped;
use App\Models\CompanyUser;
use App\Models\Document;
use App\Models\NoaTemplates;
use App\Models\Pipeline;
use App\Models\PipelineProduct;
use App\Models\ProgramCompanyRole;
use App\Models\ProgramRole;
use App\Models\UploadDocument;
use Illuminate\Support\Facades\Auth;

class BankController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage');
        $page = $request->query('page', 1);
        $fdate = $request->query('date');
        $user = $request->query('user_id');
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = Bank::query();

        if ($itemsPerPage) {
            // Search functionality
            if (!is_null($searchQuery)) {
                $query->search('%' . $searchQuery . '%');
            }

            // Filter by status
            if (!is_null($selectedStatus)) {
                if ($selectedStatus === 'active') {
                    $query->where('status', 'active')
                        ->where(function ($q) {
                            $q->whereNull('approval_status')
                                ->orWhere('approval_status', '<>', 'pending');
                        });
                } elseif ($selectedStatus === 'inactive') {
                    $query->where('status', 'inactive')
                        ->where(function ($q) {
                            $q->whereNull('approval_status')
                                ->orWhere('approval_status', '<>', 'pending');
                        });
                } elseif ($selectedStatus === 'pending_checker') {
                    $query->where(function ($q) {
                        $q->where('approval_status', 'pending')
                            ->orWhere(function ($q2) {
                                $q2->where('status', 'inactive')
                                    ->where('approval_status', 'pending');
                            });
                    });
                } else {
                    $query->where('status', $selectedStatus);
                }
            }

            // Filter by creation date
            if (!is_null($fdate)) {
                $query->whereDate('created_at', $fdate);
            }

            // Filter by contact person
            if (!is_null($user)) {
                $query->where('contact_person_id', $user);
            }

            // Sort and paginate
            $query->orderBy($sortBy, $orderBy);

            $adminconfig = SystemConfigurations::first();
            $adminchecker = $adminconfig ? $adminconfig->admin_maker_checker : 0;

            $banks = $query->paginate($itemsPerPage, ['*'], 'page', $page);

            foreach ($banks as &$bank) {
                $bank['maker_checker_status'] = true;

                if ($request->user()->id == $bank['created_by'] && $bank['approval_status'] === 'pending') {
                    $bank['maker_checker_status'] = false;
                    $bank['status'] = 'pending_checker';
                }

                if ($request->user()->id == $bank['created_by'] && !is_null($bank['current_request'])) {
                    $bank['maker_checker_status'] = false;
                    $bank['status'] = 'pending_checker';
                }

                if ($bank['status'] === 'inactive' && $bank['approval_status'] === 'pending') {
                    $bank['status'] = 'pending_checker';
                }
            }

            $response = [
                'data' => BankResource::collection($banks),
                'total' => $banks->total(),
                'currentPage' => $banks->currentPage(),
                'lastPage' => $banks->lastPage(),
            ];
        } else {
            $banks = $query->where('status', 'active')->where('approval_status', 'approved')->orderBy('name', 'DESC')->get();

            $response = [
                'data' => BankResource::collection($banks),
            ];
        }

        return response()->json($response);
    }

    public function BankList(Request $request)
    {
        $bank = Bank::query()->get();

        $response = [
            'data' => BankResource::collection($bank),
        ];

        return response()->json($response);
    }

    /**
     * Store a newly created resource in storage.
     */
    // public function store(Request $request)
    // {
    //     $authUserName = $request->user()->name;
    //     $request->validate([
    //         'contactPersonName' => 'required_without:mapUser',
    //         'contactEmail' => 'nullable|required_without:mapUser|email|unique:users,email',
    //         'product_type' => 'required',
    //         'bankEmail' => 'required|email|unique:banks,email',
    //         'phoneNumber' => 'nullable|required_without:mapUser|numeric|unique:users,phone_number',
    //         'role' => 'required',
    //     ]);
    //     $name = $request->input('name');
    //     $email = $request->input('bankEmail');

    //     try {
    //         DB::beginTransaction();
    //         if ($request->has('contactPersonName') && $request->has('contactEmail') && $request->has('phoneNumber') && $request->contactPersonName != '' && $request->contactEmail != '' && $request->phoneNumber != '') {
    //             $user = User::create([
    //                 'name' => $request->input('contactPersonName'),
    //                 'email' => $request->input('contactEmail'),
    //                 'phone_number' => $request->input('phoneNumber'),
    //                 'password' => Hash::make(Str::random(10)),
    //                 'email_verified_at' => now(),
    //             ]);
    //         } else {
    //             $user = User::find($request->mapUser);
    //         }

    //         $role = Role::where('name', $request->role)->orWhere('id', $request->role)->first();

    //         if ($role) {
    //             $user->assignRole($role);
    //         }

    //         $status = 'active';
    //         $maker_checker_status = false;

    //         $adminconfig = SystemConfigurations::first();
    //         $adminchecker = 0;
    //         if ($adminconfig) {
    //             $adminchecker = $adminconfig->admin_maker_checker;
    //         }

    //         if ($adminchecker == 1) {
    //             $status = 'inactive';
    //             $maker_checker_status = true;
    //         }

    //         $bankurl = strtolower(Str::replace(' ', '', $name));
    //         $namecheck = Bank::where('url', $bankurl)->first();

    //         if ($namecheck) {
    //             $bankurl = $bankurl. '_'. time();
    //         }
    //         $bank = Bank::create([
    //             'name' => $name,
    //             'email' => $email,
    //             // 'url' => "https://yofinvoice.deveint.live/bank/" . strtolower(Str::replace(' ', '', $name)),
    //             'url' => $bankurl,
    //             'contact_person_id' => $user->id,
    //             'status' => $status,
    //             'current_reason' => "Bank Creation - Waiting Approval",
    //             'created_by' => $request->user()->id,
    //         ]);

    //         $configurations = new AdminBankConfigurations();
    //         $configurations->bank_id = $bank->id;
    //         $configurations->product_type = $request->input('product_type');
    //         $configurations->page_title = $request->input('page_title');
    //         $configurations->primary_color = $request->input('primary_color');
    //         $configurations->secondary_color = $request->input('secondary_color');
    //         // $configurations->web_banner = $request->input('web_banner');
    //         $configurations->date_format = $request->input('date_format');
    //         $configurations->help_contact_email = $request->input('help_contact_email');
    //         $configurations->help_contact_number = $request->input('help_contact_number');
    //         $configurations->languages = $request->input('languages');
    //         $configurations->offdays = $request->input('offdays');
    //         $configurations->selectedCurrencyIds = json_encode($request->input('selectedCurrencyIds'));
    //         $configurations->terms_and_conditions = $request->input('terms_and_conditions');
    //         $configurations->terms_and_conditions_companies = $request->input('terms_and_conditions_companies');
    //         $configurations->terms_and_conditions_vendors = $request->input('terms_and_conditions_vendors');

    //         if ($request->hasFile('logo')) {
    //             $configurations->logo = config('app.url').'/storage/'.$request->file('logo')->store('web_settings', 'public');
    //         }
    //         if ($request->hasFile('favicon')) {
    //             $configurations->favicon = config('app.url').'/storage/'.$request->file('favicon')->store('web_settings', 'public');
    //         }
    //         if ($request->hasFile('web_banner')) {
    //             $configurations->web_favicon = config('app.url').'/storage/'.$request->file('web_banner')->store('web_settings', 'public');
    //         }
    //         // Add user manuals
    //         if ($bank_manual = $request->bank_user_manual) {
    //             if (is_array($bank_manual) && !empty(array_filter($bank_manual))) {
    //                 foreach ($bank_manual as $manual) {
    //                     $bank_manual = new BankUserManuals;
    //                     $bank_manual->bank_id = $bank->id;
    //                     $bank_manual->type = 'bank_user_manual';
    //                     $bank_manual->path = '/storage/'.$manual->store('manuals');
    //                     $bank_manual->use_default = $request->use_default_bank_manual == true ? 1 : 0;
    //                     $bank_manual->save();
    //                 }
    //             }
    //         }
    //         if ($factoring_manual = $request->factoring_user_manual) {
    //             if (is_array($factoring_manual) && !empty(array_filter($factoring_manual))) {
    //                 foreach ($factoring_manual as $manual) {
    //                     $factoring_manual = new BankUserManuals;
    //                     $factoring_manual->bank_id = $bank->id;
    //                     $factoring_manual->type = 'factoring_user_manual';
    //                     $factoring_manual->path = '/storage/'.$manual->store('manuals');
    //                     $factoring_manual->use_default = $request->use_default_factoring_manual == true ? 1 : 0;
    //                     $factoring_manual->save();
    //                 }
    //             }
    //         }
    //         if ($vendor_manual = $request->vendor_user_manual) {
    //             if (is_array($vendor_manual) && !empty(array_filter($vendor_manual))) {
    //                 foreach ($vendor_manual as $manual) {
    //                     $vendor_manual = new BankUserManuals;
    //                     $vendor_manual->bank_id = $bank->id;
    //                     $vendor_manual->type = 'vendor_user_manual';
    //                     $vendor_manual->path = '/storage/'.$manual->store('manuals');
    //                     $vendor_manual->use_default = $request->use_default_vendor_manual == true ? 1 : 0;
    //                     $vendor_manual->save();
    //                 }
    //             }
    //         }
    //         if ($dealer_manual = $request->dealer_user_manual) {
    //             if (is_array($dealer_manual) && !empty(array_filter($dealer_manual))) {
    //                 foreach ($dealer_manual as $manual) {
    //                     $dealer_manual = new BankUserManuals;
    //                     $dealer_manual->bank_id = $bank->id;
    //                     $dealer_manual->type = 'dealer_user_manual';
    //                     $dealer_manual->path = '/storage/'.$manual->store('manuals');
    //                     $dealer_manual->use_default = $request->use_default_dealer_manual == true ? 1 : 0;
    //                     $dealer_manual->save();
    //                 }
    //             }
    //         }
    //         $configurations->save();

    //         // $configurations->selectedRateIds = $request->input('selectedRateIds');
    //         // $configurations->selectedTaxIds = $request->input('selectedTaxIds');
    //         $datarates = $request->input('selectedRateIds');
    //         $datataxes = $request->input('selectedTaxIds');

    //         if (!is_array($request->input('selectedRateIds'))) {
    //             $datarates = [$datarates];
    //         }

    //         if (!is_array($request->input('selectedTaxIds'))) {
    //             $datataxes = [$datataxes];
    //         }

    //         if ($datarates) {
    //             foreach ($datarates as $rate) {
    //                 $fetchrates = BaseRates::where('id', $rate)->first();
    //                 $baserates = new BankBaseRates;
    //                 $baserates->bank_id = $bank->id;
    //                 $baserates->name = $fetchrates->rate_code;
    //                 $baserates->rate = $fetchrates->rate;
    //                 $baserates->future_rate = $fetchrates->future_rate;
    //                 $baserates->effective_date = $fetchrates->effective_date;
    //                 $baserates->save();
    //             }
    //         }

    //         if ($datataxes) {
    //             foreach ($datataxes as $taxrate) {
    //                 $fetchtaxes = Taxes::where('id', $taxrate)->first();
    //                 $basetaxes = new BankTaxRates;
    //                 $basetaxes->bank_id = $bank->id;
    //                 $basetaxes->tax_name = $fetchtaxes->name;
    //                 $basetaxes->value = $fetchtaxes->percentage;
    //                 $basetaxes->account_no = $fetchtaxes->account_no;
    //                 $basetaxes->save();
    //             }
    //         }

    //         if ($user && $bank) {
    //             BankUser::firstOrCreate([
    //                 'user_id' => $user->id,
    //                 'bank_id' => $bank->id,
    //             ]);
    //             NotificationHelper::createAdminNotification(
    //                 'Bank User Mapping',
    //                 "User {$user->name} has been mapped to {$bank->name} bank by {$authUserName}"
    //             );
    //         }

    //         DB::commit();

    //         if ($user && $bank) {
    //             // Send Account Created Mail
    //             SendMail::dispatchAfterResponse($user->email, 'AccountCreated', ['name' => $user->name]);
    //             // Send Password Reset Link
    //             $link = config('app.frontend_url').'/'.$user->id.'/reset-password';
    //             SendMail::dispatchAfterResponse($user->email, 'ResetPassword', ['link' => $link]);


    //             NotificationHelper::createAdminNotification(
    //                 'New Bank Created',
    //                 "Bank {$bank->name} has been created successfully by {$authUserName}"
    //             );

    //             return response()->json(['message' => 'Bank created successfully'], 201);
    //         }
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         info($th);
    //         return $th;
    //         return response()->json(['message' => 'Error creating a bank'], 500);
    //     }

    //     if ($user && $bank) {
    //         if ($userid = $request->input('user')) {
    //             // Send Account Created Mail
    //             SendMail::dispatchAfterResponse($user->email, 'AccountCreated', ['name' => $user->name]);
    //             // Send Password Reset Link
    //             $link = config('app.frontend_url').'/'.$user->id.'/reset-password';
    //             SendMail::dispatchAfterResponse($user->email, 'ResetPassword', ['link' => $link]);
    //         }
    //         return response()->json(['message' => 'Bank created successfully'], 201);
    //     } else {
    //         return response()->json(['message' => 'Error creating a user'], 500);
    //     }
    // }

    public function store(Request $request)
    {
        $authUserName = $request->user()->name;
        $request->validate([
            'contactPersonName' => 'nullable|string',
            'contactEmail' => 'nullable|email|unique:users,email',
            'product_type' => 'required',
            'bankEmail' => 'required|email|unique:banks,email',
            'phoneNumber' => 'nullable|unique:users,phone_number',
            'role' => 'required',
        ]);

        $name = $request->input('name');
        $email = $request->input('bankEmail');

        $user = null;

        try {
            DB::beginTransaction();

            // Create or find user
            if ($request->has(['contactPersonName', 'contactEmail', 'phoneNumber']) &&
                !empty($request->contactPersonName) && !empty($request->contactEmail) && !empty($request->phoneNumber)) {
                $user = User::create([
                    'name' => $request->input('contactPersonName'),
                    'email' => $request->input('contactEmail'),
                    'phone_number' => $request->input('phoneNumber'),
                    'password' => Hash::make('Secret!'),
                    'email_verified_at' => now(),
                    'module' => 'bank'
                ]);
            }

            // Assign role to user
            $role = Role::where('name', $request->role)->orWhere('id', $request->role)->first();
            if ($role) {
                $user->assignRole($role);
            }

            // Determine bank status and maker-checker
            $status = 'active';
            $maker_checker_status = false;
            $adminconfig = SystemConfigurations::first();
            if ($adminconfig && $adminconfig->admin_maker_checker == 1) {
                $status = 'inactive';
                $maker_checker_status = true;
            }

            // Generate unique bank URL
            $bankurl = strtolower(Str::replace(' ', '', $name));
            if (Bank::where('url', $bankurl)->exists()) {
                $bankurl .= '_'.time();
            }

            // Create bank
            $bank = Bank::create([
                'name' => $name,
                'email' => $email,
                'url' => $bankurl,
                'contact_person_id' => $user ? $user->id : auth()->id(),
                'status' => $status,
                'current_reason' => "Bank Creation - Waiting Approval",
                'created_by' => $request->user()->id,
            ]);

            // Check and update admin bank configurations
            $configurations = AdminBankConfigurations::firstOrNew(['bank_id' => $bank->id]);
            $configurations->product_type = $request->input('product_type');
            $configurations->page_title = $request->input('page_title');
            $configurations->primary_color = $request->input('primary_color');
            $configurations->secondary_color = $request->input('secondary_color');
            $configurations->date_format = $request->input('date_format');
            $configurations->help_contact_email = $request->input('help_contact_email');
            $configurations->help_contact_number = $request->input('help_contact_number');
            $configurations->languages = $request->input('languages');
            $configurations->offdays = $request->input('offdays');
            $configurations->selectedCurrencyIds = json_encode($request->input('selectedCurrencyIds'));
            $configurations->terms_and_conditions = $request->input('terms_and_conditions');
            $configurations->terms_and_conditions_companies = $request->input('terms_and_conditions_companies');
            $configurations->terms_and_conditions_vendors = $request->input('terms_and_conditions_vendors');

            // Handle file uploads
            if ($request->hasFile('logo')) {
                $configurations->logo = config('app.url').'/storage/'.$request->file('logo')->store('web_settings', 'public');
            }
            if ($request->hasFile('favicon')) {
                $configurations->favicon = config('app.url').'/storage/'.$request->file('favicon')->store('web_settings', 'public');
            }
            if ($request->hasFile('web_banner')) {
                $configurations->web_banner = config('app.url').'/storage/'.$request->file('web_banner')->store('web_settings', 'public');
            }
            $configurations->save();

            // // Add user manuals
            // if ($bank_manual = $request->bank_user_manual) {
            //     if (is_array($bank_manual) && !empty(array_filter($bank_manual))) {
            //         foreach ($bank_manual as $manual) {
            //             $bank_manual = new BankUserManuals;
            //             $bank_manual->bank_id = $bank->id;
            //             $bank_manual->type = 'bank_user_manual';
            //             $bank_manual->path = '/storage/' . $manual->store('manuals');
            //             $bank_manual->use_default = $request->use_default_bank_manual == true ? 1 : 0;
            //             $bank_manual->save();
            //         }
            //     }
            // }

            // if ($factoring_manual = $request->factoring_user_manual) {
            //     if (is_array($factoring_manual) && !empty(array_filter($factoring_manual))) {
            //         foreach ($factoring_manual as $manual) {
            //             $factoring_manual = new BankUserManuals;
            //             $factoring_manual->bank_id = $bank->id;
            //             $factoring_manual->type = 'factoring_user_manual';
            //             $factoring_manual->path = '/storage/' . $manual->store('manuals');
            //             $factoring_manual->use_default = $request->use_default_factoring_manual == true ? 1 : 0;
            //             $factoring_manual->save();
            //         }
            //     }
            // }

            // if ($vendor_manual = $request->vendor_user_manual) {
            //     if (is_array($vendor_manual) && !empty(array_filter($vendor_manual))) {
            //         foreach ($vendor_manual as $manual) {
            //             $vendor_manual = new BankUserManuals;
            //             $vendor_manual->bank_id = $bank->id;
            //             $vendor_manual->type = 'vendor_user_manual';
            //             $vendor_manual->path = '/storage/' . $manual->store('manuals');
            //             $vendor_manual->use_default = $request->use_default_vendor_manual == true ? 1 : 0;
            //             $vendor_manual->save();
            //         }
            //     }
            // }

            // if ($dealer_manual = $request->dealer_user_manual) {
            //     if (is_array($dealer_manual) && !empty(array_filter($dealer_manual))) {
            //         foreach ($dealer_manual as $manual) {
            //             $dealer_manual = new BankUserManuals;
            //             $dealer_manual->bank_id = $bank->id;
            //             $dealer_manual->type = 'dealer_user_manual';
            //             $dealer_manual->path = '/storage/' . $manual->store('manuals');
            //             $dealer_manual->use_default = $request->use_default_dealer_manual == true ? 1 : 0;
            //             $dealer_manual->save();
            //         }
            //     }
            // }

            // Assign Noa Templates to Bank
            if ($request->has('vendor_financing_noa_template') && !empty($request->vendor_financing_noa_template)) {
                $selected_noa_template = NoaTemplates::find($request->vendor_financing_noa_template);

                NoaTemplates::create([
                    'bank_id' => $bank->id,
                    'name' => $selected_noa_template->name,
                    'product_type' => $selected_noa_template->product_type,
                    'body' => $selected_noa_template->body,
                    'status' => $selected_noa_template->status,
                    'is_default' => true,
                ]);
            }

            if ($request->has('factoring_noa_template') && !empty($request->factoring_noa_template)) {
                $selected_noa_template = NoaTemplates::find($request->factoring_noa_template);

                NoaTemplates::create([
                    'bank_id' => $bank->id,
                    'name' => $selected_noa_template->name,
                    'product_type' => $selected_noa_template->product_type,
                    'body' => $selected_noa_template->body,
                    'status' => $selected_noa_template->status,
                    'is_default' => true,
                ]);
            }

            if ($request->has('dealer_financing_noa_template') && !empty($request->dealer_financing_noa_template)) {
                $selected_noa_template = NoaTemplates::find($request->dealer_financing_noa_template);

                NoaTemplates::create([
                    'bank_id' => $bank->id,
                    'name' => $selected_noa_template->name,
                    'product_type' => $selected_noa_template->product_type,
                    'body' => $selected_noa_template->body,
                    'status' => $selected_noa_template->status,
                    'is_default' => true,
                ]);
            }

            // Handle rates and taxes
            $this->handleRatesAndTaxes($bank->id, $request->input('selectedRateIds'), $request->input('selectedTaxIds'));

            if ($user && $bank) {
                // Map user to bank
                BankUser::firstOrCreate([
                    'user_id' => $user->id,
                    'bank_id' => $bank->id,
                ]);

                // Send notifications and emails
                NotificationHelper::createAdminNotification(
                    'Bank User Mapping',
                    "User {$user->name} has been mapped to {$bank->name} bank by {$authUserName}"
                );
            }

            NotificationHelper::createAdminNotification(
                'New Bank Created',
                "Bank {$bank->name} has been created successfully by {$authUserName}"
            );

            DB::commit();

            return response()->json(['message' => 'Bank created successfully'], 201);
        } catch (\Throwable $th) {
            DB::rollBack();
            info($th);
            return response()->json(['message' => 'Error creating a bank'], 500);
        }
    }

    public function show($id)
    {
        $bank = Bank::withCount('companies', 'programs')->with('Admin', 'adminConfiguration')->find($id);
        if (!$bank) {
            return response()->json(['message' => 'Bank not found'], 404);
        }

        $vendor_role = ProgramRole::where('name', 'Vendor')->first();
        $vendors_count = ProgramCompanyRole::whereHas('program', function ($query) use ($bank) {
            $query->where('bank_id', $bank->id);
        })
        ->where('role_id', $vendor_role->id)
        ->count();

        $buyer_role = ProgramRole::where('name', 'Buyer')->first();
        $buyers_count = ProgramCompanyRole::whereHas('program', function ($query) use ($bank) {
            $query->where('bank_id', $bank->id);
        })
        ->where('role_id', $buyer_role->id)
        ->count();

        $dealer_role = ProgramRole::where('name', 'Dealer')->first();
        $dealers_count = ProgramCompanyRole::whereHas('program', function ($query) use ($bank) {
            $query->where('bank_id', $bank->id);
        })
        ->where('role_id', $dealer_role->id)
        ->count();

        return response()->json([
            'bank' => new BankResource($bank),
            'vendors_count' => $vendors_count,
            'buyers_count' => $buyers_count,
            'dealers_count' => $dealers_count,
        ]);
    }

    private function handleRatesAndTaxes($bankId, $rateIds, $taxIds)
    {
        $rateIds = is_array($rateIds) ? $rateIds : [$rateIds];
        $taxIds = is_array($taxIds) ? $taxIds : [$taxIds];

        foreach ($rateIds as $rateId) {
            $fetchrates = BaseRates::find($rateId);
            if ($fetchrates) {
                BankBaseRates::create([
                    'bank_id' => $bankId,
                    'name' => $fetchrates->rate_code,
                    'rate' => $fetchrates->rate,
                    'future_rate' => $fetchrates->future_rate,
                    'effective_date' => $fetchrates->effective_date,
                ]);
            }
        }

        foreach ($taxIds as $taxId) {
            $fetchtaxes = Taxes::find($taxId);
            if ($fetchtaxes) {
                BankTaxRates::create([
                    'bank_id' => $bankId,
                    'tax_name' => $fetchtaxes->name,
                    'value' => $fetchtaxes->percentage,
                    'account_no' => $fetchtaxes->account_no,
                ]);
            }
        }
    }

    public function checkEmail(Request $request)
    {
        $email = $request->input('emailNew');
        $exists = Bank::where('email', $email)->exists();

        return response()->json(['exists' => $exists]);
    }

    public function bankDocuments($id, $pipeline_id)
    {
        $required_documents = UploadDocument::where('pipeline_id', $pipeline_id)->first();

        if (!$required_documents) {
            $pipeline = Pipeline::find($pipeline_id);

            $selected_products = PipelineProduct::where('pipeline_id', $pipeline_id)->get();

            $bank_documents = [];

            $required_documents = BankDocument::where('bank_id', $id)
                ->whereNull('product_code_id')
                ->whereNull('product_type_id')
                ->get();

            foreach ($required_documents as $required_document) {
                array_push($bank_documents, $required_document);
            }

            if ($selected_products->count() > 0) {
                foreach ($selected_products as $selected_product) {
                    $required_documents = BankDocument::with('productType', 'productCode')
                        ->where('bank_id', $id)
                        ->where('product_type_id', $selected_product->product_type_id)
                        ->where('product_code_id', $selected_product->product_code_id)
                        ->get();
                    foreach ($required_documents as $required_document) {
                        array_push($bank_documents, $required_document);
                    }
                }
            } else {
                $bank_documents = BankDocument::where('bank_id', $id)->get();
            }

            $bank_required_documents = collect($bank_documents)->unique()->filter(function ($value) { return !is_null($value); })->groupBy('productType.name')->toArray();
            $docs = [];
            foreach ($bank_required_documents as $bank_required_document) {
                foreach ($bank_required_document as $req_doc) {
                    array_push($docs, $req_doc['name']);
                }
            }

            UploadDocument::create([
                'slug' => Str::uuid(),
                'email' => $pipeline->email,
                'pipeline_id' => $pipeline_id,
                'documents' => json_encode($docs),
            ]);

            $required_documents = UploadDocument::where('pipeline_id', $pipeline_id)->first();
        }

        $not_uploaded_documents = [];
        foreach (json_decode($required_documents->documents) as $document) {
            $uploaded = Document::where('pipeline_id', $required_documents->pipeline_id)
                ->where('document_name', $document)
                ->latest()
                ->first();
            if (!$uploaded || ($uploaded && ($uploaded->status == 'rejected' || $uploaded->crm_approval_status == 'rejected'))) {
                array_push($not_uploaded_documents, $document);
            }
        }

        if (count($not_uploaded_documents) == 0) {
            return response()->json(['message' => 'Documents already uploaded'], 400);
        }

        return response()->json(BankDocumentResource::collection(
                BankDocument::with('bank')
                    ->where('bank_id', $id)
                    ->whereIn('name', $not_uploaded_documents)
                    ->get())
                );
    }

    public function associatedBankUser()
    {
        $roleId = PermissionData::where('RoleTypeName', 'Bank')->pluck('id');
        $users = User::whereIn('id', $roleId)->get();

        return response()->json(AssociationContactResource::collection($users));

    }

    public function activateBank(Request $request)
    {
        $ids = $request->ids;
        foreach ($ids as $id) {
            $bank = Bank::find($id);

            if ($bank) {
                if ($request->status == 'active') {
                    $bank->status = 'active';
                    $bank->deactivation_reason = null;
                } else if ($request->status == 'inactive') {
                    $bank->status = 'inactive';
                } else {
                    $bank->status = ($bank->status == 'inactive' || $bank->status == null) ? 'active' : 'inactive';
                    if ($bank->status == 'active') {
                        $bank->deactivation_reason = null;
                    }
                }

                $bank->save();

                $contactPerson = User::find($bank->contact_person_id);
                if ($contactPerson) {
                    Mail::to($contactPerson->email)->send(new BankStatusChanged($bank, $bank->status));
                } else {
                    \Log::warning("Contact person not found for bank ID: {$id}");
                }
            } else {
                \Log::warning("Bank not found with ID: {$id}");
            }
        }

        NotificationHelper::createAdminNotification(
            'Bank Status Changed',
            "Bank Status for bank: #{$bank->name} has been updated successfully to {$request->status}",
        );

        return response()->json([
            'message' => 'Bank status updated successfully',
        ]);
    }

    public function deactivateBank(Request $request)
    {
        $ids = $request->ids;
        $reason = $request->reason;

        foreach ($ids as $id) {

            $bank = Bank::find($id);

            if ($bank) {
                $bank->status = 'inactive';

                $bank->deactivation_reason = $reason;

                $bank->save();

                $contactPerson = User::find($bank->contact_person_id);
                if ($contactPerson) {
                    Mail::to($contactPerson->email)->send(new BankStatusChanged($bank, 'inactive', $reason));
                } else {
                    \Log::warning("Contact person not found for bank ID: {$id}");
                }
            } else {
                \Log::warning("Bank not found with ID: {$id}");
            }
        }

        NotificationHelper::createAdminNotification(
            'Bank Deactivated',
            "Bank: #{$bank->name} has been deactivated. Reason: {$reason}",
        );

        return response()->json([
            'message' => 'Bank deactivated successfully',
            'reason' => $reason
        ]);
    }

    public function getBankByID($id)
    {
        $bank = Bank::where('banks.id', $id)
            ->leftJoin('users', 'users.id', '=', 'banks.contact_person_id')
            ->select(
                'banks.id',
                'users.name as contactPerson',
                'banks.email',
                'banks.url',
                'banks.status',
                'banks.approval_status',
                'banks.name as bank'
            )->first();
        return response()->json($bank);

    }

    public function getBankUsers(Request $request, $id)
    {
        $searchQuery = $request->query('q');
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');
        $itemsPerPage = $request->query('itemsPerPage', 15);

        $query = User::whereHas('banks', function ($query) use ($id) {
            $query->where('banks.id', $id);
        });

        if (!is_null($searchQuery)) {
            $query->where('name', 'like', '%' . $searchQuery . '%')
                  ->orWhere('email', 'like', '%' . $searchQuery . '%')
                  ->orWhere('phone_number', 'like', '%' . $searchQuery . '%');
        }

        // Paginate results
        $bankUsers = $query->with('roles')->orderBy($sortBy, $orderBy)->paginate($itemsPerPage, ['*'], 'page', $page);

        $currentUserId = Auth::id();

        // Transform each user in the collection
        $bankUsers->getCollection()->transform(function ($user) use ($currentUserId) {
            $user->checker_status = ($user->created_by !== $currentUserId);
            $user->status = $user->is_active === '0' ? 'waiting_checker_approval' : 'Active';

            return $user;
        });

        // Prepare response with transformed data
        $response = [
            'data' => BankUserUIResource::collection($bankUsers),
            'total' => $bankUsers->total(),
            'currentPage' => $bankUsers->currentPage(),
            'lastPage' => $bankUsers->lastPage(),
        ];

        return response()->json($response);
    }

    public function activateUserToABank(Request $request)
    {
        try {
            $request->validate([
                'user_id' => 'required|integer|exists:users,id',
            ]);

            $userId = $request->input('user_id');
            $user = User::findOrFail($userId);

            if ($user->is_active) {
                return response()->json(['message' => 'User is already active'], 200);
            }

            $user->is_active = 1;
            $user->save();

            return response()->json(['message' => 'User activated successfully'], 200);

        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to activate user', 'error' => $e->getMessage()], 500);
        }
    }

    public function deactivateUserToABank($id)
    {
        try {
            $user = User::findOrFail($id);

            if (!$user->is_active) {
                return response()->json(['message' => 'User is already inactive'], 200);
            }

            $user->is_active = 0;
            $user->save();

            return response()->json(['message' => 'User deactivated successfully'], 200);

        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to deactivate user', 'error' => $e->getMessage()], 500);
        }
    }

    public function addUserToABank(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'mobile' => 'required|string|max:15',
            'role' => 'required',
            'bank_id' => 'required|exists:banks,id',
        ]);

        try {
            DB::beginTransaction();

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone_number' => $validated['mobile'],
                'password' => Hash::make('Secret!'),
                'role_id' => $validated['role'],
                'created_by' => auth()->id(),
                'is_active' => 0,
                'email_verified_at' => now(),
                'module' => 'bank'
            ]);

            $bankUser = BankUser::create([
                'user_id' => $user->id,
                'bank_id' => $validated['bank_id'],
            ]);

            $role = Role::where('name', $validated['role'])
                ->orWhere('id', $validated['role'])
                ->first();

            if ($role) {
                $user->assignRole($role);
            }

            $token = Str::random(60);
            PasswordReset::updateOrCreate(
                ['email' => $user->email],
                [
                    'token' => $token,
                    'created_at' => now(),
                ]
            );

            $bank = Bank::find($validated['bank_id']);
            $resetLink = config('app.bank_url') . '/' . $user->id . '/reset-password/' . $token;

            SendMail::dispatchAfterResponse($user->email, 'AccountCreated', ['name' => $user->name]);
            SendMail::dispatchAfterResponse($user->email, 'ResetPassword', ['link' => $resetLink]);

            $authUserName = auth()->user()->name;
            NotificationHelper::createAdminNotification(
                'Bank User Mapping',
                "User {$user->name} has been mapped to the bank with ID {$bankUser->bank_id} by {$authUserName}."
            );

            DB::commit();

            return response()->json(['message' => 'Bank User created successfully'], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'An error occurred while creating the Bank User',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // public function getUserToMap($id)
    // {
    //     $userIds = BankUser::where('bank_id', $id)->pluck('user_id');
    //     $users = User::whereNotIn('id', $userIds)->pluck('name');
    //     return response()->json($users);
    // }

    public function getUserToMap($id)
    {
        $mappedUserIds = BankUser::pluck('user_id');
        $companyUsers = CompanyUser::pluck('user_id');

        $users = User::whereNotIn('id', $mappedUserIds)
                    ->whereNotIn('id', $companyUsers)
                    ->whereNotIn('module', ['Admin', 'CRM', 'admin', 'company'])
                    ->pluck('name');

        return response()->json($users);
    }

    // public function postMapBankUser(Request $request)
    // {
    //     $userId = User::whereName($request->input('name'))->value('id');
    //     $bank = BankUser::create([
    //         'user_id' => $userId,
    //         'bank_id' => $request->input('bank_id'),
    //     ]);
    //     if ($bank) {
    //         return response()->json(['message' => 'Bank created successfully'], 201);
    //     } else {
    //         return response()->json(['message' => 'Error creating a user'], 500);
    //     }
    // }

    public function postMapBankUser(Request $request)
    {
        $authUserName = $request->user()->name;

        $userId = User::where('name', $request->input('name'))->value('id');

        if (!$userId) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $existingBankUser = BankUser::where('user_id', $userId)->first();

        if ($existingBankUser) {
            return response()->json(['message' => 'User is already mapped to a bank'], 409);
        }

        $bankUser = BankUser::create([
            'user_id' => $userId,
            'bank_id' => $request->input('bank_id'),
        ]);

        if ($bankUser) {
            $user = User::find($userId);
            $bank = Bank::find($bankUser->bank_id);

            Mail::to($user->email)->send(new BankUserMapped($user, $bank));

            $adminEmails = User::where('module', 'Admin')->pluck('email');
            foreach ($adminEmails as $adminEmail) {
                Mail::to($adminEmail)->send(new BankUserMapped($user, $bank));
            }

            NotificationHelper::createAdminNotification(
                'Bank User Mapping',
                "User {$user->name} has been mapped to {$bank->name} bank by {$authUserName}"
            );

            return response()->json(['message' => 'Bank user mapped successfully'], 201);
        } else {
            return response()->json(['message' => 'Error mapping the user to the bank'], 500);
        }
    }

    // public function postMapBankUser(Request $request)
    // {
    //     $authUserName = $request->user()->name;

    //     $userId = User::where('name', $request->input('name'))->value('id');

    //     if (!$userId) {
    //         return response()->json(['message' => 'User not found'], 404);
    //     }

    //     $bankUser = BankUser::create([
    //         'user_id' => $userId,
    //         'bank_id' => $request->input('bank_id'),
    //     ]);

    //     if ($bankUser) {
    //         $user = User::find($userId);
    //         $bank = Bank::find($bankUser->bank_id);

    //         Mail::to($user->email)->send(new BankUserMapped($user, $bank));

    //         $adminEmails = User::where('module', 'Admin')->pluck('email');
    //         foreach ($adminEmails as $adminEmail) {
    //             Mail::to($adminEmail)->send(new BankUserMapped($user, $bank));
    //         }

    //         NotificationHelper::createAdminNotification(
    //             'Bank User Mapping',
    //             "User {$user->name} has been mapped to {$bank->name} bank by {$authUserName}"
    //         );

    //         return response()->json(['message' => 'Bank created successfully'], 201);
    //     } else {
    //         return response()->json(['message' => 'Error creating a user'], 500);
    //     }
    // }

    public function getBankConfigs($id)
    {
        $configs = AdminBankConfigurations::where('bank_id', $id)->first();
        if ($configs) {
            $selectedCurrencyIds[] = json_decode($configs->selectedCurrencyIds, true);

            foreach ($selectedCurrencyIds as $currency) {
                $selectedCurrencyIds[] = $currency;
            }

            if ($configs->logo !== '') {
                $configs->logo = $configs->logo;
            }
            if ($configs->favicon !== '') {
                $configs->favicon = $configs->favicon;
            }

            $selectedCurrencyIds = array_unique($selectedCurrencyIds);

            $selectedCurrencyIds = Currencies::whereIn('id', $selectedCurrencyIds)->get();

            // $configs->selectedCurrencies = $selectedCurrencyIds;

            $configs->selectedCurrencyIds = $selectedCurrencyIds;

            return response()->json($configs);
        } else {
            // If no configuration is found, return an appropriate response
            return response()->json(['message' => 'Configuration not found'], 404);
        }
    }

    public function getBankRatesConfigs(Request $request, $id) {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'asc');

        $baserates = BankBaseRates::paginate($itemsPerPage, ['*'], 'page', $page);
        return $baserates;
    }

    public function getBankTaxesConfigs(Request $request, $id) {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'asc');

        $baserates = BankTaxRates::paginate($itemsPerPage, ['*'], 'page', $page);
        return $baserates;
    }

    public function editBankTaxesConfigs(Request $request){
        $bank_id = $request->input('bank_id');
        $bank_tax = BankTaxRates::where('bank_id', $bank_id)->where('id', $request->input('tax_id'))->first();
        if ($bank_tax) {
            $bank_tax->tax_name = $request->input('name');
            $bank_tax->value = $request->input('percentage');
            $bank_tax->account_no = $request->input('account_no');
            $bank_tax->status = $request->input('status');
            $bank_tax->save();
            return response()->json(['message' => 'Configuration updated successfully'], 201);
        }else{
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function editRatesConfigs(Request $request){
        $bank_id = $request->input('bank_id');
        $bank_rate = BankBaseRates::where('bank_id', $bank_id)->where('id', $request->input('rate_id'))->first();
        if ($bank_rate) {
            $bank_rate->name = $request->input('rate_code');
            $bank_rate->rate = $request->input('rate');
            $bank_rate->future_rate = $request->input('future_rate');
            $bank_rate->effective_date = $request->input('effective_date');
            $bank_rate->status = $request->input('status');
            $bank_rate->save();
            return response()->json(['message' => 'Configuration updated successfully'], 201);
        }else{
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function assignRoleToUser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required'],
            'role_id' => ['required'],
        ]);

        if ($validator->fails()) {
            return response()->json($validator->messages(), 400);
        }

        $user = User::find($request->user_id);

        if ($user) {
            $permission_data = PermissionData::find($request->role_id);

            // Assign Role
            $role = Role::where('name', $permission_data->RoleName)->first();

            if ($role) {
                $user->assignRole($role);
            }

            return response()->json(['message' => 'Role assignment successful']);
        }

        return response()->json(['message' => 'Role assignment failed']);
    }

    public function bankMasterList(Request $request)
    {
        $searchQuery = $request->query('q');
        $searchQuery = $request->query('bank');
        $selectedStatus = $request->query('status');
        $created_at = $request->query('created_at');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'asc');

        $query = BankMasterList::query();

        if (!is_null($searchQuery)) {
            $query->where('name', 'like', '%' . $searchQuery . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        if (!is_null($created_at)) {
            $query->whereDate('created_at', $created_at);
        }

        $query->orderBy($sortBy, $orderBy);

        $masterlist = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $currentUserId = Auth::id();

        foreach ($masterlist as $item) {
            $item->checker_status = ($item->created_by !== $currentUserId);

            if ($item->pending_action === 'activate' || $item->pending_action === 'deactivate') {
                $item->status = 'waiting_checker_approval';
            }
        }

        return response()->json($masterlist);
    }

    public function postApproveBankMasterList(Request $request)
    {
        $request->validate([
            'bank_id' => 'required|exists:bank_master_lists,id',
        ]);

        $bank = BankMasterList::find($request->bank_id);

        $bank->status = 'active';
        $bank->pending_action = null;
        $bank->created_by = null;
        $bank->save();

        return response()->json(['message' => 'Bank approved successfully'], 200);
    }

    public function postRejectBankMasterList(Request $request)
    {
        $request->validate([
            'bank_id' => 'required|exists:bank_master_lists,id',
        ]);

        $bank = BankMasterList::find($request->bank_id);

        $bank->status = 'inactive';
        $bank->pending_action = null;
        $bank->created_by = null;
        $bank->save();

        return response()->json(['message' => 'Bank rejected successfully'], 200);
    }

    public function postEnableBankMasterList(Request $request)
    {
        $request->validate([
            'bank_id' => 'required|exists:bank_master_lists,id',
        ]);

        $bank = BankMasterList::findOrFail($request->bank_id);

        if ($bank->pending_action) {
            return response()->json(['message' => 'There is already a pending action for this bank'], 403);
        }

        $bank->pending_action = 'activate';
        $bank->created_by = Auth::id();
        $bank->save();

        return response()->json(['message' => 'Bank updated successfully'], 200);
    }

    // Disable a bank
    public function postDisableBankMasterList(Request $request)
    {
        $request->validate([
            'bank_id' => 'required|exists:bank_master_lists,id',
        ]);

        $bank = BankMasterList::findOrFail($request->bank_id);

        if ($bank->pending_action) {
            return response()->json(['message' => 'There is already a pending action for this bank'], 403);
        }

        $bank->pending_action = 'deactivate';
        $bank->created_by = Auth::id();
        $bank->save();

        return response()->json(['message' => 'Bank updated successfully'], 200);
    }

    public function postActivateBankMasterList(Request $request)
    {
        $request->validate([
            'bank_id' => 'required|exists:bank_master_lists,id',
        ]);

        $bank = BankMasterList::findOrFail($request->bank_id);


        $bank->status = 'active';
        $bank->pending_action = null;
        $bank->created_by = null;
        $bank->save();

        return response()->json(['message' => 'Bank activated successfully'], 200);
    }

    public function postDeactivateBankMasterList(Request $request)
    {
        $request->validate([
            'bank_id' => 'required|exists:bank_master_lists,id',
        ]);

        $bank = BankMasterList::findOrFail($request->bank_id);

        $bank->status = 'inactive';
        $bank->pending_action = null;
        $bank->created_by = null;
        $bank->save();

        return response()->json(['message' => 'Bank deactivated successfully'], 200);
    }

    public function postBankMasterList(Request $request)
    {
        $validate = $request->validate([
            'bank_name' => 'required|string|max:255',
        ]);

        $bank = new BankMasterList;
        $bank->name = $request->bank_name;
        $bank->swift_code = $request->swift_code;
        $bank->status = 'waiting_checker_approval';
        $bank->pending_action = 'Bank Creation - Waiting for Approval';
        $bank->created_by = auth()->id();
        $bank->save();

        return response()->json('Bank created successfully');
    }

    public function deleteMBank($id){
        $rate = BankMasterList::where('id', $id)->first();
        if ($rate) {
            $rate->delete();
            return response()->json(['message' => 'Bank deleted successfully'], 201);
        }else{
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function activateMBank(Request $request){
        $ids = $request->ids;
        foreach ($ids as $id) {
            $template = BankMasterList::find($id);
            if ($request->status == 'active') {
                $template->status = 'active';
            }else if($request->status == 'inactive'){
                $template->status = 'inactive';
            }else{
                if ($template->status == 'inactive') {
                    $template->status = 'active';
                }else if ($template->status == 'active') {
                    $template->status = 'inactive';
                }
            }
            $template->save();
        }
        return response()->json([
            'message' => 'Bank updated successfully',
        ]);
    }

    public function editMBank(Request $request){
        $bank = BankMasterList::where('id', $request->bank_id)->first();
        if ($bank) {
            $bank->name = $request->bank_name;
            $bank->status = $request->status;
            $bank->save();
            return response()->json(['message' => 'Bank updated successfully'], 201);
        }else{
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function BankApproval(Request $request)
    {
        try {
            $bank = Bank::where('id', $request->id)->firstOrFail();

            if ($bank->approval_status == 'approved') {
                return response()->json(['message' => 'Bank already approved'], 400);
            }

            $bank->update([
                'approval_status' => 'approved',
                'status' => 'active',
                'current_reason' => null,
                'created_by' => null
            ]);

            foreach ($bank->users as $user) {
                $token = Str::random(60);
                PasswordReset::updateOrCreate(
                    ['email' => $user->email],
                    [
                        'token' => $token,
                        'created_at' => now(),
                    ]
                );

                SendMail::dispatchAfterResponse($user->email, 'AccountCreated', ['name' => $user->name]);
                $link = config('app.bank_url') . '/' . $user->id . '/reset-password/' . $token;
                SendMail::dispatchAfterResponse($user->email, 'ResetPassword', ['link' => $link]);
            }

            return response()->json(['message' => 'Bank approved successfully'], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Bank not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['message' => 'An error occurred: ' . $e->getMessage()], 500);
        }
    }

    public function BankDisableRequest(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:banks,id',
        ]);

        $bank = Bank::find($request->id);

        if ($bank->status === 'inactive') {
            return response()->json([
                'success' => false,
                'message' => 'Bank is already inactive',
            ], 400);
        }

        if ($bank->current_request === 'disable') {
            return response()->json([
                'success' => false,
                'message' => 'There is already a pending request to disable this bank',
            ], 400);
        }

        $bank->current_request = json_encode([
            'type' => 'disable',
            'created_by' => auth()->user()->id,
            'requested_at' => now(),
        ]);

        $bank->created_by = auth()->user()->id;
        $bank->current_reason = "Bank Disable - Waiting Approval";
        $bank->approval_status = "suspended";
        $bank->save();

        return response()->json([
            'success' => true,
            'message' => 'Bank disable request has been submitted successfully',
        ], 200);
    }

    public function BankDisable(Request $request)
    {
        $request->validate([
            'bankId' => 'required|integer|exists:banks,id',
        ]);

        $bank = Bank::find($request->bankId);

        $pendingRequest = json_decode($bank->current_request, true);

        if (!$pendingRequest || $pendingRequest['type'] !== 'disable') {
            return response()->json([
                'success' => false,
                'message' => 'No pending disable request found for this bank',
            ], 400);
        }

        if ($pendingRequest['created_by'] == auth()->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot disable the bank that you requested to disable',
            ], 403);
        }

        $bank->status = 'inactive';
        $bank->current_request = null;
        $bank->current_reason = null;
        $bank->save();

        return response()->json([
            'success' => true,
            'message' => 'Bank has been successfully disabled',
        ], 200);
    }

    public function BankEnableRequest(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:banks,id',
        ]);

        $bank = Bank::find($request->id);

        if ($bank->status === 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Bank is already active',
            ], 400);
        }

        if ($bank->current_request === 'enable') {
            return response()->json([
                'success' => false,
                'message' => 'There is already a pending request to enable this bank',
            ], 400);
        }

        $bank->current_request = json_encode([
            'type' => 'enable',
            'created_by' => auth()->user()->id,
            'requested_at' => now(),
        ]);

        $bank->created_by = auth()->user()->id;
        $bank->current_reason = "Bank Enable - Waiting Approval";
        $bank->approval_status = "suspended";
        $bank->save();

        return response()->json([
            'success' => true,
            'message' => 'Bank enable request has been submitted successfully',
        ], 200);
    }

    public function BankEnable(Request $request)
    {
        $request->validate([
            'bankId' => 'required|integer|exists:banks,id',
        ]);

        $bank = Bank::find($request->bankId);

        $pendingRequest = json_decode($bank->current_request, true);

        if (!$pendingRequest || $pendingRequest['type'] !== 'enable') {
            return response()->json([
                'success' => false,
                'message' => 'No pending enable request found for this bank',
            ], 400);
        }

        if ($pendingRequest['created_by'] == auth()->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot enable the bank that you requested to enable',
            ], 403);
        }

        $bank->status = 'active';
        $bank->current_request = null;
        $bank->current_reason = null;
        $bank->approval_status = "approved";
        $bank->save();

        return response()->json([
            'success' => true,
            'message' => 'Bank has been successfully enabled',
        ], 200);
    }

    public function BankDeactivate(Request $request)
    {
        try {
            $request->validate([
                'id' => 'required|integer|exists:banks,id',
                'rejectionReason' => 'required|string|max:255',
            ]);

            $bank = Bank::where('id', $request->id)->firstOrFail();

            $bank->update([
                'approval_status' => 'rejected',
                'status' => 'inactive',
                'created_by' => null,
                'current_reason' => $request->rejectionReason
            ]);

            return response()->json(['message' => 'Bank Rejection Saved successfully'], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Bank not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['message' => 'An error occurred: ' . $e->getMessage()], 500);
        }
    }



}
