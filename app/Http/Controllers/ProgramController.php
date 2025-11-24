<?php

namespace App\Http\Controllers;

use App\Exports\ProgramsExport;
use App\Http\Requests\StoreProgramRequest;
use App\Http\Requests\UpdateProgramRequest;
use App\Http\Resources\ProgramUIResource;
use App\Models\Bank;
use App\Models\BankUser;
use App\Models\Program;
use App\Models\Payment;
use App\Models\Company;
use App\Models\ProposedConfigurationChange;
use App\Models\ProgramAnchorDetails;
use App\Models\ProgramMappingChange;
use App\Models\ProgramVendorDiscount;
use App\Models\ProgramBankUserDetails;
use App\Models\Tax;
use App\Models\User;
use App\Jobs\SendMail;
use App\Helpers\Helpers;
use App\Models\BaseRate;
use App\Models\ProgramFee;
use App\Models\BankTaxRate;
use App\Models\CompanyUser;
use App\Models\ProgramCode;
use App\Models\ProgramRole;
use App\Models\ProgramType;
use Illuminate\Support\Str;
use App\Models\BankBaseRate;
use Illuminate\Http\Request;
use App\Models\ProgramChange;
use App\Models\BankMasterList;
use App\Models\PermissionData;
use App\Models\ProgramDiscount;
use Illuminate\Validation\Rule;
use App\Models\ProgramVendorFee;
use App\Models\ProgramBankDetails;
use App\Models\ProgramCompanyRole;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use App\Notifications\ChangesApproval;
use App\Notifications\ProgramCreation;
use App\Notifications\ProgramUpdation;
use App\Http\Resources\ProgramResource;
use App\Models\ProgramVendorBankDetail;
use App\Notifications\NewProgramMapping;
use App\Models\BankProductsConfiguration;
use App\Models\ProgramDealerDiscountRate;
use App\Models\ProgramVendorConfiguration;
use App\Models\ProgramVendorContactDetail;
use Carbon\Carbon;
use App\Models\SystemConfigurations;
use Illuminate\Support\Facades\Mail;
use App\Mail\ProgramStatusChanged;
use App\Mail\ProgramUpdatedMail;
use App\Helpers\NotificationHelper;
use App\Http\Resources\OdAccountResource;
use App\Http\Resources\ProgramDetailsResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class ProgramController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $searchQuery = $request->query('q');
        $searchAnchor = $request->query('asearch');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $fromDate = $request->query('fromdate');
        $bankId = $request->query('bank_id');
        $programType = $request->query('program_type');
        $page = $request->query('page', 1);

        // Default sorting: program name in ascending order
        $sortBy = $request->query('sortBy', 'name');
        $orderBy = $request->query('orderBy', 'asc');

        $query = Program::with(['programType', 'bank', 'programCode', 'anchor', 'changes'])
            ->orderBy($sortBy, $orderBy);

        if (!is_null($searchQuery)) {
            $query->search('%' . $searchQuery . '%');
        }

        if (!is_null($searchAnchor)) {
            $query->whereHas('anchor', function ($q) use ($searchAnchor) {
                $q->where('name', 'like', '%' . $searchAnchor . '%')
                    ->orWhere('branch_code', 'like', '%' . $searchAnchor . '%')
                    ->orWhere('organization_type', 'like', '%' . $searchAnchor . '%');
            });
        }

        if (!is_null($selectedStatus)) {
            $query->where('account_status', $selectedStatus);
        }

        if (!is_null($fromDate)) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if (!is_null($bankId)) {
            $query->where('bank_id', $bankId);
        }

        if (!is_null($programType)) {
            $query->whereHas('programType', function ($q) use ($programType) {
                $q->where('name', $programType);
            });
        }

        $programs = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $adminconfig = SystemConfigurations::first();
        $adminchecker = 0;
        if ($adminchecker) {
            $adminchecker = $adminconfig->admin_maker_checker;
        }

        foreach ($programs as $program) {
            $program['anchor'] = $program->getAnchor();
            $program['vendors'] = $program->getVendors();
            if ($adminchecker == 1 && $program['account_status'] === 'pending') {
                $program['account_status'] = 'pending_checker_approval';
            }
        }

        // Calculate total changes count
        $totalChangesCount = $programs->pluck('changes')->flatten()->count();

        $response = [
            'data' => ProgramUIResource::collection($programs),
            'total' => $programs->total(),
            'currentPage' => $programs->currentPage(),
            'lastPage' => $programs->lastPage(),
            'totalChanges' => $totalChangesCount,
        ];

        return response()->json($response, 200);
    }

    public function export(Request $request)
    {
        $searchQuery = $request->query('q');
        $searchAnchor = $request->query('asearch');
        $selectedStatus = $request->query('status');
        $fromDate = $request->query('fromdate');
        $bankId = $request->query('bank_id');
        $programType = $request->query('program_type');

        // Default sorting: program name in ascending order
        $sortBy = $request->query('sortBy', 'name');
        $orderBy = $request->query('orderBy', 'asc');

        $date = now()->format('Y-m-d');

        Excel::store(new ProgramsExport(
            $searchQuery,
            $searchAnchor,
            $selectedStatus,
            $fromDate,
            $bankId,
            $programType
        ), 'Programs' .$date.'.xlsx', 'exports');

        return Storage::disk('exports')->download('Programs' . $date.'.xlsx');
    }


    public function getPending(Request $request)
    {
        $searchQuery = $request->query('q');
        $searchAnchor = $request->query('asearch');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $fromDate = $request->query('fromdate');
        $bankId = $request->query('bank_id');
        $programType = $request->query('program_type');
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = Program::with(['programType', 'bank', 'programCode', 'anchor'])
            ->where('account_status', 'pending')
            ->orderBy($sortBy, $orderBy);

        if ($searchQuery) {
            $query->search('%' . $searchQuery . '%');
        }

        if (!is_null($searchAnchor)) {
            $query->whereHas('anchor', function ($q) use ($searchAnchor) {
                $q->where('name', 'like', '%' . $searchAnchor . '%')
                    ->orWhere('branch_code', 'like', '%' . $searchAnchor . '%')
                    ->orWhere('organization_type', 'like', '%' . $searchAnchor . '%');
            });
        }

        if ($fromDate) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($bankId) {
            $query->where('bank_id', $bankId);
        }

        if ($programType) {
            $query->whereHas('programType', function ($q) use ($programType) {
                $q->where('name', $programType);
            });
        }

        $programs = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $adminconfig = SystemConfigurations::first();
        $adminchecker = $adminconfig->admin_maker_checker;

        foreach ($programs as $program) {
            $program['anchor'] = $program->getAnchor();
            $program['vendors'] = $program->getVendors();
            if ($adminchecker == 1 && $program['account_status'] === 'pending') {
                $program['account_status'] = 'pending_checker_approval';
            }
        }

        $response = [
            'data' => ProgramUIResource::collection($programs),
            'total' => $programs->total(),
            'currentPage' => $programs->currentPage(),
            'lastPage' => $programs->lastPage(),
        ];

        return response()->json($response, 200);
    }

    public function getExhausted(Request $request)
    {
        $searchQuery = $request->query('q');
        $searchAnchor = $request->query('asearch');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $fromDate = $request->query('fromdate');
        $programType = $request->query('program_type');
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = Program::with(['programType', 'bank', 'programCode', 'anchor'])
            ->orderBy($sortBy, $orderBy);

        if ($searchQuery) {
            $query->where('name', 'LIKE', '%' . $searchQuery . '%');
        }

        if (!is_null($searchAnchor)) {
            $query->whereHas('anchor', function ($q) use ($searchAnchor) {
                $q->where('name', 'like', '%' . $searchAnchor . '%')
                    ->orWhere('branch_code', 'like', '%' . $searchAnchor . '%')
                    ->orWhere('organization_type', 'like', '%' . $searchAnchor . '%');
            });
        }

        if ($fromDate) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($programType) {
            $query->whereHas('programType', function ($q) use ($programType) {
                $q->where('name', $programType);
            });
        }

        $programs = $query->get();

        $exhaustedPrograms = $programs->filter(function ($program) {
            $utilizationAmount = $program->getUtilizationAmount();
            $programLimit = $program->program_limit;

            return $utilizationAmount >= $programLimit;
        });

        $exhaustedPrograms = new \Illuminate\Pagination\LengthAwarePaginator(
            $exhaustedPrograms->forPage($page, $itemsPerPage),
            $exhaustedPrograms->count(),
            $itemsPerPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return response()->json([
            'data' => ProgramUIResource::collection($exhaustedPrograms),
            'total' => $exhaustedPrograms->total(),
            'currentPage' => $exhaustedPrograms->currentPage(),
            'lastPage' => $exhaustedPrograms->lastPage(),
        ], 200);
    }

    public function getExpired(Request $request)
    {
        $searchQuery = $request->query('q');
        $searchAnchor = $request->query('asearch');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $fromDate = $request->query('fromdate');
        $bankId = $request->query('bank_id');
        $programType = $request->query('program_type');
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = Program::with(['programType', 'bank', 'programCode', 'anchor'])
            ->where('limit_expiry_date', '<=', now())
            ->orderBy($sortBy, $orderBy);

        if ($searchQuery) {
            $query->search('%' . $searchQuery . '%');
        }

        if (!is_null($searchAnchor)) {
            $query->whereHas('anchor', function ($q) use ($searchAnchor) {
                $q->where('name', 'like', '%' . $searchAnchor . '%')
                    ->orWhere('branch_code', 'like', '%' . $searchAnchor . '%')
                    ->orWhere('organization_type', 'like', '%' . $searchAnchor . '%');
            });
        }

        if ($fromDate) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($bankId) {
            $query->where('bank_id', $bankId);
        }

        if ($programType) {
            $query->whereHas('programType', function ($q) use ($programType) {
                $q->where('name', $programType);
            });
        }

        $programs = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        foreach ($programs as $program) {
            $program['anchor'] = $program->getAnchor();
            $program['vendors'] = $program->getVendors();
        }

        $response = [
            'data' => ProgramUIResource::collection($programs),
            'total' => $programs->total(),
            'currentPage' => $programs->currentPage(),
            'lastPage' => $programs->lastPage(),
        ];

        return response()->json($response, 200);
    }

    public function approvedPrograms(Request $request)
    {
        $searchQuery = $request->query('q');
        $searchAnchor = $request->query('asearch');
        $itemsPerPage = $request->query('itemsPerPage', 5);
        $selectedStatus = $request->query('status');
        $fromDate = $request->query('fromdate');
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = Program::with(['programType', 'bank', 'programCode', 'anchor'])
            ->orderBy($sortBy, $orderBy);

        if (!is_null($searchQuery)) {
            $query->search('%' . $searchQuery . '%');
        }

        if (!is_null($searchAnchor)) {
            $query->whereHas('anchor', function ($q) use ($searchAnchor) {
                $q->where('name', 'like', '%' . $searchAnchor . '%')
                    ->orWhere('branch_code', 'like', '%' . $searchAnchor . '%')
                    ->orWhere('organization_type', 'like', '%' . $searchAnchor . '%');
            });
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }
        if (!is_null($fromDate)) {
            $query->where('created_at', $fromDate);
        }

        // $query->where('account_status', 'pending')->orWhere('account_status', 'suspended');
        $query->where('account_status', 'pending');

        $programs = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        foreach ($programs as $program) {
            $program['anchor'] = $program->getAnchor();
            $program['vendors'] = $program->getVendors();
        }

        $response = [
            'data' => ProgramUIResource::collection($programs),
            'total' => $programs->total(),
            'currentPage' => $programs->currentPage(),
            'lastPage' => $programs->lastPage(),
        ];

        return response()->json($response, 200);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProgramRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $program = new ProgramDetailsResource(Program::with(
            'bank',
            'anchor',
            'discountDetails',
            'dealerDiscountRates',
            'fees',
            'programType',
            'programCode',
            'bankUserDetails',
            'bankDetails'
        )->find($id));

        return response()->json([
            'program' => $program,
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $request->validate([
            'name' => ['required'],
            'eligibility' => ['required', 'integer', 'max:100'],
        ], [
            'name' => 'Enter Program Name',
            'eligibility' => 'Enter Program Invoice Eligibility',
        ]);
        $program = Program::find($request->program_id);
        $discounts = [];
        $fees = [];
        $anchor_details = [];
        $bank_user_emails = [];
        $banksAsPerBank = [];
        if ($request->discounts !== '') {
            $discounts = json_decode($request->discounts);
        }
        if ($request->fees !== '') {
            $fees = json_decode($request->fees);
        }
        if ($request->anchor_emails !== '') {
            $anchor_details = json_decode($request->anchor_emails);
        }
        if ($request->bank_user_emails !== '') {
            $bank_user_emails = json_decode($request->bank_user_emails);
        }
        if ($request->bank_names_as_per_banks !== '') {
            $banksAsPerBank = json_decode($request->bank_names_as_per_banks);
        }
        try {
            DB::beginTransaction();

            $program->update([
                'name' => $request->name,
                // 'program_type_id' => $request->program_type_id,
                'program_code_id' => $request->has('program_code_id') && !empty($request->program_code_id) ? $request->program_code_id : $program->program_code_id,
                'eligibility' => $request->eligibility,
                'code' => $request->program_code,
                'invoice_margin' => $request->invoice_margin,
                'program_limit' => Str::replace(',', '', $request->program_limit),
                'approved_date' => Carbon::parse($request->approved_date)->format('Y-m-d'),
                'limit_expiry_date' => Carbon::parse($request->limit_expiry_date)->format('Y-m-d'),
                'max_limit_per_account' => Str::replace(',', '', $request->max_limit_per_account),
                //   'collection_account' => $request->collection_account,
                //   'factoring_payment_account' => $request->factoring_payment_account,
                'request_auto_finance' => $request->request_auto_finance == 'true' ? true : false,
                'stale_invoice_period' => $request->stale_invoice_period,
                'stop_supply' => $request->stop_supply,
                'min_financing_days' => $request->min_financing_days,
                'max_financing_days' => $request->has('max_financing_days') && !empty($request->max_financing_days) ? $request->max_financing_days : NULL,
                //   'segment' => $request->segment, N/A
                'auto_debit_anchor_financed_invoices' => $request->auto_debit_anchor_financed_invoices == 'true' ? true : false,
                'auto_debit_anchor_non_financed_invoices' => $request->auto_debit_anchor_non_financed_invoices == 'true' ? true : false,
                'anchor_can_change_due_date' => $request->anchor_can_change_due_date,
                'max_days_due_date_extension' => $request->max_days_due_date_extension,
                'days_limit_for_due_date_change' => $request->days_limit_for_due_date_change,
                'default_payment_terms' => $request->default_payment_terms,
                'anchor_can_change_payment_term' => $request->anchor_can_change_payment_term == 'true' ? true : false,
                //   'repayment_appropriation' => $request->repayment_appropriation,
                'mandatory_invoice_attachment' => $request->mandatory_invoice_attachment == 'true' ? true : false,
                'partner' => $request->partner,
                'recourse' => $request->recourse,
                'due_date_calculated_from' => $request->due_date_calculated_from,
                //   'buyer_invoice_approval_required' => $request->buyer_invoice_approval_required,
                //   'noa' => $request->noa,
                'account_status' => $request->account_status,
            ]);

            if ($program->programType->name == 'Dealer Financing') {
                if ($discounts && !empty($discounts)) {
                    $program->discountDetails()->delete();
                    foreach ($discounts as $discount) {
                        $program->discountDetails()->create([
                            'benchmark_title' => $request->benchmark_title,
                            'benchmark_rate' => $request->benchmark_rate,
                            'from_day' => $discount->from_day,
                            'to_day' => $discount->to_day,
                            'business_strategy_spread' => round((float)$discount->business_strategy_spread, 2),
                            'credit_spread' => round((float)$discount->credit_spread, 2),
                            'total_spread' => $discount->total_spread,
                            'total_roi' => $discount->total_roi,
                            'limit_block_overdue_days' => $request->limit_block_overdue_days,
                            'tax_on_discount' => (float)Str::replace(',', '', $request->discount_posted),
                            'penal_discount_on_principle' => $request->penal_discount_on_principle,
                            'discount_type' => $request->discount_type,
                            'anchor_fee_recovery' => $request->anchor_fee_recovery,
                            'grace_period' => $request->grace_period,
                            'grace_period_discount' => $request->grace_period_discount,
                            'maturity_handling_on_holidays' => $request->maturity_handling_on_holidays,
                            'discount_on_posted_discount_spread' => $request->discount_on_posted_discount_spread ? Str::replace(',', '', $request->discount_on_posted_discount_spread) : NULL,
                            'discount_on_posted_discount' => $request->discount_on_posted_discount ? Str::replace(',', '', $request->discount_on_posted_discount) : NULL,
                        ]);
                    }
                }
            }

            if ($program->programType->name == 'Vendor Financing') {
                if ($discounts && !empty($discounts)) {
                    $program->discountDetails()->delete();
                    foreach ($discounts as $discount) {
                        $program->discountDetails()->create([
                            'benchmark_title' => $request->benchmark_title,
                            'benchmark_rate' => $request->benchmark_rate,
                            'reset_frequency' => $request->reset_frequency,
                            'days_frequency_days' => $request->days_frequency_days,
                            'business_strategy_spread' => round((float)$discount->business_strategy_spread, 2),
                            'credit_spread' => (float)$discount->credit_spread,
                            'total_spread' => $discount->total_spread,
                            'total_roi' => $discount->total_roi,
                            'from_day' => $discount->from_day,
                            'to_day' => $discount->to_day,
                            'anchor_discount_bearing' => $request->anchor_discount_bearing,
                            'vendor_discount_bearing' => $request->vendor_discount_bearing,
                            'discount_type' => $request->discount_type,
                            'limit_block_overdue_days' => $request->limit_block_overdue_days,
                            'tax_on_discount' => $request->discount_posted,
                            'penal_discount_on_principle' => $request->penal_discount_on_principle,
                            'anchor_fee_recovery' => $request->anchor_fee_recovery,
                            'grace_period' => $request->grace_period,
                            'grace_period_discount' => $request->grace_period_discount,
                            'maturity_handling_on_holidays' => $request->maturity_handling_on_holidays,
                            'discount_on_posted_discount_spread' => $request->discount_on_posted_discount_spread ? Str::replace(',', '', $request->discount_on_posted_discount_spread) : NULL,
                            'discount_on_posted_discount' => $request->discount_on_posted_discount ? Str::replace(',', '', $request->discount_on_posted_discount) : NULL,
                        ]);
                    }
                }
            }

            if ($fees && !empty($fees)) {
                $program->fees()->delete();
                foreach ($fees as $fee) {
                    $program->fees()->create([
                        'fee_name' => $fee->fee_name,
                        'type' => $fee->type,
                        'value' => $fee->value,
                        //   'per_amount' => $request->has('fee_per_amount') && !empty($request->fee_per_amount) && count($request->fee_per_amount) > 0 && array_key_exists($key, $request->fee_per_amount) && !empty($request->fee_per_amount[$key]) ? $request->fee_per_amount[$key] : NULL,
                        'vendor_bearing_discount' => isset($fee->vendor_bearing_discount) ? $fee->vendor_bearing_discount : NULL,
                        'anchor_bearing_discount' => isset($fee->anchor_bearing_discount) ? $fee->anchor_bearing_discount : NULL,
                        'taxes' => $fee->taxes,
                    ]);
                }
            }

            //   if ($request->has('dealer_fee_names') && count($request->dealer_fee_names) > 0 && $request->has('dealer_fee_types') && count($request->dealer_fee_types) > 0 && $request->has('dealer_fee_values') && count($request->dealer_fee_values) > 0) {
            //     $program->fees()->delete();
            //     foreach ($request->dealer_fee_names as $key => $value) {
            //       if (array_key_exists($key, $request->dealer_fee_names) && !empty($request->dealer_fee_names[$key]) && array_key_exists($key, $request->dealer_fee_values) && !empty($request->dealer_fee_values[$key])) {
            //         $program->fees()->create([
            //           'fee_name' => $value,
            //           'type' => $request->dealer_fee_types[$key],
            //           'value' => $request->dealer_fee_values[$key],
            //           'per_amount' => $request->has('dealer_fee_per_amount') && !empty($request->dealer_fee_per_amount) && count($request->dealer_fee_per_amount) > 0 && array_key_exists($key, $request->dealer_fee_per_amount) && !empty($request->dealer_fee_per_amount[$key]) ? $request->dealer_fee_per_amount[$key] : NULL,
            //           'dealer_bearing' => array_key_exists($key, $request->fee_dealer_bearing_discount) && !empty($request->fee_dealer_bearing_discount[$key]) ? $request->fee_dealer_bearing_discount[$key] : NULL,
            //           'taxes' => array_key_exists($key, $request->dealer_taxes) ? $request->dealer_taxes[$key] : NULL,
            //         ]);
            //       }
            //     }
            //   }

            if ($anchor_details && !empty($anchor_details)) {
                $program->anchorDetails()->delete();
                foreach ($anchor_details as $anchor) {
                    $program->anchorDetails()->create([
                        'email' => $anchor->email,
                        'phone_number' => $anchor->phone_number,
                    ]);
                }
            }

            if ($bank_user_emails && !empty($bank_user_emails)) {
                $program->bankUserDetails()->delete();
                foreach ($bank_user_emails as $key => $bank_user) {
                    $program->bankUserDetails()->create([
                        'email' => $bank_user->email,
                        'name' => $bank_user->name,
                        'phone_number' => $bank_user->phone_number,
                    ]);
                }
            }

            if ($banksAsPerBank && !empty($banksAsPerBank)) {
                $program->bankDetails()->delete();
                foreach ($banksAsPerBank as $bank) {
                    $program->bankDetails()->create([
                        'name_as_per_bank' => $bank->name_as_per_bank,
                        'account_number' => $bank->account_number,
                        'bank_name' => $bank->bank_name,
                        'branch' => $bank->branch,
                        'swift_code' => $bank->swift_code,
                        'account_type' => $bank->account_type,
                    ]);
                }
            }

            DB::commit();

            $creator = User::find($program->created_by);
            if ($creator) {
                \Mail::to($creator->email)->send(new \App\Mail\ProgramUpdatedMail($program));
            }

            NotificationHelper::createAdminNotification(
                'Program Updated',
                "Program #{$program->name} has been updated successfully"
            );

            return response()->json(['message' => 'Program updated successfully', 'data' => $program], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json(['message' => $th->getMessage()], 500);
            throw $th;
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Program $program)
    {
        //
    }

    public function exhaustedPrograms(Request $request)
    {
        $programs = Program::all();

        $program_ids = $programs->filter(function ($value) {
            return $value->utilized_amount >= $value->program_limit;
        })
            ->pluck('id');

        $programs = Program::with('programType', 'programCode')->whereIn('id', $program_ids)->paginate(10);

        foreach ($programs as $program) {
            $program['anchor'] = $program->getAnchor();
            // If program is Vendor Financing Receivable, get vendors
            if ($program->programType->name == 'Vendor Financing' && $program->programCode->name == 'Vendor Financing Receivable') {
                $program['vendors'] = $program->getVendors();
            }
            // If program is Factoring, get buyers
            if ($program->programType->name == 'Vendor Financing' && ($program->programCode->name == 'Factoring With Recourse' || $program->programCode->name == 'Factoring Without Recourse')) {
                $program['vendors'] = $program->getBuyers();
            }
            // If program is dealer financing,  get dealers
            if ($program->programType->name == 'Dealer Financing') {
                $program['vendors'] = $program->getDealers();
            }
            $program['utilized_amount'] = $program->utilized_amount;
        }

        if (request()->wantsJson()) {
            return response()->json(['data' => $programs]);
        }
    }

    public function expiredPrograms(Request $request)
    {
        $programs = Program::with('programType', 'programCode')->whereDate('limit_expiry_date', '<=', now())->paginate(10);

        foreach ($programs as $program) {
            $program['anchor'] = $program->getAnchor();
            // If program is Vendor Financing Receivable, get vendors
            if ($program->programType->name == 'Vendor Financing' && $program->programCode->name == 'Vendor Financing Receivable') {
                $program['vendors'] = $program->getVendors();
            }
            // If program is Factoring, get buyers
            if ($program->programType->name == 'Vendor Financing' && ($program->programCode->name == 'Factoring With Recourse' || $program->programCode->name == 'Factoring Without Recourse')) {
                $program['vendors'] = $program->getBuyers();
            }
            // If program is dealer financing,  get dealers
            if ($program->programType->name == 'Dealer Financing') {
                $program['vendors'] = $program->getDealers();
            }
            $program['utilized_amount'] = $program->utilized_amount;
        }

        if (request()->wantsJson()) {
            return response()->json(['data' => $programs]);
        }
    }

    public function activatePrograms(Request $request)
    {
        $ids = $request->ids;

        foreach ($ids as $id) {
            $program = Program::find($id);
            $message = '';
            $bank_users = BankUser::whereHas('user', function ($query) {
                $query->whereHas('roles', function ($query) {
                    $query->whereHas('permissions', function ($query) {
                        $query->where('name', 'Manage Platform Configurations')
                            ->orWhere('name', 'Manage Product Configurations')
                            ->orWhere('name', 'Approve Product Configurations')
                            ->orWhere('name', 'Program Changes Checker');
                    });
                });
            })
                ->where('bank_id', $program->bank->id)
                ->get();

            if ($bank_users->count() > 0) {
                $current_value = $program->account_status;

                ProposedConfigurationChange::create([
                    'user_id' => auth()->id(),
                    'modeable_type' => Bank::class,
                    'modeable_id' => $program->bank->id,
                    'configurable_type' => Program::class,
                    'configurable_id' => $program->id,
                    'old_value' => $current_value,
                    'new_value' => $current_value == 'active' ? 'suspended' : 'active',
                    'field' => 'account_status',
                    'description' => 'Changed program status from to ' . $current_value == 'active' ? 'suspended' : 'active'
                ]);

                $message = 'Changes in program configuration awaiting approval';
            } else {
                if ($request->status == 'active') {
                    $program->account_status = 'active';
                } else if ($request->status == 'inactive') {
                    $program->account_status = 'suspended';
                } else {
                    if ($program->account_status == 'pending' || $program->account_status == 'suspended') {
                        $program->account_status = 'active';
                    } else {
                        $program->account_status = 'suspended';
                    }
                }
                $program->save();

                $message = 'Changes in program configuration updated successfully';
            }
        }

        NotificationHelper::createAdminNotification(
            'Program Status Changed',
            "Program #{$program->name} Status has been updated successfully to {$request->status}",
        );

        return response()->json([
            'message' => $message,
        ]);
    }

    public function activateAdminPrograms(Request $request)
    {
        $ids = $request->ids;

        foreach ($ids as $id) {
            $program = Program::find($id);

            if ($program) {
                if ($program->status == 'pending') {
                    if ($request->status == 'active') {
                        $program->status = 'approved';
                        $program->account_status = 'active';
                    } else if ($request->status == 'inactive') {
                        $program->status = 'rejected';
                    }

                    $program->save();

                    $contactPerson = User::find($program->created_by);
                    if ($contactPerson) {
                        Mail::to($contactPerson->email)->send(new ProgramStatusChanged($program, $program->status));
                    } else {
                        \Log::warning("Contact person not found for program ID: {$id}");
                    }
                } else {
                    \Log::info("Program ID {$id} already has a status of '{$program->status}', so no changes were made.");
                }
            } else {
                \Log::warning("Program not found with ID: {$id}");
            }
        }

        NotificationHelper::createAdminNotification(
            'Program Status Changed',
            "Programs with the specified IDs have been updated successfully based on pending status"
        );

        return response()->json([
            'message' => 'Programs updated successfully for pending status only',
        ]);
    }



    public function checkForProgramChanges()
    {
        $count = ProgramChange::count();
        return response()->json([
            'programchange' => $count,
        ]);
    }

    public function update2(Request $request)
    {
        $request->validate([
            'name' => ['required'],
            'eligibility' => ['required', 'integer', 'max:100'],
        ], [
            'name.required' => 'Enter Program Name',
            'eligibility.required' => 'Enter Program Invoice Eligibility',
        ]);

        $program = Program::find($request->program_id);

        // Store the current values before making changes
        $originalProgramData = $program->getAttributes();
        $update_data = [];
        $changes = [];

        // Prepare the fields that can be updated
        $programFields = [
            'name',
            'program_code_id',
            'eligibility',
            'code',
            'invoice_margin',
            'program_limit',
            'approved_date',
            'limit_expiry_date',
            'max_limit_per_account',
            'collection_account',
            'request_auto_finance',
            'stale_invoice_period',
            'fldg_days',
            'min_financing_days',
            'max_financing_days',
            'segment',
            'auto_debit_anchor_financed_invoices',
            'auto_debit_anchor_non_financed_invoices',
            'anchor_can_change_due_date',
            'max_days_due_date_extension',
            'days_limit_for_due_date_change',
            'default_payment_terms',
            'anchor_can_change_payment_term',
            'repayment_appropriation',
            'mandatory_invoice_attachment',
            'partner',
            'recourse',
            'due_date_calculated_from',
            'noa',
            'account_status',
            'stop_supply'
        ];

        // Loop through the fields to find changes
        foreach ($programFields as $field) {
            $newValue = $request->$field ?? null; // Get the new value from the request

            // Treat false and 0 as equivalent
            if (($originalProgramData[$field] == 0 && !$newValue) || ($originalProgramData[$field] === false && $newValue == 0)) {
                continue; // Skip as no change
            }

            // Check if the value has changed
            if ($originalProgramData[$field] != $newValue) {
                $update_data[$field] = $newValue; // Prepare for update
                $changes[$field] = $newValue; // Add to changes
            }
        }

        // If changes exist, save them to the changes array in the required format
        if (!empty($changes)) {
            $changesJson = json_encode(['Program Details' => $changes]);

            try {
                DB::beginTransaction();

                // Store changes in the ProgramChange table
                ProgramChange::create([
                    'program_id' => $program->id,
                    'changes' => $changesJson, // Encode as JSON
                    'user_id' => auth()->id(),
                ]);

                // Update the program with new values

                DB::commit();

                return response()->json(['message' => 'Program updated successfully', 'data' => $program], 200);
            } catch (\Throwable $th) {
                info($th);
                DB::rollback();
                return response()->json(['message' => $th->getMessage()], 500);
            }
        }

        return response()->json(['message' => 'No changes detected'], 200);
    }

    public function approveChanges(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'program_id' => ['required', 'exists:programs,id'],
            ], [
                'program_id.required' => 'The Program ID is a mandatory field and must be provided.',
                'program_id.exists' => 'The specified Program ID does not exist in our records. Please check and try again.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        }

        $programChange = ProgramChange::where('program_id', $request->program_id)->latest()->first();

        if (!$programChange) {
            return response()->json(['message' => 'No changes found for this program'], 404);
        }

        $changes = json_decode($programChange->changes, true)['Program Details'];

        $program = Program::find($request->program_id);

        $update_data = [];

        $programAttributes = $program->getAttributes();

        foreach ($changes as $field => $newValue) {
            if (array_key_exists($field, $programAttributes)) {
                if ($newValue === false || $newValue === 'false') {
                    $newValue = 0;
                } elseif ($newValue === true || $newValue === 'true') {
                    $newValue = 1;
                }
                $update_data[$field] = $newValue;
            }
        }

        if (!empty($update_data)) {
            try {
                DB::beginTransaction();

                $program->update($update_data);

                $programChange->delete();

                DB::commit();

                return response()->json(['message' => 'Program updated successfully', 'data' => $program], 200);
            } catch (\Throwable $th) {
                info($th);
                DB::rollback();
                return response()->json(['message' => $th->getMessage()], 500);
            }
        }

        return response()->json(['message' => 'No changes to approve'], 200);
    }

    public function rejectChanges(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'program_id' => ['required', 'exists:programs,id'],
            ], [
                'program_id.required' => 'The Program ID is a mandatory field and must be provided.',
                'program_id.exists' => 'The specified Program ID does not exist in our records. Please check and try again.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        }

        $programChange = ProgramChange::where('program_id', $request->program_id)->latest()->first();

        if (!$programChange) {
            return response()->json(['message' => 'No changes found to reject for this program'], 404);
        }

        try {
            DB::beginTransaction();

            $programChange->delete();

            DB::commit();

            return response()->json(['message' => 'Changes rejected successfully'], 200);
        } catch (\Throwable $th) {
            info($th);
            DB::rollback();
            return response()->json(['message' => $th->getMessage()], 500);
        }
    }

    public function updateAccountStatus(Request $request)
    {
        // Validate the incoming request
        $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'account_status' => ['required', 'in:pending,active,suspended'], // Ensuring account_status is one of the enum values
        ], [
            'program_id.required' => 'Program ID is mandatory.',
            'account_status.required' => 'Account status is mandatory.',
            'account_status.in' => 'Account status must be one of: pending, active, suspended.',
        ]);

        // Fetch the program from the database
        $program = Program::find($request->program_id);

        // Fetch the original program data
        $originalProgramData = $program->getAttributes();
        $update_data = [];
        $changes = [];

        $newAccountStatus = $request->account_status;

        // Check if there is a change in account status
        if ($originalProgramData['account_status'] !== $newAccountStatus) {
            // Prepare the new account status for update
            $update_data['account_status'] = $newAccountStatus;
            $changes['account_status'] = $newAccountStatus;
        }

        // Proceed only if there are changes
        if (!empty($changes)) {
            // Clear previous program changes for this program
            ProgramChange::where('program_id', $program->id)->delete(); // Delete old changes

            // Encode the changes as JSON string
            $changesJson = json_encode(['Program Details' => $changes]);

            try {
                DB::beginTransaction();

                // Create a new record in ProgramChange
                ProgramChange::create([
                    'program_id' => $program->id,
                    'changes' => $changesJson, // Store the changes as a JSON string
                    'user_id' => auth()->id(),
                ]);

                DB::commit();

                // Return success response
                return response()->json(['message' => 'Account status updated successfully', 'data' => $program], 200);
            } catch (\Throwable $th) {
                // Rollback if something goes wrong
                DB::rollback();
                info($th);
                return response()->json(['message' => 'An error occurred while updating the account status: ' . $th->getMessage()], 500);
            }
        }

        // Return if no changes were detected
        return response()->json(['message' => 'No changes detected for account status'], 200);
    }

    public function applyProgramChanges(Request $request)
    {
        $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
        ], [
            'program_id.required' => 'Program ID is required.',
            'program_id.exists' => 'The specified program does not exist.',
        ]);

        $programId = $request->program_id;

        $programChange = ProgramChange::where('program_id', $programId)
            ->latest()
            ->first();

        if (!$programChange) {
            return response()->json(['message' => 'No pending changes found for this program.'], 404);
        }

        $changes = json_decode($programChange->changes, true)['Program Details'] ?? [];

        if (empty($changes)) {
            return response()->json(['message' => 'No valid changes found to apply.'], 400);
        }

        try {
            DB::beginTransaction();

            Program::where('id', $programId)->update($changes);

            $programChange->delete();

            DB::commit();

            return response()->json(['message' => 'Program updated successfully with the latest changes.'], 200);
        } catch (\Throwable $th) {
            DB::rollback();
            info($th);
            return response()->json(['message' => 'An error occurred while applying changes: ' . $th->getMessage()], 500);
        }
    }

    public function Programdeactivate(string $id): JsonResponse
    {
        $program = DB::table('programs')->where('id', $id)->first();

        if (!$program) {
            return response()->json(['message' => 'Program not found'], 404);
        }

        DB::transaction(function () use ($program) {
            DB::table('program_changes')->insert([
                'program_id' => $program->id,
                'user_id' => auth()->id(),
                'changes' => json_encode(['account_status' => 'suspended']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Program deactivated successfully']);
    }

    public function Programapprove(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'program_id' => 'required|exists:programs,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
            ], 400);
        }

        $program = DB::table('programs')->where('id', $request->program_id)->first();

        $latestChange = DB::table('program_changes')
            ->where('program_id', $program->id)
            ->orderBy('created_at', 'desc')
            ->first();

        if ($latestChange) {
            $changes = json_decode($latestChange->changes, true);
            $nextStatus = $changes['account_status'];
        } else {
            return response()->json([
                'status' => false,
                'message' => 'No changes found for this program.',
            ], 400);
        }

        DB::transaction(function () use ($program, $nextStatus) {

            DB::table('program_changes')->insert([
                'program_id' => $program->id,
                'user_id' => auth()->id(),
                'changes' => json_encode(['account_status' => $nextStatus]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('programs')->where('id', $program->id)->update([
                'account_status' => $nextStatus,
                'updated_at' => now(),
            ]);
        });

        DB::table('program_changes')->where('program_id', $program->id)->delete();

        return response()->json(['message' => 'Program updated successfully']);
    }

    public function Programactivate(string $id): JsonResponse
    {
        $program = DB::table('programs')->where('id', $id)->first();

        if (!$program) {
            return response()->json(['message' => 'Program not found'], 404);
        }


        DB::transaction(function () use ($program) {
            DB::table('program_changes')->insert([
                'program_id' => $program->id,
                'user_id' => auth()->id(),
                'changes' => json_encode(['account_status' => 'active']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Program activated successfully']);
    }

    public function Programreject(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'program_id' => 'required|exists:programs,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
            ], 400);
        }

        $program = DB::table('programs')->where('id', $request->program_id)->first();

        DB::transaction(function () use ($program) {
            DB::table('program_changes')->where('program_id', $program->id)->delete();
        });

        // Return a success response
        return response()->json(['message' => 'Program rejected successfully']);
    }

    public function vendorsData(Request $request, $id)
    {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);

        $data = OdAccountResource::collection(
            ProgramVendorConfiguration::where('program_id', $id)
                ->when($searchQuery && $searchQuery != '', function ($query) use ($searchQuery) {
                    return $query->whereHas('company', function ($q) use ($searchQuery) {
                        $q->where('name', 'LIKE', '%' . $searchQuery . '%');
                    })
                    ->orWhereHas('buyer', function ($q) use ($searchQuery) {
                        $q->where('name', 'LIKE', '%' . $searchQuery . '%');
                    });
                })
                ->paginate($itemsPerPage)
            )
            ->response()
            ->getData();

        return response()->json($data);
    }

    private function getVendorDetails($company, $program)
    {
        if ($program->programType->name === Program::DEALER_FINANCING) {
            $isVendorReceivable = true;
        } else {
            if ($program->programCode->name === Program::VENDOR_FINANCING_RECEIVABLE) {
                $isVendorReceivable = true;
            } else {
                $isVendorReceivable = false;
            }
        }

        $field = $isVendorReceivable ? 'company_id' : 'buyer_id';

        $pipeline = $company->pipelineAmount($program);
        $utilized = $company->utilizedAmount($program);

        return [
            'program' => $program,
            'vendor_configuration' => ProgramVendorConfiguration::with('user')
                ->where($field, $company->id)
                ->where('program_id', $program->id)
                ->selectRaw('id, CAST(sanctioned_limit AS UNSIGNED) AS sanctioned_limit, payment_account_number, limit_expiry_date, limit_review_date, request_auto_finance, auto_approve_finance, eligibility, status, created_by, is_approved')
                ->first(),
            'vendor_discount_details' => ProgramVendorDiscount::where($field, $company->id)
                ->where('program_id', $program->id)
                ->select('id', 'benchmark_title', 'benchmark_rate', 'business_strategy_spread', 'credit_spread', 'total_spread', 'total_roi', 'anchor_discount_bearing', 'vendor_discount_bearing', 'penal_discount_on_principle', 'grace_period', 'grace_period_discount', 'maturity_handling_on_holidays', 'from_day', 'to_day')
                ->get(),
            'vendor_bank_details' => ProgramVendorBankDetail::where($field, $company->id)
                ->where('program_id', $program->id)
                ->select('id', 'name_as_per_bank', 'account_number', 'bank_name', 'branch', 'swift_code', 'account_type')
                ->get(),
            'vendor_fee_details' => ProgramVendorFee::where($field, $company->id)
                ->where('program_id', $program->id)
                ->select('id', 'fee_name', 'type', 'value', 'anchor_bearing_discount', 'vendor_bearing_discount', 'dealer_bearing', 'taxes', 'dealer_bearing', 'per_amount')
                ->get(),
            'pipeline' => $pipeline,
            'utilized' => $utilized,
        ];
    }
}
