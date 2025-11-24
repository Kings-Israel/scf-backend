<?php

namespace App\Http\Controllers;

use App\Exports\CompaniesExport;
use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\CompanyUIResource;
use App\Models\Company;
use App\Models\Pipeline;
use Illuminate\Http\Request;
use App\Models\Bank;
use App\Models\User;
use App\Models\CompanyChange;
use App\Models\CompanyRelationshipManager;
use App\Mail\CompanyStatusChanged;
use Illuminate\Support\Facades\Mail;
use App\Helpers\NotificationHelper;
use App\Models\ProgramCompanyRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class CompanyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $searchQuery = $request->query('q');
        $searchBranchCode = $request->query('branch_code');
        $searchCompanyType = $request->query('company_type');
        $selectedStatus = $request->query('status');
        $selectedApprovalStatus = $request->query('approval_status');
        $selectedBank = $request->query('bank');
        $itemsPerPage = $request->query('itemsPerPage', 50);
        $program_role_type = $request->query('selected_company_type');
        $page = $request->query('page', 1);

        // Default sorting: name in ascending order
        $sortBy = $request->query('sortBy', 'name');
        $orderBy = $request->query('orderBy', 'asc');

        $query = Company::query();

        if (!is_null($searchQuery)) {
            $query->where('name', 'like', '%' . $searchQuery . '%')
                ->orWhere('business_identification_number', 'like', '%' . $searchQuery . '%')
                ->orWhere('unique_identification_number', 'like', '%' . $searchQuery . '%');
        }

        if (!is_null($searchBranchCode)) {
            $query->where('branch_code', 'like', '%' . $searchBranchCode . '%');
        }

        if (!is_null($searchCompanyType)) {
            $query->where('organization_type', 'like', '%' . $searchCompanyType . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        if (!is_null($selectedApprovalStatus)) {
            $query->where('approval_status', $selectedApprovalStatus);
        }

        if (!is_null($selectedBank)) {
            $query->where('bank_id', $selectedBank);
        }

        $query->when($program_role_type && $program_role_type != '', function ($query) use ($program_role_type) {
            $query->whereHas('roles', function ($query) use ($program_role_type) {
                    $query->whereIn('name', [$program_role_type]);
                });
        });

        // Apply default sorting
        $query->orderBy($sortBy, $orderBy);

        $companies = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        // Calculate total changes count
        $totalChangesCount = $query->withCount('changes')->get()->sum('changes_count');

        $response = [
            'data' => CompanyResource::collection($companies),
            'total' => $companies->total(),
            'currentPage' => $companies->currentPage(),
            'lastPage' => $companies->lastPage(),
            'totalChanges' => $totalChangesCount,
        ];

        return response()->json($response, 200);
    }

    public function export(Request $request)
    {
        $searchQuery = $request->query('q');
        $searchBranchCode = $request->query('branch_code');
        $searchCompanyType = $request->query('company_type');
        $selectedStatus = $request->query('status');
        $selectedApprovalStatus = $request->query('approval_status');
        $selectedBank = $request->query('bank');
        $program_role_type = $request->query('selected_company_type');

        $date = now()->format('Y-m-d');

        Excel::store(new CompaniesExport($searchQuery, $searchBranchCode, $searchCompanyType, $selectedStatus, $selectedApprovalStatus, $selectedBank, $program_role_type), 'Companies-' . $date .'.xlsx', 'exports');

        return Storage::disk('exports')->download('Companies-' . $date . '.xlsx');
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
    public function store(StoreCompanyRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $opportunity = Company::whereId($id)->with('relationshipManagers')->firstOrFail();

        $opportunity->load('companyUsers.user', 'documents', 'pipeline', 'bank', 'roles', 'bankDetails', 'programs.programType', 'programs.programCode');

        $opportunity->logo = url($opportunity->logo);

        return $opportunity;
    }

    public function edit(Request $request)
    {
        $company = Company::whereId($request->company_id)->firstOrFail();
        $company->name = $request->input('companyName');
        $company->top_level_borrower_limit = $request->input('topLevelBorrowerLimit');
        $company->limit_expiry_date = $request->input('limitExpiryDate');
        $company->unique_identification_number = $request->input('uniqueIdentificationNo');
        $company->branch_code = $request->input('branchCode');
        $company->business_identification_number = $request->input('businessIdentificationNo');
        $company->organization_type = $request->input('organizationType');
        $company->customer_type = $request->input('bankCustomer');
        $company->kra_pin = $request->input('kraPin');
        $company->cust_ancode = $request->input('CUST_ANCODE');
        $company->city = $request->input('city');
        $company->postal_code = $request->input('postalCode');
        $company->address = $request->input('address');

        if ($request->hasFile('companyLogo')) {
            $file = $request->file('companyLogo');
            $path = $file->store('public/companies/logos');
            $companyLogoPath = str_replace('public/', 'storage/', $path);
            $company->logo = $companyLogoPath;
        }
        if ($company) {
            $rlmanager = CompanyRelationshipManager::where('company_id', $request->company_id)->first();

            if ($request->relationshipManagerName != null && $request->relationshipManagerEmail != null && $request->relationshipManagerMobile != null) {
                if (!$rlmanager) {
                    $rlmanager = new CompanyRelationshipManager();
                    $rlmanager->company_id = $request->company_id;
                }
                $rlmanager->name = $request->relationshipManagerName;
                $rlmanager->email = $request->relationshipManagerEmail;
                $rlmanager->phone_number = $request->relationshipManagerMobile;
                $rlmanager->save();
            }

            $company->save();

            // Send email to the user who created the company
            $creator = User::find($company->created_by);
            if ($creator) {
                \Mail::to($creator->email)->send(new \App\Mail\CompanyUpdated($company));
            }


            NotificationHelper::createAdminNotification(
                'Company Updated',
                "Company #{$company->name} has been updated successfully"
            );

            return response()->json(['message' => 'Company updated successfully'], 201);
        } else {
            return response()->json(['message' => 'Company not found'], 404);
        }
    }

    public function edit2(Request $request)
    {
        $company = Company::whereId($request->company_id)->firstOrFail();
        $originalCompanyData = $company->getAttributes();
        $update_data = [];
        $changes = [];

        // Update company fields if they are changed
        $fieldsToCheck = [
            'name' => 'companyName',
            'top_level_borrower_limit' => 'topLevelBorrowerLimit',
            'limit_expiry_date' => 'limitExpiryDate',
            'unique_identification_number' => 'uniqueIdentificationNo',
            'branch_code' => 'branchCode',
            'business_identification_number' => 'businessIdentificationNo',
            'organization_type' => 'organizationType',
            'customer_type' => 'bankCustomer',
            'kra_pin' => 'kraPin',
            'cust_ancode' => 'CUST_ANCODE',
            'city' => 'city',
            'postal_code' => 'postalCode',
            'address' => 'address'
        ];

        foreach ($fieldsToCheck as $field => $input) {
            $newValue = $request->input($input);
            if ($newValue !== null && $originalCompanyData[$field] != $newValue) {
                $update_data[$field] = $newValue;
                $changes[$field] = $newValue;
            }
        }

        // Handle logo file upload if changed
        if ($request->hasFile('companyLogo')) {
            $file = $request->file('companyLogo');
            $path = $file->store('public/companies/logos');
            $companyLogoPath = str_replace('public/', 'storage/', $path);

            if ($originalCompanyData['logo'] !== $companyLogoPath) {
                $update_data['logo'] = $companyLogoPath;
                $changes['logo'] = $companyLogoPath;
            }
        }

        if (!empty($update_data)) {
            try {
                DB::beginTransaction();

                // Update company relationship manager if details are provided
                $rlmanager = CompanyRelationshipManager::where('company_id', $request->company_id)->first();
                if ($request->relationshipManagerName && $request->relationshipManagerEmail && $request->relationshipManagerMobile) {
                    if (!$rlmanager) {
                        $rlmanager = new CompanyRelationshipManager();
                        $rlmanager->company_id = $request->company_id;
                    }
                    $rlmanager->name = $request->relationshipManagerName;
                    $rlmanager->email = $request->relationshipManagerEmail;
                    $rlmanager->phone_number = $request->relationshipManagerMobile;
                    $rlmanager->save();
                }

                // Save changes to the CompanyChange table
                CompanyChange::create([
                    'company_id' => $company->id,
                    'changes' => json_encode(['Company Details' => $changes]),
                    'user_id' => auth()->id(),
                ]);


                DB::commit();

                // Send email notification to the creator
                // $creator = User::find($company->created_by);
                // if ($creator) {
                //     \Mail::to($creator->email)->send(new \App\Mail\CompanyUpdated($company));
                // }

                // Create an admin notification
                NotificationHelper::createAdminNotification(
                    'Company Updated',
                    "Company #{$company->name} has been updated successfully"
                );

                return response()->json(['message' => 'Company updated successfully'], 201);
            } catch (\Throwable $th) {
                DB::rollback();
                return response()->json(['message' => $th->getMessage()], 500);
            }
        }

        return response()->json(['message' => 'No changes detected'], 200);
    }



    // public function edit(Request $request)
    // {
    //     $company = Company::whereId($request->company_id)->firstOrFail();
    //     $company->name = $request->input('companyName');
    //     $company->top_level_borrower_limit = $request->input('topLevelBorrowerLimit');
    //     $company->limit_expiry_date = $request->input('limitExpiryDate');
    //     $company->unique_identification_number = $request->input('uniqueIdentificationNo');
    //     $company->branch_code = $request->input('branchCode');
    //     $company->business_identification_number = $request->input('businessIdentificationNo');
    //     $company->organization_type = $request->input('organizationType');
    //     $company->customer_type = $request->input('bankCustomer');
    //     $company->kra_pin = $request->input('kraPin');
    //     $company->cust_ancode = $request->input('CUST_ANCODE');
    //     $company->city = $request->input('city');
    //     $company->postal_code = $request->input('postalCode');
    //     $company->address = $request->input('address');

    //     if ($request->hasFile('companyLogo')) {
    //         $file = $request->file('companyLogo');
    //         $path = $file->store('public/companies/logos');
    //         $companyLogoPath = str_replace('public/', 'storage/', $path);
    //         $company->logo = $companyLogoPath;
    //     }
    //     if ($company) {
    //         $rlmanager = CompanyRelationshipManager::where('company_id', $request->company_id)->first();

    //         if ($request->relationshipManagerName != null && $request->relationshipManagerEmail != null && $request->relationshipManagerMobile != null) {
    //             if (!$rlmanager) {
    //                 $rlmanager = new CompanyRelationshipManager();
    //                 $rlmanager->company_id = $request->company_id;
    //             }
    //             $rlmanager->name = $request->relationshipManagerName;
    //             $rlmanager->email = $request->relationshipManagerEmail;
    //             $rlmanager->phone_number = $request->relationshipManagerMobile;
    //             $rlmanager->save();
    //         }

    //         $company->save();

    //         // Send email to the user who created the company
    //         $creator = User::find($company->created_by);
    //         if ($creator) {
    //             \Mail::to($creator->email)->send(new \App\Mail\CompanyUpdated($company));
    //         }

    //         NotificationHelper::createAdminNotification(
    //             'Company Update',
    //             'The Company was updated successfully: ' . $company->name,
    //         );

    //         return response()->json(['message' => 'Company updated successfully'], 201);
    //     } else {
    //         return response()->json(['message' => 'Company not found'], 404);
    //     }
    // }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $data = $request->all();
        $company = Company::whereIn('id', $data);
        Company::whereIn('id', $data)->update(['approval_status' => 'approved']);

        NotificationHelper::createAdminNotification(
            'Company Status Changed',
            "Company #{$company->name}, status has been updated successfully"
        );

        return response()->json(['message' => 'Company updated successfully'], 201);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Company $company)
    {
        //
    }

    // public function activate(Request $request){
    //     $ids = $request->ids;
    //     foreach ($ids as $id) {
    //         $company = Company::find($id);
    //         if ($request->status == 'active') {
    //             $company->status = 'active';
    //         }else if($request->status == 'inactive'){
    //             $company->status = 'inactive';
    //         }else{
    //             if ($company->status == 'inactive') {
    //                 $company->status = 'active';
    //             }else{
    //                 $company->status = 'inactive';
    //             }
    //         }
    //         $company->save();
    //     }
    //     return response()->json([
    //         'message' => 'Company updated successfully',
    //     ]);
    // }

    // public function activate(Request $request)
    // {
    //     $ids = $request->ids;
    //     foreach ($ids as $id) {
    //         // Find the company by ID
    //         $company = Company::find($id);

    //         // Check if the company exists
    //         if ($company) {
    //             // Update the company status based on the request
    //             if ($request->status == 'a') {
    //                 $company->status = 'active';
    //             } else if ($request->status == 'inactive') {
    //                 $company->status = 'inactive';
    //             } else {
    //                 // Toggle status if it's neither 'active' nor 'inactive'
    //                 $company->status = ($company->status == 'inactive') ? 'active' : 'inactive';
    //             }

    //             // Save the updated company status
    //             $company->save();

    //             // Fetch the owner email using created_by
    //             $owner = User::find($company->created_by);
    //             if ($owner) {
    //                 // Send an email notification to the owner
    //                 Mail::to($owner->email)->send(new CompanyStatusChanged($company, $company->status));
    //             } else {
    //                 // Log or handle the case where the owner is not found
    //                 \Log::warning("Owner not found for company ID: {$id}");
    //             }
    //         } else {
    //             // Log or handle the case where the company is not found
    //             \Log::warning("Company not found with ID: {$id}");
    //         }

    //         NotificationHelper::createAdminNotification(
    //             'Company Status Changed',
    //             "Company #{$company->name}, status has been updated successfully to {$company->status}"
    //         );
    //     }

    //     return response()->json([
    //         'message' => 'Company status updated successfully',
    //     ]);
    // }

    public function activate(Request $request)
    {
        $ids = $request->ids;
        foreach ($ids as $id) {
            $company = Company::find($id);

            if ($company && $company->approval_status == 'pending') {
                if ($request->status == 'active') {
                    $company->approval_status = 'approved';
                    $company->status = 'active';
                } else if ($request->status == 'inactive') {
                    $company->approval_status = 'rejected';
                    $company->status = 'inactive';
                }

                $company->save();

                $owner = User::find($company->created_by);
                if ($owner) {
                    Mail::to($owner->email)->send(new CompanyStatusChanged($company, $company->approval_status));
                } else {
                    \Log::warning("Owner not found for company ID: {$id}");
                }

                NotificationHelper::createAdminNotification(
                    'Company Approval Status Changed',
                    "Company #{$company->name}, approval status has been updated successfully to {$company->approval_status}"
                );
            } else {
                \Log::info("Company ID {$id} already has an approval status of '{$company->approval_status}', so no changes were made.");
            }
        }

        return response()->json([
            'message' => 'Company approval statuses updated successfully for pending companies only',
        ]);
    }


    public function changesCount()
    {
        $count = CompanyChange::count();
        return response()->json([
            'companychange' => $count,
        ]);
    }

    public function approveCompanyChanges(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'company_id' => ['required', 'exists:companies,id'],
            ], [
                'company_id.required' => 'The Company ID is a mandatory field and must be provided.',
                'company_id.exists' => 'The specified Company ID does not exist in our records. Please check and try again.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        }

        $companyChange = CompanyChange::where('company_id', $request->company_id)->latest()->first();

        if (!$companyChange) {
            return response()->json(['message' => 'No changes found for this company'], 404);
        }

        $changes = json_decode($companyChange->changes, true)['Company Details'];

        $company = Company::find($request->company_id);

        $update_data = [];
        $companyAttributes = $company->getAttributes();

        foreach ($changes as $field => $newValue) {
            if (array_key_exists($field, $companyAttributes)) {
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

                $company->update($update_data);

                $companyChange->delete();

                DB::commit();

                return response()->json(['message' => 'Company updated successfully', 'data' => $company], 200);
            } catch (\Throwable $th) {
                info($th);
                DB::rollback();
                return response()->json(['message' => $th->getMessage()], 500);
            }
        }

        return response()->json(['message' => 'No changes to approve'], 200);
    }

    public function rejectCompanyChanges(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'company_id' => ['required', 'exists:companies,id'],
            ], [
                'company_id.required' => 'The Company ID is a mandatory field and must be provided.',
                'company_id.exists' => 'The specified Company ID does not exist in our records. Please check and try again.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        }

        $companyChange = CompanyChange::where('company_id', $request->company_id)->latest()->first();

        if (!$companyChange) {
            return response()->json(['message' => 'No changes found for this company'], 404);
        }

        try {
            DB::beginTransaction();

            // Delete the pending changes to reject them
            $companyChange->delete();

            DB::commit();

            return response()->json(['message' => 'Company changes rejected successfully'], 200);
        } catch (\Throwable $th) {
            info($th);
            DB::rollback();
            return response()->json(['message' => $th->getMessage()], 500);
        }
    }
}
