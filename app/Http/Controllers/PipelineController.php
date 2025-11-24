<?php

namespace App\Http\Controllers;

use App\Exports\ActivityLogs;
use App\Exports\UserPipelinePerformance as ExportsUserPipelinePerformance;
use App\Helpers\ActivityHelper;
use App\Helpers\FetchPipelineData;
use App\Helpers\UpdatePipelineData;
use App\Http\Resources\ActiveProjectsDashboardResource;
use App\Http\Resources\AssociationContactResource;
use App\Http\Resources\ClosedDealsReportResource;
use App\Http\Resources\ColdLeadsUIPipelineResource;
use App\Http\Resources\ContactUIPipelineResource;
use App\Http\Resources\LeadsReportResource;
use App\Http\Resources\LeadUIPipelineResource;
use App\Http\Resources\AllUIPipelineResource;
use App\Http\Resources\OpportunityUIPipelineResource;
use App\Http\Resources\RecentDashboardProspect;
use App\Http\Resources\ConversionTimeResource;
use App\Models\Activity;
use App\Models\UploadDocument;
use App\Models\CustomerFeedback;
use App\Models\Pipeline;
use App\Models\User;
use App\Models\ConversionTime;
use App\Pipes\CheckEmailExistsPipe;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\PipelineStage;
use Carbon\CarbonInterval;
use App\Http\Resources\ActivityResource;
use App\Http\Resources\UserPipelinePerformance;
use App\Jobs\SendMail;
use App\Models\Bank;
use App\Models\BankDocument;
use App\Models\Document;
use App\Models\PipelineProduct;
use App\Models\Program;
use App\Models\ProgramCode;
use App\Models\ProgramType;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class PipelineController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        switch ($request->query('stage')) {
            case 'Contact':
                FetchPipelineData::fetchContactDetails($request);
                break;

            default:
                return response()->json(['message' => 'Error fetch pipeline'], 500);
            // break;
        }
    }
    public function checkEmail(Request $request)
    {
        $email = $request->input('email');
        $pipeline_id = $request->input('pipeline_id');
        $exists = true;
        if ($pipeline_id) {
            $exists = Pipeline::whereNot('id', $pipeline_id)->where('email', $email)->exists();
        } else {

            $exists = Pipeline::where('email', $email)->exists();
        }

        return response()->json(['exists' => $exists]);
    }
    public function check(Request $request)
    {
        $email = $request->input('email');

        $exists = app(Pipeline::class)
            ->send(User::query())
            ->through([
                new CheckEmailExistsPipe($email),
            ])
            ->then(function ($query) {
                return $query->exists();
            });

        return response()->json(['exists' => $exists]);
    }
    public function getIDPipeline($id)
    {
        $data = Pipeline::with('selectedProducts.productType.programCodes', 'selectedProducts.productCode', 'mappedCompany.roles')->whereId($id)->first();
        return response()->json($data);

    }
    public function getAssociationContacts()
    {
        return response()->json(AssociationContactResource::collection(Pipeline::whereNull('pipeline_id')->where('stage', 'Contact')->whereNot('lead_type', 'corporate')->get()));
    }
    public function getAssociatedContacts(Request $request)
    {
        $data = $request->all();
        if (isset($data['pipeline_id'])) {
            $pipelines = Pipeline::where('pipeline_id', $data['pipeline_id'])->get();

            if ($pipelines->isEmpty()) {
                $pipeline = Pipeline::whereId($data['pipeline_id'])->get();
                return response()->json(AssociationContactResource::collection($pipeline));
            } else {
                return response()->json(AssociationContactResource::collection($pipelines));
            }
        }

        return response()->json([]);
    }

    public function postAssociationContacts(Request $request)
    {
        $data = $request->all();
        Pipeline::whereId($data['contact_id'])->update([
            'pipeline_id' => $data['pipeline_id'],
        ]);
        return response()->json(['message' => "contact associated successfully"]);
    }

    public function contactDetails(Request $request)
    {
        $companyName = $request->query('companyName');
        $filterStatus = $request->query('filteredstatus');
        $searchContact = $request->query('cname');
        $createdBy = $request->query('createdBy');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');
        $type = $request->query('type');

        $query = Pipeline::with('user')->where('stage', 'Contact')
            ->with('Contacts')
            ->when($type, function ($query) use ($type) {
                $query->where('lead_type', $type);
            })
            ->where(function ($query) {
                $query->where('status', '!=', 'cold');
            });

        if (!is_null($createdBy)) {
            $query->where('created_by', $createdBy);
        }

        if (!is_null($companyName)) {
            $query->where('company', 'like', '%' . $companyName . '%');
        }

        if (!is_null($searchContact)) {
            $query->where('name', 'like', '%' . $searchContact . '%');
        }

        if (!is_null($filterStatus)) {
            $query->where('status', 'like', '%' . $filterStatus . '%');
        }

        $query->orderBy($sortBy, $orderBy);
        $pipelines = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $response = [
            'data' => ContactUIPipelineResource::collection($pipelines),
            'total' => $pipelines->total(),
            'currentPage' => $pipelines->currentPage(),
            'lastPage' => $pipelines->lastPage(),
        ];

        return response()->json($response);
    }

    public function allDetails(Request $request)
    {
        // Retrieve query parameters
        $companyName = $request->query('companyName');
        $contactPerson = $request->query('contactPerson');
        $filterDate = $request->query('filterDate');
        $searchContact = $request->query('cname');
        $stage = $request->query('stage');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 30);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        // Initialize the query builder
        $query = Pipeline::query();

        // Apply filters based on query parameters
        if (!is_null($companyName)) {
            $query->where('company', 'like', '%' . $companyName . '%');
        }

        if (!is_null($contactPerson)) {
            $query->where('name', 'like', '%' . $contactPerson . '%')->orWhere('email', 'like', '%' . $contactPerson . '%')->orWhere('phone_number', 'like', '%' . $contactPerson . '%');
        }

        if (!is_null($filterDate)) {
            $query->whereDate('created_at', Carbon::parse($filterDate));
        }

        if (!is_null($searchContact)) {
            $query->where('name', 'like', '%' . $searchContact . '%');
        }

        if (!is_null($stage)) {
            $query->where('stage', 'like', '%' . $stage . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        // Apply sorting and pagination
        $query->orderBy($sortBy, $orderBy);
        $invoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        // Prepare the response
        $response = [
            'data' => AllUIPipelineResource::collection($invoices),
            'total' => $invoices->total(),
            'currentPage' => $invoices->currentPage(),
            'lastPage' => $invoices->lastPage(),
        ];

        return response()->json($response);
    }

    public function leadDetails(Request $request)
    {
        $searchQuery = $request->query('q');
        $searchContact = $request->query('cname');
        $stage = $request->query('stage');
        $createdBy = $request->query('createdBy');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = Pipeline::with('user')->where('stage', 'Lead')
            ->where(function ($query) {
                $query->where('status', '<>', 'cold');
            });

        if (!is_null($createdBy)) {
            $query->where('created_by', $createdBy);
        }

        if (!is_null($searchQuery)) {
            $query->where('company', 'like', '%' . $searchQuery . '%');

        }

        if (!is_null($searchContact)) {
            $query->where('name', 'like', '%' . $searchContact . '%');

        }

        if (!is_null($stage)) {
            // Assuming 'searchQuery' applies to a specific field or set of fields
            $query->where('stage', 'like', '%' . $stage . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        $query->orderBy($sortBy, $orderBy);
        $invoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);
        $response = [
            'data' => LeadUIPipelineResource::collection($invoices),
            'total' => $invoices->total(),
            'currentPage' => $invoices->currentPage(),
            'lastPage' => $invoices->lastPage(),
        ];
        return response()->json($response);

    }

    public function ColdleadDetails(Request $request)
    {
        $searchQuery = $request->query('q');
        $stage = $request->query('stage');
        $selectedStatus = $request->query('status');
        $createdBy = $request->query('createdBy');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = Pipeline::with('user')->where('status', 'cold');

        if (!is_null($createdBy)) {
            $query->where('created_by', $createdBy);
        }

        if (!is_null($searchQuery)) {
            // Assuming 'searchQuery' applies to a specific field or set of fields
            $query->where(function ($query) use ($searchQuery) {
                $query->where('company', 'LIKE', '%' . $searchQuery . '%')
                    ->orWhere('name', 'LIKE', '%' . $searchQuery . '%');
            });
        }

        if (!is_null($stage)) {
            // Assuming 'searchQuery' applies to a specific field or set of fields
            $query->where('stage', 'like', '%' . $stage . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        $query->orderBy($sortBy, $orderBy);
        $invoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);
        $response = [
            'data' => LeadUIPipelineResource::collection($invoices),
            'total' => $invoices->total(),
            'currentPage' => $invoices->currentPage(),
            'lastPage' => $invoices->lastPage(),
        ];
        return response()->json($response);
    }

    public function opportunityDetails(Request $request)
    {
        $searchQuery = $request->query('q');
        $searchContact = $request->query('cname');
        $stage = $request->query('stage');
        $createdBy = $request->query('createdBy');
        $selectedStatus = $request->query('status');
        $selectedBank = $request->query('bank');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = Pipeline::with('user')->where('stage', 'Opportunity')
            ->where(function ($query) {
                $query->where('status', '<>', 'cold')
                    ->where('status', '<>', 'rejected');
            });

        if ($sortBy === 'asc') {
            $query->orderBy('name', 'ASC');
        } elseif ($sortBy === 'desc') {
            $query->orderBy('name', 'DESC');
        } elseif ($sortBy === 'created_at') {
            $query->orderBy('created_at', 'DESC');
        } else {
            $query->orderBy($sortBy, $orderBy);
        }

        if (!is_null($createdBy)) {
            $query->where('created_by', $createdBy);
        }

        if (!is_null($searchQuery)) {
            $query->where('company', 'like', '%' . $searchQuery . '%');
        }

        if (!is_null($searchContact)) {
            $query->where('name', 'like', '%' . $searchContact . '%');
        }

        if (!is_null($stage)) {
            $query->where('stage', 'like', '%' . $stage . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        if (!is_null($selectedBank)) {
            $query->where('bank_id', $selectedBank);
        }

        $invoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $response = [
            'data' => OpportunityUIPipelineResource::collection($invoices),
            'total' => $invoices->total(),
            'currentPage' => $invoices->currentPage(),
            'lastPage' => $invoices->lastPage(),
        ];

        return response()->json($response);
    }

    public function rejectDetails(Request $request)
    {
        $searchQuery = $request->query('q');
        $searchContact = $request->query('cname');
        $stage = $request->query('stage');
        $createdBy = $request->query('createdBy');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'created_at');
        $orderBy = $request->query('orderBy', 'desc');

        // Build the query
        $query = Pipeline::with('user')
            ->where('stage', 'Reject');

        if (!is_null($createdBy)) {
            $query->where('created_by', $createdBy);
        }

        if (!is_null($searchQuery)) {
            $query->where('company', 'like', '%' . $searchQuery . '%');
        }

        if (!is_null($searchContact)) {
            $query->where('name', 'like', '%' . $searchContact . '%');
        }

        if (!is_null($stage)) {
            $query->where('stage', 'like', '%' . $stage . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        $query->orderBy($sortBy, $orderBy);

        $invoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $response = [
            'data' => OpportunityUIPipelineResource::collection($invoices),
            'total' => $invoices->total(),
            'currentPage' => $invoices->currentPage(),
            'lastPage' => $invoices->lastPage(),
        ];

        return response()->json($response);
    }

    public function closedDetails(Request $request)
    {
        $searchQuery = $request->query('q');
        $searchContact = $request->query('cname');
        $createdBy = $request->query('createdBy');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');
        $program_role_type = $request->query('programRoleType');

        $query = Pipeline::where('stage', 'Closed')->with('mappedCompany.roles');

        if (!is_null($createdBy)) {
            $query->where('created_by', $createdBy);
        }

        if (!is_null($searchQuery)) {
            $query->where('company', 'like', '%' . $searchQuery . '%');
        }

        if (!is_null($searchContact)) {
            $query->where('name', 'like', '%' . $searchContact . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        if (!is_null($program_role_type)) {
            $query->when($program_role_type && $program_role_type != '', function ($query) use ($program_role_type) {
                if (collect($program_role_type)->contains('unassigned')) {
                    $query->whereHas('mappedCompany', function ($query) use ($program_role_type) {
                        $query->whereDoesntHave('roles')->orWhereHas('roles', function ($query) use ($program_role_type) {
                            $query->where('name', $program_role_type);
                        });
                    });
                } else {
                    $query->whereHas('mappedCompany', function ($query) use ($program_role_type) {
                        $query->whereHas('roles', function ($query) use ($program_role_type) {
                            $query->where('name', $program_role_type);
                        });
                    });
                }
            });
        }

        $query->orderBy($sortBy, $orderBy);
        $invoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);
        $response = [
            'data' => OpportunityUIPipelineResource::collection($invoices),
            'total' => $invoices->total(),
            'currentPage' => $invoices->currentPage(),
            'lastPage' => $invoices->lastPage(),
        ];
        return response()->json($response);

    }
    public function coldDetails(Request $request)
    {
        $searchQuery = $request->query('q');
        // $stage = $request->query('stage');

        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = Pipeline::where('status', 'cold');

        if (!is_null($searchQuery)) {
            // Assuming 'searchQuery' applies to a specific field or set of fields
            $query->search('%' . $searchQuery . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        $query->orderBy($sortBy, $orderBy);
        $invoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);
        $response = [
            'data' => ColdLeadsUIPipelineResource::collection($invoices),
            'total' => $invoices->total(),
            'currentPage' => $invoices->currentPage(),
            'lastPage' => $invoices->lastPage(),
        ];
        return response()->json($response);

    }
    /**
     * Store a newly created resource in storage.
     *
     * const baseFormData: FormData = {
     * }
     */
    public function store(Request $request)
    {
        $data = $request->all();
        $leadType = strtolower($data['lead_type']);
        $pipeline = Pipeline::create([
            'stage' => 'Contact',
            'name' => $data['name'],
            'bank_id' => $data['bank_id'],
            'whatsapp_number' => $data['whatsapp_number'],
            'company' => $data['company'] ?? $data['name'],
            'department' => $data['department'] ?? "No department",
            'phone_number' => $data['phone_number'],
            'product' => strtolower($data['product']),
            'email' => $data['email'],
            'lead_type' => $leadType,
            'point_of_contact' => $data['point_of_contact'] ?? $data['owner'],
            'tatDays' => $data['tatDays'],
            'gender' => $data['gender'],
            'status' => strtolower($data['status']),
            'owner' => $data['owner'],
            'campaign' => $data['campaign'] ?? 'Google',
            'region' => $data['region'],
            'country' => $data['country'],
            'industry' => $data['industry'],
            'location' => $data['location'],
            'priority' => $data['priority'],
            'branch' => $data['branch'] ?? "No Branch",
            'associated_user' => $data['associated_user'],
            'interaction_type' => $data['interaction_type'],
            'source' => $data['source'],
            'very_next_step' => $data['very_next_step'] ?? 'Call',
            'note' => $data['note'],
        ]);
        if ($leadType === "corporate") {
            $pipeline = Pipeline::updateOrCreate([
                'stage' => 'Contact',
                'bank_id' => $data['bank_id'],
                'name' => $data['firstName'] ? $data['firstName'] . " " . $data['lastName'] : $data['name'],
                'whatsapp_number' => $data['contact_phone_number'],
                'company' => $data['company'] ?? $data['name'],
                'department' => $data['department'] ?? "No department",
                'phone_number' => $data['contact_phone_number'],
                'product' => strtolower($data['product']),
                'email' => $data['contactEmail'],
                'lead_type' => 'individual',
                'point_of_contact' => $data['point_of_contact'] ?? $data['owner'],
                'tatDays' => $data['tatDays'],
                'gender' => $data['gender'],
                'contact_role' => $data['contactRole'] ?? $data['contact_role'],
                'status' => strtolower($data['status']),
                'owner' => $data['owner'],
                'campaign' => $data['campaign'] ?? 'Google',
                'region' => $data['region'],
                'country' => $data['country'],
                'industry' => $data['industry'],
                'location' => $data['location'],
                'priority' => $data['priority'],
                'branch' => $data['branch'] ?? "No Branch",
                'associated_user' => $data['associated_user'],
                'interaction_type' => $data['interaction_type'],
                'source' => $data['source'],
                'very_next_step' => $data['very_next_step'] ?? 'Call',
                'note' => $data['note'],
                'pipeline_id' => $pipeline->id,
            ]);
        }
        if ($pipeline) {
            if (auth()->check()) {
                ActivityHelper::logCrmActivity([
                    'subject_type' => "Storing an Pipeline",
                    "stage" => "Pipeline",
                    "section" => $pipeline->stage,
                    "pipeline_id" => $pipeline->id,
                    'user_id' => auth()->id(),
                    'description' => "$pipeline->owner creating a new Contact  $pipeline->name",
                    'properties' => $pipeline,
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                ]);

                ActivityHelper::logAdminActivity([
                    'subject_type' => "Storing an Pipeline",
                    "stage" => "Pipeline",
                    "section" => $pipeline->stage,
                    "pipeline_id" => $pipeline->id,
                    'user_id' => auth()->id(),
                    'description' => "$pipeline->owner creating a new Contact  $pipeline->name",
                    'properties' => $pipeline,
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                ]);
            }

            // Log a success message or return a response
            return response()->json(['message' => 'Contact created successfully'], 201);
        } else {
            // Log an error message or return an error response
            return response()->json(['message' => 'Error creating contact'], 500);
        }

    }

    public function update(Request $request, $id)
    {
        $data = $request->all();
        $data['ip_address'] = $request->ip();
        $data['user_id'] = $request->user()->id;

        // Validate that 'bank_id' is provided when necessary
        $request->validate([
            'bank' => 'required|integer|exists:banks,id', // Ensure the bank_id exists in the banks table
        ]);

        $pipeline = Pipeline::findOrFail($id);
        $previousStage = $pipeline->stage;
        $previousStageUpdatedAt = $pipeline->updated_at;

        // Update bank_id in the pipeline
        $pipeline->update(['bank_id' => $data['bank']]);

        switch ($data['stage']) {
            case 'Lead':
                $result = UpdatePipelineData::updateLeadsDetails($request, $id);
                break;

            case 'Opportunity':
                $updateSuccessful = UpdatePipelineData::updateOpportunitysDetails($data, $id);

                if ($updateSuccessful) {
                    // Re-fetch the pipeline data after update
                    $pipelineData = Pipeline::findOrFail($id);

                    $transitionPeriod = $previousStageUpdatedAt->diffInMinutes(now());

                    PipelineStage::create([
                        'pipeline_id' => $pipelineData->id,
                        'initial_stage' => $previousStage,
                        'new_stage' => 'Opportunity',
                        'period' => $transitionPeriod,
                        'entered_at' => now(),
                    ]);

                    ActivityHelper::logCrmActivity([
                        'subject_type' => "Contact Conversion",
                        'subject_id' => $id,
                        'stage' => $pipeline->stage,
                        'section' => 'Pipeline Update',
                        'pipeline_id' => $id,
                        'user_id' => $request->user()->id,
                        'description' => "Converted pipeline $pipeline->company from stage Lead to Opportunity.",
                        'properties' => $pipeline->toArray(),
                        'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                        'ip_address' => $request->ip(),
                        'url' => config('app.crm_url') . '/pipeline/contacts/Contacts',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    return response()->json(['message' => 'Opportunity updated successfully'], 200);
                } else {
                    return response()->json(['message' => 'Error updating opportunity'], 500);
                }
                break;

            default:
                return response()->json(['message' => 'Invalid stage'], 400);
        }
    }

    public function updateLead(Request $request, $id)
    {
        $lead = Pipeline::findOrFail($id);

        $previousStage = $lead->stage;

        $lead->update(collect($request->all())->except('product')->toArray());

        // Store Pipeline Selected Products
        $data = $request->all();
        if (isset($data['product'])) {
            if (is_array($data['product'])) {
                foreach ($data['product'] as $product) {
                    $product_type = ProgramType::where('name', Str::headline($product))->first();
                    if ($product === 'factoring with recourse') {
                        $product_code = ProgramCode::whereIn('name', [Program::FACTORING_WITH_RECOURSE])->first();
                    } elseif ($product === 'factoring without recourse') {
                        $product_code = ProgramCode::whereIn('name', [Program::FACTORING_WITHOUT_RECOURSE])->first();
                    } elseif ($product === 'vendor financing') {
                        $product_code = ProgramCode::whereIn('name', [Program::VENDOR_FINANCING_RECEIVABLE])->first();
                    } else {
                        $product_code = ProgramCode::where('name', Str::headline($product))->first();
                    }
                    PipelineProduct::create([
                        'pipeline_id' => $lead->id,
                        'product_type_id' => $product_code ? $product_code->programType->id : $product_type->id,
                        'product_code_id' => $product_code ? $product_code->id : null,
                    ]);
                }
            } else {
                $product_type = ProgramType::where('name', Str::headline($data['product']))->first();
                if ($data['product'] === 'factoring with recourse') {
                    $product_code = ProgramCode::whereIn('name', [Program::FACTORING_WITH_RECOURSE])->first();
                } elseif ($data['product'] === 'factoring without recourse') {
                    $product_code = ProgramCode::whereIn('name', [Program::FACTORING_WITHOUT_RECOURSE])->first();
                } elseif ($data['product'] === 'vendor financing') {
                    $product_code = ProgramCode::whereIn('name', [Program::VENDOR_FINANCING_RECEIVABLE])->first();
                } else {
                    $product_code = ProgramCode::where('name', Str::headline($data['product']))->first();
                }
                PipelineProduct::create([
                    'pipeline_id' => $lead->id,
                    'product_type_id' => $product_code ? $product_code->programType->id : $product_type->id,
                    'product_code_id' => $product_code ? $product_code->id : null,
                ]);
            }
        }

        $lead->update(['stage' => 'Lead']);

        $transitionPeriod = $lead->updated_at->diffInMinutes($lead->created_at);

        if ($lead) {
            PipelineStage::create([
                'pipeline_id' => $id,
                'initial_stage' => $previousStage,
                'new_stage' => 'Lead',
                'period' => $transitionPeriod,
                'entered_at' => now(),
            ]);

            ActivityHelper::logCrmActivity([
                'subject_type' => "Contact Conversion",
                'subject_id' => $id,
                'stage' => $lead->stage,
                'section' => 'Pipeline Update',
                'pipeline_id' => $id,
                'user_id' => $request->user()->id,
                'description' => "Converted pipeline $lead->company from stage Contact to Lead.",
                'properties' => $lead->toArray(),
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                'ip_address' => $request->ip(),
                'url' => config('app.crm_url') . '/pipeline/contacts/Contacts',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            ActivityHelper::logAdminActivity([
                'subject_type' => "Contact Conversion",
                'subject_id' => $id,
                'stage' => $lead->stage,
                'section' => 'Pipeline Update',
                'pipeline_id' => $id,
                'user_id' => $request->user()->id,
                'description' => "Converted pipeline $lead->company from stage Contact to Lead.",
                'properties' => $lead->toArray(),
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                'ip_address' => $request->ip(),
                'url' => config('app.crm_url') . '/pipeline/contacts/Contacts',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json(['message' => 'Lead updated successfully'], 200);
        } else {
            return response()->json(['message' => 'Error updating lead'], 500);
        }
    }

    public function updateOpportunity(Request $request, $id)
    {
        $lead = Pipeline::findOrFail($id);

        $previousStage = $lead->stage;

        $lead->update($request->all());

        $lead->update(['stage' => 'Opportunity']);

        $transitionPeriod = $lead->updated_at->diffInMinutes($lead->created_at);

        if ($lead) {
            PipelineStage::create([
                'pipeline_id' => $id,
                'initial_stage' => $previousStage,
                'new_stage' => 'Opportunity',
                'period' => $transitionPeriod,
                'entered_at' => now(),
            ]);

            ActivityHelper::logCrmActivity([
                'subject_type' => "Lead Conversion",
                'subject_id' => $id,
                'stage' => $lead->stage,
                'section' => 'Pipeline Update',
                'pipeline_id' => $id,
                'user_id' => $request->user()->id,
                'description' => "Converted pipeline $lead->company from stage Lead to Opprtunity.",
                'properties' => $lead->toArray(),
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                'ip_address' => $request->ip(),
                'url' => config('app.crm_url') . '/pipeline/leads/Leads',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            ActivityHelper::logAdminActivity([
                'subject_type' => "Lead Conversion",
                'subject_id' => $id,
                'stage' => $lead->stage,
                'section' => 'Pipeline Update',
                'pipeline_id' => $id,
                'user_id' => $request->user()->id,
                'description' => "Converted pipeline $lead->company from stage Lead to Opprtunity.",
                'properties' => $lead->toArray(),
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                'ip_address' => $request->ip(),
                'url' => config('app.crm_url') . '/pipeline/leads/Leads',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json(['message' => 'Opportunity updated successfully'], 200);
        } else {

            return response()->json(['message' => 'Error updating opportunity'], 500);
        }
    }

    public function updatePipeline(Request $request, $id)
    {
        try {
            $data = $request->all();

            $pipelineUpdated = Pipeline::whereId($id)
                ->update([
                    'name' => $data['name'],
                    'company' => $data['company'] ?? $data['name'],
                    'department' => $data['department'],
                    'phone_number' => $data['phone_number'],
                    'whatsapp_number' => $data['whatsapp_number'] ?? $data['phone_number'],
                    // 'product' => strtolower($data['product']),
                    'email' => $data['email'],
                    'lead_type' => strtolower($data['lead_type']),
                    'point_of_contact' => $data['point_of_contact'],
                    'tatDays' => $data['tatDays'],
                    'gender' => $data['gender'],
                    'status' => strtolower($data['status']),
                    'owner' => $data['owner'],
                    'campaign' => $data['campaign'] ?? 'Google',
                    'region' => $data['region'],
                    'industry' => $data['industry'],
                    'location' => $data['location'],
                    'priority' => $data['priority'],
                    'branch' => $data['branch'],
                    'associated_user' => $data['associated_user'],
                    'interaction_type' => $data['interaction_type'],
                    'source' => $data['source'],
                    'very_next_step' => $data['very_next_step'],
                    'note' => $data['note'],
                ]);

            // Store Pipeline Selected Products
            if (isset($data['product'])) {
                // Delete Current set products
                PipelineProduct::where('pipeline_id', $id)->delete();
                // $products = is_array($data['product']) ? $data['product'] : json_decode($data['product'], true);
                foreach ($data['product'] as $product) {
                    $product_type = ProgramType::where('name', Str::headline($product))->first();
                    $product_code = ProgramCode::where('name', Str::headline($product))->first();
                    PipelineProduct::create([
                        'pipeline_id' => $id,
                        'product_type_id' => $product_code ? $product_code->programType->id : $product_type->id,
                        'product_code_id' => $product_code ? $product_code->id : null,
                    ]);
                }
            }

            if ($pipelineUpdated) {
                $value = Pipeline::whereId($id)->first();

                ActivityHelper::logCrmActivity([
                    'subject_type' => "Pipeline Update",
                    'subject_id' => $id,
                    'stage' => $value->stage,
                    'section' => 'Pipeline Update',
                    'pipeline_id' => $id,
                    'user_id' => $request->user()->id,
                    'description' => "Updated pipeline $value->company.",
                    'properties' => $value->toArray(),
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                    'ip_address' => $request->ip(),
                    'url' => config('app.crm_url') . '/pipeline/edit/',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);


                ActivityHelper::logAdminActivity([
                    'subject_type' => "Pipeline Update",
                    'subject_id' => $id,
                    'stage' => $value->stage,
                    'section' => 'Pipeline Update',
                    'pipeline_id' => $id,
                    'user_id' => $request->user()->id,
                    'description' => "Updated pipeline $value->company.",
                    'properties' => $value->toArray(),
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                    'ip_address' => $request->ip(),
                    'url' => config('app.crm_url') . '/pipeline/edit/',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return response()->json(['message' => 'Edit was successful'], 201);
            } else {
                return response()->json(['message' => 'An error occurred while updating the pipeline'], 500);
            }
        } catch (\Exception $e) {
            Log::error('Error updating pipeline: ' . $e->getMessage());

            return response()->json(['message' => 'An unexpected error occurred', 'error' => $e->getMessage()], 500);
        }
    }

    public function getWidgetData()
    {
        $widgetData = collect([
            ['title' => 'Contacts', 'value' => (string) Pipeline::where('status', '!=', 'cold')->where('stage', 'Contact')->count() ?? 0],
            ['title' => 'Leads', 'value' => (string) Pipeline::where('status', '!=', 'cold')->where('stage', 'Lead')->count() ?? 0],
            ['title' => 'Opportunities', 'value' => (string) Pipeline::where('status', '!=', 'cold')->where('stage', 'Opportunity')->count() ?? 0],
            ['title' => 'Cold Leads', 'value' => (string) Pipeline::query()->where('status', 'cold')->count() ?? 0],
            ['title' => 'Rejects', 'value' => (string) Pipeline::where('status', 'rejected')->count() ?? 0],
            ['title' => 'Closed', 'value' => (string) Pipeline::where('status', '!=', 'cold')->where('stage', 'Closed')->count() ?? 0],
        ]);

        $iconMap = [
            'Contacts' => 'tabler-phone-call',
            'Leads' => 'tabler-direction-sign',
            'Opportunities' => 'tabler-chart-candle-filled',
            'Cold Leads' => 'tabler-coffee-off',
            'Rejects' => 'tabler-droplet-cancel',
            'Closed' => 'tabler-direction-sign',
        ];

        $colorsMap = [
            'Contacts' => 'primary',
            'Leads' => 'info',
            'Opportunities' => 'success',
            'Cold Leads' => 'warning',
            'Rejects' => 'error',
            'Closed' => 'info',
        ];

        $changeValues = [
            'Contacts' => 5.7,
            'Leads' => 12.4,
            'Opportunities' => null,
            'Cold Leads' => -3.5,
            'Rejects' => -3.5,
            'Closed' => -3.5,
        ];

        $widgetData = $widgetData->map(function ($item) use ($iconMap, $colorsMap, $changeValues) {
            $item['icon'] = $iconMap[$item['title']];
            $item['color'] = $colorsMap[$item['title']];
            $item['change'] = $changeValues[$item['title']];
            return $item;
        });

        return response()->json($widgetData);
    }

    public function recentDashboardProspect()
    {
        return response()->json([
            'data' => RecentDashboardProspect::collection(Pipeline::orderBy('id', 'DESC')->limit(5)->get()),
        ]);
    }

    public function countPipelineCreatedEachMonth()
    {
        $monthlyPipelineCounts = [];
        for ($i = 0; $i <= 11; $i++) {
            $month = Carbon::now()->subMonths($i);
            $count = Pipeline::whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->count();
            // $monthlyPipelineCounts[$month->format('Y-m')] = $count;
            array_push($monthlyPipelineCounts, $count);
        }
        $queryResult = DB::table('pipelines')
            ->select([
                'status',
                DB::raw('count(*) as count'),
            ])
            ->groupBy('status')
            ->get();

        return response()->json([
            'series' => $monthlyPipelineCounts,
            'pipelineStatusCount' => $queryResult,
            'total' => Pipeline::count(),
        ]);
    }

    public function activePipeline()
    {
        return response()->json([
            'data' => ActiveProjectsDashboardResource::collection(Pipeline::orderBy('id', 'DESC')->limit(6)->get()),
        ]);
    }

    public function countEachStageYearly(Request $request)
    {
        $period = $request->period ?? "current";

        $now = Carbon::now();

        switch ($period) {
            case 'past_3_months':
                $startDate = $now->copy()->subMonths(3)->startOfMonth();
                $endDate = $now;
                break;
            case 'past_6_months':
                $startDate = $now->copy()->subMonths(6)->startOfMonth();
                $endDate = $now;
                break;
            case 'past_year':
                $startDate = $now->copy()->subYear()->startOfMonth();
                $endDate = $now;
                break;
            case 'past_2_years':
                $startDate = $now->copy()->subYears(2)->startOfYear();
                $startDate = $now->copy()->endOfYear();
                break;
            case 'past_3_years':
                $startDate = $now->copy()->subYears(3)->startOfYear();
                $endDate = $now->copy()->endOfYear();
                break;
            case 'past_5_years':
                $startDate = $now->copy()->subYears(5)->startOfDay();
                $endDate = $now->copy()->endOfYear();
                break;
            case 'current':
            default:
                $startDate = $now->copy()->startOfYear();
                $endDate = $now->copy()->endOfYear();
                break;
        }

        $stages = ['Contact', 'Lead', 'Opportunity', 'Closed'];

        $monthlyCounts = [
            'contacts' => array_fill(0, 12, 0),
            'leads' => array_fill(0, 12, 0),
            'opportunities' => array_fill(0, 12, 0),
            'closeds' => array_fill(0, 12, 0),
        ];

        for ($i = 0; $i < 12; $i++) {
            $monthStart = Carbon::create($now->year, $i + 1, 1)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();

            foreach ($stages as $stage) {
                $count = Pipeline::where('stage', $stage)
                    ->whereBetween('created_at', [$monthStart, $monthEnd])
                    ->where('status', '!=', 'cold')
                    ->count();

                $key = strtolower($stage) . 's';
                $monthlyCounts[$key][$i] = $count;
            }
        }

        return response()->json($monthlyCounts);
    }

    public function getClosedDealsReports()
    {
        $deals = Pipeline::with('closedActivities')->where('stage', 'Closed')->get();
        return response()->json($deals);
        return response()->json(ClosedDealsReportResource::collection(Pipeline::with('closedActivities')->where('stage', 'Closed')->get()));
    }

    public function getWidgetReportData()
    {
        $stageCounts = Pipeline::selectRaw("
            SUM(product = 'dealer financing') as dealer_financing,
            SUM(product = 'vendor financing') as vendor_financing
        ")->first();

        $widgetData = collect([
            ['value' => 'Dealer Financing', 'title' => $stageCounts->dealer_financing ?? 0],
            ['value' => 'Vendor Financing', 'title' => $stageCounts->vendor_financing ?? 0],
            ['value' => 'Closed Deals', 'title' => Pipeline::where('stage', 'Closed')->count() ?? 0],
        ]);

        $iconMap = [
            'Dealer Financing' => 'tabler-leaf',
            'Vendor Financing' => 'tabler-pencil-bolt',
            'Closed Deals' => 'tabler-clock-hour-12',
        ];

        $colorsMap = [
            'Dealer Financing' => 'primary',
            'Vendor Financing' => 'info',
            'Closed Deals' => 'warning',
        ];

        $widgetData = $widgetData->map(function ($item) use ($iconMap, $colorsMap) {
            $item['icon'] = $iconMap[$item['value']];
            $item['color'] = $colorsMap[$item['value']];
            return $item;
        });

        return response()->json($widgetData);
    }

    public function getWidgetConvertionReportData()
    {
        $widgetData = collect([
            ['value' => 'Dealer Financing', 'title' => Pipeline::whereHas('selectedProducts', function ($q) {
                $q->whereHas('productType', function ($q) {
                    $q->where('name', Program::DEALER_FINANCING);
                });
            })->count()],
            ['value' => 'Vendor Financing', 'title' => Pipeline::whereHas('selectedProducts', function ($q) {
                $q->whereHas('productCode', function ($q) {
                    $q->where('name', Program::VENDOR_FINANCING_RECEIVABLE);
                });
            })->count()],
            ['value' => 'Factoring', 'title' => Pipeline::whereHas('selectedProducts', function ($q) {
                $q->whereHas('productCode', function ($q) {
                    $q->whereIn('name', [Program::FACTORING_WITH_RECOURSE, Program::FACTORING_WITHOUT_RECOURSE]);
                });
            })->count()],
        ]);

        $iconMap = [
            'Dealer Financing' => 'tabler-address-book-off',
            'Vendor Financing' => 'tabler-pencil-bolt',
            'Factoring' => 'tabler-address-book',
        ];

        $colorsMap = [
            'Dealer Financing' => 'primary',
            'Vendor Financing' => 'success',
            'Factoring' => 'info',
        ];

        $widgetData = $widgetData->map(function ($item) use ($iconMap, $colorsMap) {
            $item['icon'] = $iconMap[$item['value']];
            $item['color'] = $colorsMap[$item['value']];
            return $item;
        });

        return response()->json($widgetData);
    }

    public function getCountPipelineWithinAPeriod(Request $request)
    {
        $widgetData = collect([
            ['title' => 'Contacts', 'value' => Pipeline::where('status', '!=', 'cold')->where('stage', 'Contact')->count()],
            ['title' => 'Leads', 'value' => Pipeline::where('status', '!=', 'cold')->where('stage', 'Lead')->count()],
            ['title' => 'Opportunities', 'value' => Pipeline::where('status', '!=', 'cold')->where('stage', 'Opportunity')->count()],
            ['title' => 'Closed', 'value' => Pipeline::where('status', '!=', 'cold')->where('stage', 'Closed')->count()],
        ]);

        $colorsMap = [
            'Contacts' => 'secondary',
            'Leads' => 'info',
            'Opportunities' => 'success',
            'Closed' => 'primary',
        ];

        $widgetData = $widgetData->map(function ($item) use ($colorsMap) {
            $item['color'] = $colorsMap[$item['title']];
            return $item;
        });

        return response()->json($widgetData);
    }

    public function getProductCounts()
    {
        $widgetData = collect([
            ['title' => 'Vendor Financing', 'value' => Pipeline::whereHas('selectedProducts', function ($q) {
                $q->whereHas('productType', function ($q) {
                    $q->where('name', Program::VENDOR_FINANCING);
                });
            })->count()],
            ['title' => 'Dealer Financing', 'value' => Pipeline::whereHas('selectedProducts', function ($q) {
                $q->whereHas('productType', function ($q) {
                    $q->where('name', Program::DEALER_FINANCING);
                });
            })->count()],
            ['title' => 'Total', 'value' => Pipeline::whereHas('selectedProducts')->count()],
        ]);

        $colorsMap = [
            'Vendor Financing' => 'secondary',
            'Dealer Financing' => 'info',
            'Total' => 'primary',
        ];
        $iconMap = [
            'Vendor Financing' => 'tabler-phone-call',
            'Dealer Financing' => 'tabler-direction-sign',
            'Total' => 'tabler-chart-candle-filled',
        ];

        $widgetData = $widgetData->map(function ($item) use ($iconMap, $colorsMap) {
            $item['color'] = $colorsMap[$item['title']];
            $item['icon'] = $iconMap[$item['title']];
            return $item;
        });

        return response()->json($widgetData);
    }

    public function addNewContact(Request $request)
    {
        $data = $request->all();

        $associatedPipeline = Pipeline::whereId($data['pipeline_id'])->first();
        if ($associatedPipeline) {
            $pipeline = Pipeline::create([
                'created_by' => auth()->id(),
                'stage' => 'Contact',
                'name' => $data['firstName'] . " " . $data['lastName'],
                'whatsapp_number' => $data['phone_number'],
                'company' => $associatedPipeline->name,
                'department' => $associatedPipeline->department,
                'phone_number' => $data['phone_number'],
                'product' => $associatedPipeline->product,
                'email' => $data['email'],
                'lead_type' => 'individual',
                'point_of_contact' => $associatedPipeline->point_of_contact,
                'tatDays' => 0,
                'gender' => $data['gender'],
                'status' => 'hot',
                'owner' => $associatedPipeline->owner,
                'campaign' => $associatedPipeline->campaign,
                'region' => $associatedPipeline->region,
                'industry' => $associatedPipeline->industry,
                'location' => $associatedPipeline->location,
                'priority' => $associatedPipeline->priority,
                'branch' => $associatedPipeline->branch,
                'associated_user' => $associatedPipeline->associated_user,
                'interaction_type' => $associatedPipeline->interaction_type,
                'source' => $associatedPipeline->source,
                'very_next_step' => $associatedPipeline->very_next_step,
                'note' => $associatedPipeline->note,
                'pipeline_id' => $associatedPipeline->id,
            ]);
            if ($pipeline) {
                ActivityHelper::logCrmActivity([
                    'subject_type' => "Storing an Pipeline",
                    "stage" => "Pipeline",
                    "section" => $pipeline->stage,
                    "pipeline_id" => $pipeline->id,
                    'user_id' => $pipeline->id,
                    'description' => "$pipeline->owner creating a new Contact  $pipeline->name",
                    'properties' => $pipeline,
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                ]);

                ActivityHelper::logAdminActivity([
                    'subject_type' => "Storing an Pipeline",
                    "stage" => "Pipeline",
                    "section" => $pipeline->stage,
                    "pipeline_id" => $pipeline->id,
                    'user_id' => $pipeline->id,
                    'description' => "$pipeline->owner creating a new Contact  $pipeline->name",
                    'properties' => $pipeline,
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                ]);


                // Log a success message or return a response
                return response()->json(['message' => 'Contact created successfully'], 201);
            }
            // Log an error message or return an error response
            return response()->json(['message' => 'Error creating contact'], 500);
        }
    }

    public function storeContact(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'firstName' => ['required_without:name', 'nullable', 'string'],
            'name' => ['required_without:firstName', 'nullable', 'string'],
            'lastName' => 'required|string|max:255',
            'phone_number' => 'required|string|max:255',
            'whatsapp_number' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'lead_type' => 'required|string|max:255',
            'product' => 'required|max:255',
            'contactEmail' => ['nullable', 'unique:pipelines,email'],
        ]);

        if ($validator->fails()) {
            return response()->json($validator->messages(), 422);
        }

        try {
            $data = $request->all();
            $leadType = strtolower($data['lead_type']);

            // Update pipeline if lead type is corporate
            if ($leadType === "corporate") {
                $pipeline = Pipeline::updateOrCreate([
                    'created_by' => auth()->id(),
                    'stage' => 'Contact',
                    'name' => array_key_exists('name', $data) ? $data['name'] : $data['firstName'] .' '.$data['lastName'],
                    'whatsapp_number' => $data['contact_phone_number'],
                    'company' => $data['company'] ?? $data['name'],
                    'department' => $data['department'] ?? "No department",
                    'phone_number' => $data['contact_phone_number'],
                    'email' => $data['contactEmail'],
                    'lead_type' => 'corporate',
                    'point_of_contact' => $data['firstName'] .' '.$data['lastName'],
                    'tatDays' => $data['tatDays'],
                    'gender' => $data['gender'],
                    'contact_role' => $data['contactRole'] ?? $data['contact_role'],
                    'status' => strtolower($data['status']),
                    'owner' => $data['owner'],
                    'campaign' => $data['campaign'] ?? 'Google',
                    'region' => $data['region'],
                    'country' => $data['country'],
                    'industry' => $data['industry'],
                    'location' => $data['location'],
                    'priority' => $data['priority'],
                    'branch' => $data['branch'] ?? "No Branch",
                    'associated_user' => $data['associated_user'],
                    'interaction_type' => $data['interaction_type'],
                    'source' => $data['source'],
                    'very_next_step' => $data['very_next_step'] ?? 'Call',
                    'note' => $data['note'],
                ]);
            } else {
                $pipeline = Pipeline::create([
                    'created_by' => auth()->id(),
                    'stage' => 'Contact',
                    'name' => $data['firstName'] .' ' . $data['lastName'],
                    'whatsapp_number' => $data['whatsapp_number'],
                    'company' => $data['company'] ?? $data['name'],
                    'department' => $data['department'] ?? "No department",
                    'phone_number' => $data['phone_number'],
                    'email' => $data['email'],
                    'lead_type' => $leadType,
                    'point_of_contact' => $data['firstName'] .' '.$data['lastName'],
                    'tatDays' => $data['tatDays'],
                    'gender' => $data['gender'],
                    'status' => strtolower($data['status']),
                    'owner' => $data['owner'],
                    'campaign' => $data['campaign'] ?? 'Google',
                    'region' => $data['region'],
                    'country' => $data['country'],
                    'industry' => $data['industry'],
                    'location' => $data['location'],
                    'priority' => $data['priority'],
                    'branch' => $data['branch'] ?? "No Branch",
                    'associated_user' => $data['associated_user'],
                    'interaction_type' => $data['interaction_type'],
                    'source' => $data['source'],
                    'very_next_step' => $data['very_next_step'] ?? 'Call',
                    'note' => $data['note'],
                ]);
            }

            if ($pipeline) {
                // Log activities
                ActivityHelper::logCrmActivity([
                    'subject_type' => "Contact Creation",
                    'subject_id' => $pipeline->id,
                    'stage' => "Contact",
                    'section' => 'Pipeline Creation',
                    'pipeline_id' => $pipeline->id,
                    'user_id' => auth()->id(),
                    'description' => "$pipeline->owner created a new contact: $pipeline->name",
                    'properties' => $pipeline->toArray(),
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                    'ip_address' => $request->ip(),
                    'url' => $request->fullUrl(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                ActivityHelper::logAdminActivity([
                    'subject_type' => "Contact Creation",
                    'subject_id' => $pipeline->id,
                    'stage' => "Contact",
                    'section' => 'Pipeline Creation',
                    'pipeline_id' => $pipeline->id,
                    'user_id' => auth()->id(),
                    'description' => "$pipeline->owner created a new contact: $pipeline->name",
                    'properties' => $pipeline->toArray(),
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                    'ip_address' => $request->ip(),
                    'url' => $request->fullUrl(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return response()->json(['message' => 'Contact created successfully'], 201);
            } else {
                return response()->json(['message' => 'Error creating contact'], 500);
            }
        } catch (\Exception $e) {
            // Log the error with detailed context
            \Log::error('Error creating contact: ' . $e->getMessage(), [
                'data' => $request->all(),
                'trace' => $e->getTraceAsString(),
                'error_code' => $e->getCode(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
            ]);

            // Return a detailed error response
            return response()->json([
                'message' => 'An error occurred while creating the contact',
                'error' => $e->getMessage(),
                'error_code' => $e->getCode()
            ], 500);
        }
    }

    public function storeOpportunity(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'lead_type' => 'required|string|max:255',
            'name' => ['required_without:firstName', 'nullable', 'string'],
            'firstName' => ['required_without:name', 'nullable', 'string'],
            'phone_number' => 'required|string|max:255',
            'whatsapp_number' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'product' => 'required',
            'contactEmail' => ['nullable', 'unique:pipelines,email'],
        ]);

        if ($validator->fails()) {
            return response()->json($validator->messages(), 422);
        }

        $data = $request->all();
        $leadType = strtolower($data['lead_type']);

        if ($leadType === "corporate") {
            $pipeline = Pipeline::updateOrCreate([
                'created_by' => auth()->id(),
                'stage' => 'Opportunity',
                'bank_id' => $data['bank_id'],
                'name' => array_key_exists('name', $data) ? $data['name'] : $data['firstName'] .' '.$data['lastName'],
                'whatsapp_number' => $data['contact_phone_number'],
                'company' => $data['company'] ?? $data['name'],
                'department' => $data['department'] ?? "No department",
                'phone_number' => $data['contact_phone_number'],
                'email' => $data['contactEmail'],
                'lead_type' => 'individual',
                'point_of_contact' => $data['firstName'] .' '.$data['lastName'],
                'tatDays' => $data['tatDays'],
                'gender' => $data['gender'],
                'contact_role' => $data['contactRole'] ?? $data['contact_role'],
                'status' => strtolower($data['status']),
                'owner' => $data['owner'],
                'campaign' => $data['campaign'] ?? 'Google',
                'region' => $data['region'],
                'country' => $data['country'],
                'industry' => $data['industry'],
                'location' => $data['location'],
                'priority' => $data['priority'],
                'branch' => $data['branch'] ?? "No Branch",
                'associated_user' => $data['associated_user'],
                'interaction_type' => $data['interaction_type'],
                'source' => $data['source'],
                'very_next_step' => $data['very_next_step'] ?? 'Call',
                'note' => $data['note'],
                // 'pipeline_id' => $pipeline->id,
            ]);
        } else {
            $pipeline = Pipeline::create([
                'created_by' => auth()->id(),
                'stage' => 'Opportunity',
                'name' => array_key_exists('name', $data) ? $data['name'] : $data['firstName'] .' '.$data['lastName'],
                'bank_id' => $data['bank_id'],
                'whatsapp_number' => $data['whatsapp_number'],
                'company' => $data['company'] ?? $data['name'],
                'department' => $data['department'] ?? "No department",
                'phone_number' => $data['phone_number'],
                // 'product' => strtolower($data['product']),
                'email' => $data['email'],
                'lead_type' => $leadType,
                'point_of_contact' => $data['firstName'] && $data['lastName'] ?? $data['owner'],
                'tatDays' => $data['tatDays'],
                'gender' => $data['gender'],
                'status' => strtolower($data['status']),
                'owner' => $data['owner'],
                'campaign' => $data['campaign'] ?? 'Google',
                'region' => $data['region'],
                'country' => $data['country'],
                'industry' => $data['industry'],
                'location' => $data['location'],
                'priority' => $data['priority'],
                'branch' => $data['branch'] ?? "No Branch",
                'associated_user' => $data['associated_user'],
                'interaction_type' => $data['interaction_type'],
                'source' => $data['source'],
                'very_next_step' => $data['very_next_step'] ?? 'Call',
                'note' => $data['note'],
            ]);
        }

        if (isset($data['product']) && is_array($data['product'])) {
            // $products = is_array($data['product']) ? $data['product'] : json_decode($data['product'], true);
            foreach ($data['product'] as $product) {
                $product_type = ProgramType::where('name', Str::headline($product))->first();
                $product_code = ProgramCode::where('name', Str::headline($product))->first();
                PipelineProduct::create([
                    'pipeline_id' => $pipeline->id,
                    'product_type_id' => $product_code ? $product_code->programType->id : $product_type->id,
                    'product_code_id' => $product_code ? $product_code->id : null,
                ]);
            }
        }

        if (isset($data['product']) && gettype($data['product']) == 'string') {
            $product_type = ProgramType::where('name', Str::headline($data['product']))->first();
            $product_code = ProgramCode::where('name', Str::headline($data['product']))->first();
            PipelineProduct::create([
                'pipeline_id' => $pipeline->id,
                'product_type_id' => $product_code ? $product_code->programType->id : $product_type->id,
                'product_code_id' => $product_code ? $product_code->id : null,
            ]);
        }

        if ($pipeline) {
            ActivityHelper::logCrmActivity([
                'subject_type' => "Opportunity Creation",
                'subject_id' => $pipeline->id,
                'stage' => "Opportunity",
                'section' => 'Pipeline Creation',
                'pipeline_id' => $pipeline->id,
                'user_id' => auth()->id(),
                'description' => "$pipeline->owner created a new Opportunity : $pipeline->name",
                'properties' => $pipeline->toArray(),
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                'ip_address' => $request->ip(),
                'url' => config('app.crm_url') . '/pipeline/opportunity/add',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            ActivityHelper::logAdminActivity([
                'subject_type' => "Opportunity Creation",
                'subject_id' => $pipeline->id,
                'stage' => "Opportunity",
                'section' => 'Pipeline Creation',
                'pipeline_id' => $pipeline->id,
                'user_id' => auth()->id(),
                'description' => "$pipeline->owner created a new Opportunity : $pipeline->name",
                'properties' => $pipeline->toArray(),
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                'ip_address' => $request->ip(),
                'url' => config('app.crm_url') . '/pipeline/opportunity/add',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json(['message' => 'Opportunity created successfully'], 201);
        } else {
            return response()->json(['message' => 'Error Creating Opportunity'], 500);
        }
    }

    public function storeLead(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required_without:firstName', 'nullable', 'string'],
            'firstName' => ['required_without:name', 'nullable', 'string'],
            'phone_number' => 'required|string|max:255',
            'whatsapp_number' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'lead_type' => 'required|string|max:255',
            'contactEmail' => ['nullable', 'unique:pipelines,email'],
        ]);

        if ($validator->fails()) {
            return response()->json($validator->messages(), 422);
        }

        // Validate the request data
        $data = $request->all();
        $leadType = strtolower($data['lead_type']);

        if ($leadType === "corporate") {
            $pipeline = Pipeline::updateOrCreate([
                'stage' => 'Lead',
                'bank_id' => $data['bank_id'],
                'created_by' => auth()->id(),
                'name' => array_key_exists('name', $data) ? $data['name'] : $data['firstName'] .' '.$data['lastName'],
                'whatsapp_number' => $data['contact_phone_number'],
                'company' => $data['company'] ?? $data['name'],
                'department' => $data['department'] ?? "No department",
                'phone_number' => $data['contact_phone_number'],
                // 'product' => strtolower($product),
                'email' => $data['contactEmail'],
                'lead_type' => 'individual',
                'point_of_contact' => $data['firstName'] && $data['lastName'] ?? $data['owner'],
                'tatDays' => $data['tatDays'],
                'gender' => $data['gender'],
                'contact_role' => $data['contactRole'] ?? $data['contact_role'],
                'status' => strtolower($data['status']),
                'owner' => $data['owner'],
                'campaign' => $data['campaign'] ?? 'Google',
                'region' => $data['region'],
                'country' => $data['country'],
                'industry' => $data['industry'],
                'location' => $data['location'],
                'priority' => $data['priority'],
                'branch' => $data['branch'] ?? "No Branch",
                'associated_user' => $data['associated_user'],
                'interaction_type' => $data['interaction_type'],
                'source' => $data['source'],
                'very_next_step' => $data['very_next_step'] ?? 'Call',
                'note' => $data['note'],
            ]);
        } else {
            $pipeline = Pipeline::create([
                'stage' => 'Lead',
                'name' => array_key_exists('name', $data) ? $data['name'] : $data['firstName'] .' '.$data['lastName'],
                'created_by' => auth()->id(),
                'bank_id' => $data['bank_id'],
                'whatsapp_number' => $data['whatsapp_number'],
                'company' => $data['company'] ?? $data['name'],
                'department' => $data['department'] ?? "No department",
                'phone_number' => $data['phone_number'],
                'email' => $data['email'],
                'lead_type' => $leadType,
                'point_of_contact' => $data['firstName'] && $data['lastName'] ?? $data['owner'],
                'tatDays' => $data['tatDays'],
                'gender' => $data['gender'],
                'status' => strtolower($data['status']),
                'owner' => $data['owner'],
                'campaign' => $data['campaign'] ?? 'Google',
                'region' => $data['region'],
                'country' => $data['country'],
                'industry' => $data['industry'],
                'location' => $data['location'],
                'priority' => $data['priority'],
                'branch' => $data['branch'] ?? "No Branch",
                'associated_user' => $data['associated_user'],
                'interaction_type' => $data['interaction_type'],
                'source' => $data['source'],
                'very_next_step' => $data['very_next_step'] ?? 'Call',
                'note' => $data['note'],
            ]);
        }

        // Store Pipeline Selected Products
        if (isset($data['product']) && is_array($data['product'])) {
            // $products = is_array($data['product']) ? $data['product'] : json_decode($data['product'], true);
            foreach ($data['product'] as $product) {
                $product_type = ProgramType::where('name', Str::headline($product))->first();
                $product_code = ProgramCode::where('name', Str::headline($product))->first();
                PipelineProduct::create([
                    'pipeline_id' => $pipeline->id,
                    'product_type_id' => $product_code ? $product_code->programType->id : $product_type->id,
                    'product_code_id' => $product_code ? $product_code->id : null,
                ]);
            }
        }

        if (isset($data['product']) && gettype($data['product']) == 'string') {
            $product_type = ProgramType::where('name', Str::headline($data['product']))->first();
            $product_code = ProgramCode::where('name', Str::headline($data['product']))->first();
            PipelineProduct::create([
                'pipeline_id' => $pipeline->id,
                'product_type_id' => $product_code ? $product_code->programType->id : $product_type->id,
                'product_code_id' => $product_code ? $product_code->id : null,
            ]);
        }

        if ($pipeline) {
            ActivityHelper::logCrmActivity([
                'subject_type' => "Lead Creation",
                'subject_id' => $pipeline->id,
                'stage' => "Lead",
                'section' => 'Pipeline Creation',
                'pipeline_id' => $pipeline->id,
                'user_id' => auth()->id(),
                'description' => "$pipeline->owner created a new Lead : $pipeline->name",
                'properties' => $pipeline->toArray(),
                'ip_address' => $request->ip(),
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                'url' => config('app.crm_url') . '/pipeline/leads/add',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            ActivityHelper::logAdminActivity([
                'subject_type' => "Lead Creation",
                'subject_id' => $pipeline->id,
                'stage' => "Lead",
                'section' => 'Pipeline Creation',
                'pipeline_id' => $pipeline->id,
                'user_id' => auth()->id(),
                'description' => "$pipeline->owner created a new Lead : $pipeline->name",
                'properties' => $pipeline->toArray(),
                'ip_address' => $request->ip(),
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                'url' => config('app.crm_url') . '/pipeline/leads/add',
                'created_at' => now(),
                'updated_at' => now(),
            ]);


            return response()->json(['message' => 'Lead Created Successfully'], 201);
        } else {
            return response()->json(['message' => 'Error Creating Lead'], 500);
        }
    }

    public function activityReport(Request $request)
    {
        $searchQuery = $request->query('q');
        $perPage = $request->query('itemsPerPage', 25);
        $page = $request->query('page', 1);
        $user = $request->query('user_id');
        $dateRange = $request->query('dateRange');
        $fromdate = $request->query('fromdate');
        $todate = $request->query('todate');

        $query = Activity::where('module', 'Admin')->with(['user', 'pipeline'])
            ->orderBy('created_at', 'desc');

        if (!is_null($searchQuery)) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('description', 'like', '%' . $searchQuery . '%')
                    ->orWhere('stage', 'like', '%' . $searchQuery . '%')
                    ->orWhere('section', 'like', '%' . $searchQuery . '%')
                    ->orWhereHas('user', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', '%' . $searchQuery . '%');
                    })
                    ->orWhereHas('pipeline', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', '%' . $searchQuery . '%');
                    });
            });
        }

        if (!is_null($user)) {
            $query->where('user_id', $user);
        }

        if (!is_null($dateRange) && is_array($dateRange) && count($dateRange) === 2) {
            $startDate = $dateRange[0];
            $endDate = $dateRange[1];

            if ($startDate && $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            }
        }

        if (!is_null($fromdate) && !is_null($todate)) {
            $query->whereBetween('created_at', [$fromdate, $todate]);
        }

        $summary = $query->paginate($perPage, ['*'], 'page', $page);

        $response = [
            'data' => ActivityResource::collection($summary),
            'total' => $summary->total(),
            'currentPage' => $summary->currentPage(),
            'lastPage' => $summary->lastPage(),
        ];

        return response()->json($response);
    }

    public function exportActivityReport(Request $request)
    {
        $searchQuery = $request->query('q');
        $user = $request->query('user_id');
        $dateRange = $request->query('dateRange');
        $fromdate = $request->query('fromdate');
        $todate = $request->query('todate');

        $date = now()->format('Y-m-d');

        Excel::store(
            new ActivityLogs($searchQuery, $user, $dateRange, $fromdate, $todate),
            'Activity_logs_' . $date . '.xlsx',
            'exports'
        );

        return Storage::disk('exports')->download('Activity_logs_' . $date . '.xlsx');
    }

    public function CrmActivityReport(Request $request)
    {
        $searchQuery = $request->query('q');
        $perPage = $request->query('itemsPerPage', 25);
        $page = $request->query('page', 1);
        $user = $request->query('user_id');
        $dateRange = $request->query('dateRange', []);
        $fromdate = $request->query('fromdate');
        $todate = $request->query('todate');

        $query = Activity::where('module', 'CRM')
            ->with(['user', 'pipeline'])
            ->orderBy('created_at', 'desc');

        if ($searchQuery) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('description', 'like', "%{$searchQuery}%")
                    ->orWhere('stage', 'like', "%{$searchQuery}%")
                    ->orWhere('section', 'like', "%{$searchQuery}%")
                    ->orWhereHas('user', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', "%{$searchQuery}%");
                    })
                    ->orWhereHas('pipeline', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', "%{$searchQuery}%");
                    });
            });
        }

        if ($user) {
            $query->where('user_id', $user);
        }

        if (count($dateRange) === 2) {
            [$startDate, $endDate] = $dateRange;
            if ($startDate && $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            }
        } elseif ($fromdate && $todate) {
            $query->whereBetween('created_at', [$fromdate, $todate]);
        }

        $summary = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => ActivityResource::collection($summary),
            'total' => $summary->total(),
            'currentPage' => $summary->currentPage(),
            'lastPage' => $summary->lastPage(),
        ]);
    }

    public function ConvertionTime()
    {
        $perPage = 50;  // Number of items per page, default is 10
        $page = 1;  // Current page, default is 1

        $query = Pipeline::where('stage', 'closed')
            ->select('id', 'stage', 'name', 'company', 'email', 'phone_number', 'status', 'created_at', 'updated_at');

        $total = $query->count();
        $closedPipelines = $query->paginate($perPage, ['*'], 'page', $page);

        $data = $closedPipelines->map(function ($pipeline) {
            $pipeline->average_time = $pipeline->updated_at->diffInDays($pipeline->created_at);
            return [
                'id' => $pipeline->id,
                'stage' => $pipeline->stage,
                'name' => $pipeline->name,
                'company' => $pipeline->company,
                'email' => $pipeline->email,
                'phone_number' => $pipeline->phone_number,
                'status' => $pipeline->status,
                'average_time' => $pipeline->average_time,
            ];
        });

        return response()->json([
            'data' => $data,
            'total' => $total,
            'currentPage' => $closedPipelines->currentPage(),
            'lastPage' => $closedPipelines->lastPage(),
        ]);
    }

    public function getFeedback()
    {
        $perPage = 50;
        $currentPage = 1;

        $query = CustomerFeedback::whereHas('pipeline', function ($query) {
            $query->where('stage', 'Closed');
        })->with([
                    'pipeline' => function ($query) {
                        $query->with('feedbacks');
                    }
                ])->paginate($perPage, ['*'], 'page', $currentPage);

        $feedbackReport = collect($query->items())->map(function ($feedback) {
            $feedbacks = $feedback->pipeline->feedbacks;
            return [
                'id' => $feedback->id,
                'pipeline_name' => $feedback->pipeline->name,
                'average_rating' => $feedbacks->avg('rating'),
                'feedback_count' => $feedbacks->count(),
                'feedback' => $feedback->feedback,
                'rating' => $feedback->rating,
                'date' => Carbon::parse($feedback->created_at)->format('d-m-Y'),
            ];
        });

        return response()->json([
            'data' => $feedbackReport,
            'total' => $query->total(),
            'currentPage' => $query->currentPage(),
            'lastPage' => $query->lastPage()
        ]);
    }

    public function getAverageStageTimes()
    {
        $pipelines = Pipeline::with('stages')->get();

        $results = $pipelines->map(function ($pipeline) {
            $stages = $pipeline->stages->sortBy('entered_at');

            if ($stages->isEmpty()) {
                return null;
            }

            $initialStage = $stages->first();
            $currentStage = $stages->last();

            $totalTimeInMinutes = $stages->sum('period');

            $averageTime = $totalTimeInMinutes / $stages->count();

            $averageTimeHumanReadable = $this->formatTime($averageTime);

            return [
                'pipeline_name' => $pipeline->name,
                'initial_stage' => $initialStage->initial_stage,
                'current_stage' => $currentStage->new_stage,
                'entered_at' => $currentStage->entered_at->format('d-m-Y'),
                'average_time' => $averageTimeHumanReadable
            ];
        })->filter();

        $total = $results->count();
        $perPage = 10;
        $currentPage = request()->query('page', 1);
        $lastPage = ceil($total / $perPage);

        $paginatedResults = $results->forPage($currentPage, $perPage);

        return response()->json([
            'data' => $paginatedResults->values(),
            'total' => $total,
            'currentPage' => $currentPage,
            'lastPage' => $lastPage
        ]);
    }

    public function getCumulativeStageTimes(Request $request)
    {
        $searchQuery = $request->query('filterCompany');
        $user = $request->query('userId');
        $dateRange = $request->query('dateRange');
        $perPage = $request->query('itemsPerPage', 10);
        $currentPage = $request->query('page', 1);

        $query = Pipeline::with([
            'stages' => function ($query) {
                $query->orderBy('entered_at', 'asc');
            }
        ])->orderBy('created_at', 'desc');

        if (!is_null($searchQuery)) {
            $query->where('company', 'like', '%' . $searchQuery . '%');
        }

        if (!is_null($user)) {
            $query->where('created_by', $user);
        }

        if (!is_null($dateRange) && is_array($dateRange) && count($dateRange) === 2) {
            [$startDate, $endDate] = $dateRange;
            if ($startDate && $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            }
        }

        $pipelines = $query->paginate($perPage, ['*'], 'page', $currentPage);

        foreach ($pipelines as $pipeline) {
            $stages = $pipeline->stages;

            $initialStage = $stages->first();
            $currentStage = $stages->last();

            $totalTimeInMinutes = $stages->sum('period');
            $totalTimeHumanReadable = $this->formatTime($totalTimeInMinutes);

            $pipeline['pipeline_id'] = $pipeline->id;
            $pipeline['pipeline_name'] = $pipeline->company;
            $pipeline['initial_stage'] = $initialStage ? $initialStage->initial_stage : null;
            $pipeline['current_stage'] = $currentStage ? $currentStage->new_stage : null;
            $pipeline['entered_at'] = $currentStage ? $currentStage->entered_at->format('d-m-Y') : null;
            $pipeline['cumulative_time'] = count($stages) > 0 ? $totalTimeHumanReadable : null;
            $pipeline['stages'] = count($stages) ? $stages : null;
            $pipeline['created_by'] = $pipeline->user->name;
        }

        // $results = $pipelines->map(function ($pipeline) {
        //     $stages = $pipeline->stages;

        //     if ($stages->isEmpty()) {
        //         return null;
        //     }

        //     $initialStage = $stages->first();
        //     $currentStage = $stages->last();

        //     $totalTimeInMinutes = $stages->sum('period');

        //     $totalTimeHumanReadable = $this->formatTime($totalTimeInMinutes);

        //     return [
        //         'id' => $pipeline->id,
        //         'pipeline_id' => $currentStage->pipeline_id,
        //         'pipeline_name' => $pipeline->company,
        //         'initial_stage' => $initialStage->initial_stage,
        //         'current_stage' => $currentStage->new_stage,
        //         'entered_at' => $currentStage->entered_at->format('d-m-Y'),
        //         'cumulative_time' => $totalTimeHumanReadable,
        //         'stages' => $stages,
        //         'created_by' => $pipeline->user->name,
        //     ];
        // })->filter();

        // $total = $results->count();
        // $lastPage = ceil($total / $perPage);

        // $paginatedResults = $results->forPage($currentPage, $perPage);

        return response()->json([
            'data' => $pipelines,
            'total' => $pipelines->total(),
            'currentPage' => $pipelines->currentPage(),
            'lastPage' => $pipelines->lastPage(),
            // 'data' => $paginatedResults->values(),
            // 'total' => $total,
            // 'currentPage' => $currentPage,
            // 'lastPage' => $lastPage
        ]);
    }

    private function formatTime($minutes)
    {
        // Format to days hours and mins
        if ($minutes < 0) {
            return '0 mins';
        }

         // If less than 60 minutes, return in minutes
         // If less than 1440 minutes, return in hours
         // If more than 1440 minutes, return in days
        if ($minutes < 1) {
            return '0 mins';
        } elseif ($minutes < 60) {
            return $minutes . ' mins';
        } elseif ($minutes < 1440) {
            return round($minutes / 60) . ' hrs';
        } else {
            return round($minutes / 1440) . ' days';
        }
    }

    public function getTotalAverageConversionTime()
    {
        $pipelines = Pipeline::with('stages')->whereHas('stages', function ($query) {
            $query->where('new_stage', 'Closed');
        })->get();

        $totalTimeInMinutes = 0;
        $pipelineCount = $pipelines->count();

        foreach ($pipelines as $pipeline) {
            $stages = $pipeline->stages;

            if ($stages->isNotEmpty()) {
                // Sum the periods from all stages
                $totalTimeInMinutes += $stages->sum('period');
            }
        }

        // Calculate average time in minutes
        $averageTimeInMinutes = $pipelineCount > 0 ? $totalTimeInMinutes / $pipelineCount : 0;

        // Round the average time to the nearest whole number
        $averageTime = round($averageTimeInMinutes);

        // Determine the unit
        $unit = 'mins';

        if ($averageTime >= 1440) {
            $averageTime = round($averageTime / 1440);
            $unit = 'days';
        } elseif ($averageTime >= 60) {
            $averageTime = round($averageTime / 60);
            $unit = 'hrs';
        }

        return response()->json([
            'average_time' => $averageTime,
            'type' => $unit
        ]);
    }

    public function getWidgetProductReportData()
    {
        $widgetData = [
            'Vendor Financing Receivable' => (int) Pipeline::whereHas('selectedProducts', function ($q) {
                $q->whereHas('productCode', function ($q) {
                    $q->where('name', Program::VENDOR_FINANCING_RECEIVABLE);
                });
            })
            ->count(),
            'Dealer Financing' => (int) Pipeline::whereHas('selectedProducts', function ($q) {
                $q->whereHas('productType', function ($q) {
                    $q->where('name', Program::DEALER_FINANCING);
                });
            })
            ->count(),
            'Factoring' => (int) Pipeline::whereHas('selectedProducts', function ($q) {
                $q->whereHas('productCode', function ($q) {
                    $q->whereIn('name', [Program::FACTORING_WITH_RECOURSE, Program::FACTORING_WITHOUT_RECOURSE]);
                });
            })
            ->count(),
        ];

        return response()->json($widgetData);
    }

    public function getTopPerformingUsers()
    {
        $most_active = User::withCount('pipelines')
            ->has('pipelines')
            ->orderByDesc('pipelines_count')
            ->get()
            ->take(1)
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'avatar' => $user->avatar,
                    'pipelines_count' => $user->pipelines_count,
                    'contacts_count' => Pipeline::where('stage', 'Contact')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                    'leads_count' => Pipeline::where('stage', 'Lead')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                    'opportunities_count' => Pipeline::where('stage', 'Opportunity')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                    'closed_count' => Pipeline::where('stage', 'Closed')->where('created_by', $user->id)->count(),
                    'cold_count' => Pipeline::where('status', 'cold')->where('created_by', $user->id)->count(),
                ];
            });

        $users_with_contacts = User::whereHas('pipelines', function ($query) {
            $query->where('stage', 'Contact');
        })
        ->withCount(['pipelines as contacts_count' => function ($query) {
            $query->where('stage', 'Contact');
        }])
        ->orderByDesc('contacts_count')
        ->get()
        ->take(1);

        $most_active_contacts = $users_with_contacts->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'avatar' => $user->avatar,
                'pipelines_count' => Pipeline::where('created_by', $user->id)->count(),
                'contacts_count' => Pipeline::where('stage', 'Contact')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'leads_count' => Pipeline::where('stage', 'Lead')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'opportunities_count' => Pipeline::where('stage', 'Opportunity')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'closed_count' => Pipeline::where('stage', 'Closed')->where('created_by', $user->id)->count(),
                'cold_count' => Pipeline::where('status', 'cold')->where('created_by', $user->id)->count(),
            ];
        });

        $users_with_leads = User::whereHas('pipelines', function ($query) {
            $query->where('stage', 'Lead');
        })
        ->withCount(['pipelines as leads_count' => function ($query) {
            $query->where('stage', 'Lead');
        }])
        ->orderByDesc('leads_count')
        ->get()
        ->take(1);

        $most_active_leads = $users_with_leads->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'avatar' => $user->avatar,
                'pipelines_count' => Pipeline::where('created_by', $user->id)->count(),
                'contacts_count' => Pipeline::where('stage', 'Contact')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'leads_count' => Pipeline::where('stage', 'Lead')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'opportunities_count' => Pipeline::where('stage', 'Opportunity')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'closed_count' => Pipeline::where('stage', 'Closed')->where('created_by', $user->id)->count(),
                'cold_count' => Pipeline::where('status', 'cold')->where('created_by', $user->id)->count(),
            ];
        });

        $users_with_opportunities = User::whereHas('pipelines', function ($query) {
            $query->where('stage', 'Opportunity');
        })
        ->withCount(['pipelines as opportunities_count' => function ($query) {
            $query->where('stage', 'Opportunity');
        }])
        ->orderByDesc('opportunities_count')
        ->get()
        ->take(1);

        $most_active_opportunities = $users_with_opportunities->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'avatar' => $user->avatar,
                'pipelines_count' => Pipeline::where('created_by', $user->id)->count(),
                'contacts_count' => Pipeline::where('stage', 'Contact')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'leads_count' => Pipeline::where('stage', 'Lead')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'opportunities_count' => Pipeline::where('stage', 'Opportunity')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'closed_count' => Pipeline::where('stage', 'Closed')->where('created_by', $user->id)->count(),
                'cold_count' => Pipeline::where('status', 'cold')->where('created_by', $user->id)->count(),
            ];
        });

        $users_with_closed = User::whereHas('pipelines', function ($query) {
            $query->where('stage', 'Closed');
        })
        ->withCount(['pipelines as closed_count' => function ($query) {
            $query->where('stage', 'Closed');
        }])
        ->orderByDesc('closed_count')
        ->get()
        ->take(1);

        $most_active_closed = $users_with_closed->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'avatar' => $user->avatar,
                'pipelines_count' => Pipeline::where('created_by', $user->id)->count(),
                'contacts_count' => Pipeline::where('stage', 'Contact')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'leads_count' => Pipeline::where('stage', 'Lead')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'opportunities_count' => Pipeline::where('stage', 'Opportunity')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'closed_count' => Pipeline::where('stage', 'Closed')->where('created_by', $user->id)->count(),
                'cold_count' => Pipeline::where('status', 'cold')->where('created_by', $user->id)->count(),
            ];
        });

        $users_with_cold = User::whereHas('pipelines', function ($query) {
            $query->where('status', 'cold');
        })
        ->withCount(['pipelines as cold_count' => function ($query) {
            $query->where('status', 'cold');
        }])
        ->orderByDesc('cold_count')
        ->get()
        ->take(1);

        $most_active_cold = $users_with_cold->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'avatar' => $user->avatar,
                'pipelines_count' => Pipeline::where('created_by', $user->id)->count(),
                'contacts_count' => Pipeline::where('stage', 'Contact')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'leads_count' => Pipeline::where('stage', 'Lead')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'opportunities_count' => Pipeline::where('stage', 'Opportunity')->where('status', '!=', 'cold')->where('created_by', $user->id)->count(),
                'closed_count' => Pipeline::where('stage', 'Closed')->where('created_by', $user->id)->count(),
                'cold_count' => Pipeline::where('status', 'cold')->where('created_by', $user->id)->count(),
            ];
        });

        return response()->json([
            'data' => [
                ['title' => 'Pipeline Analysis', 'data' => $most_active, 'stage' => 'pipelines'],
                ['title' => 'Contacts Analysis', 'data' => $most_active_contacts, 'stage' => 'contacts'],
                ['title' => 'Leads Analysis', 'data' => $most_active_leads, 'stage' => 'leads'],
                ['title' => 'Opportunities Analysis', 'data' => $most_active_opportunities, 'stage' => 'opportunities'],
                ['title' => 'Closed Analysis', 'data' => $most_active_closed, 'stage' => 'closed'],
                ['title' => 'Cold Analysis', 'data' => $most_active_cold, 'stage' => 'cold'],
            ]
        ]);
    }

    public function getPipelinePerformance($stage, Request $request)
    {
        $page = $request->query('page');
        $per_page = $request->query('per_page');

        switch ($stage) {
            case 'pipelines':
                $data = User::select('id', 'name', 'email', 'phone_number')
                    ->withCount('pipelines')
                    ->has('pipelines')
                    ->orderByDesc('pipelines_count');
                break;
            case 'contacts':
                $data = User::whereHas('pipelines', function ($query) {
                        $query->where('stage', 'Contact');
                    })
                    ->withCount(['pipelines as contacts_count' => function ($query) {
                        $query->where('stage', 'Contact');
                    }])
                    ->orderByDesc('contacts_count');
                break;
            case 'leads':
                $data = User::whereHas('pipelines', function ($query) {
                        $query->where('stage', 'Lead');
                    })
                    ->withCount(['pipelines as leads_count' => function ($query) {
                        $query->where('stage', 'Lead');
                    }])
                    ->orderByDesc('leads_count');
                break;
            case 'opportunities':
                $data = User::whereHas('pipelines', function ($query) {
                        $query->where('stage', 'Opportunity');
                    })
                    ->withCount(['pipelines as opportunities_count' => function ($query) {
                        $query->where('stage', 'Opportunity');
                    }])
                    ->orderByDesc('opportunities_count');
                break;
            case 'closed':
                $data = User::whereHas('pipelines', function ($query) {
                        $query->where('stage', 'Closed');
                    })
                    ->withCount(['pipelines as closed_count' => function ($query) {
                        $query->where('stage', 'Closed');
                    }])
                    ->orderByDesc('closed_count');
                break;
            case 'cold':
                $data = User::whereHas('pipelines', function ($query) {
                        $query->where('status', 'cold');
                    })
                    ->withCount(['pipelines as cold_count' => function ($query) {
                        $query->where('status', 'cold');
                    }])
                    ->orderByDesc('cold_count');
                break;
            default:
                # code...
                break;
        }

        $pipeline_data = $data->paginate($per_page, ['*'], 'page', $page);

        return response()->json(UserPipelinePerformance::collection($pipeline_data)->response()->getData());
    }

    public function exportPipelinePerformance($stage)
    {
        $date = now()->format('Y-m-d');

        Excel::store(
            new ExportsUserPipelinePerformance($stage),
            'Performance_Analysis_' . $date . '.xlsx',
            'exports'
        );

        return Storage::disk('exports')->download('Performance_Analysis_' . $date . '.xlsx');
    }

    public function getAverageTimeForEachStage()
    {
        $stages = [
            'Contact' => 'Lead',
            'Lead' => 'Opportunity',
            'Opportunity' => 'Closed'
        ];

        $iconMapping = [
            'Contact' => 'tabler-address-book-off',
            'Lead' => 'tabler-address-book-off',
            'Opportunity' => 'tabler-address-book-off',
            'Closed' => 'tabler-check'
        ];

        $colorMapping = [
            'Contact' => 'primary',
            'Lead' => 'secondary',
            'Opportunity' => 'success',
            'Closed' => 'warning'
        ];

        $results = collect($stages)->map(function ($newStage, $initialStage) use ($iconMapping, $colorMapping) {
            $pipelineStages = PipelineStage::where('initial_stage', $initialStage)
                ->where('new_stage', $newStage)
                ->get();

            if ($pipelineStages->isEmpty()) {
                return null;
            }

            $totalTime = $pipelineStages->sum('period');
            $averageTimeInMinutes = $totalTime / $pipelineStages->count();

            $formattedTime = $this->formatedTime($averageTimeInMinutes);

            return [
                'initial_stage' => $initialStage,
                'new_stage' => $newStage,
                'average_time' => $formattedTime['value'],
                'type' => $formattedTime['unit'],
                'icon' => $iconMapping[$initialStage],
                'color' => $colorMapping[$initialStage]
            ];
        })->filter();

        return response()->json($results);
    }

    private function formatedTime($minutes)
    {
        if ($minutes < 60) {
            return [
                'value' => round($minutes),
                'unit' => 'mins'
            ];
        } elseif ($minutes < 1440) {
            return [
                'value' => round($minutes / 60),
                'unit' => 'hrs'
            ];
        } else {
            return [
                'value' => round($minutes / 1440),
                'unit' => 'days'
            ];
        }
    }

    public function getPipelineStages($pipelineId)
    {
        $pipelineStages = PipelineStage::where('pipeline_id', $pipelineId)
            ->with('pipeline')
            ->get()
            ->map(function ($stage) {
                return [
                    'id' => $stage->id,
                    'pipeline_name' => $stage->pipeline->name,
                    'initial_stage' => $stage->initial_stage,
                    'new_stage' => $stage->new_stage,
                    'period' => $stage->period,
                    'entered_at' => $stage->entered_at,
                    'created_at' => $stage->created_at,
                    'updated_at' => $stage->updated_at,
                ];
            });

        return response()->json($pipelineStages);
    }

    public function getStageCounts()
    {
        $counts = Pipeline::getCountByStages();

        return response()->json(['data' => $counts]);
    }

    public function productReport(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = Pipeline::query();

        if (!is_null($searchQuery)) {
            // Assuming 'searchQuery' applies to a specific field or set of fields
            $query->where(function ($q) use ($searchQuery) {
                $q->where('name', 'LIKE', '%' . $searchQuery . '%')
                    ->orWhere('email', 'LIKE', '%' . $searchQuery . '%')
                    ->orWhere('company', 'LIKE', '%' . $searchQuery . '%');
            });
        }

        $query->whereHas('selectedProducts')->whereIn('stage', ['Lead', 'Opportunity', 'Closed']);

        if (!is_null($selectedStatus)) {
            switch ($selectedStatus) {
                case Program::DEALER_FINANCING:
                    $query->whereHas('selectedProducts', function ($q) {
                        $q->whereHas('productType', function ($q) {
                            $q->where('name', Program::DEALER_FINANCING);
                        });
                    });
                    break;
                case Program::VENDOR_FINANCING_RECEIVABLE:
                    $query->whereHas('selectedProducts', function ($q) {
                        $q->whereHas('productCode', function ($q) {
                            $q->where('name', Program::VENDOR_FINANCING_RECEIVABLE);
                        });
                    });
                    break;
                case Program::FACTORING_WITH_RECOURSE:
                    $query->whereHas('selectedProducts', function ($q) {
                        $q->whereHas('productCode', function ($q) {
                            $q->where('name', Program::FACTORING_WITH_RECOURSE);
                        });
                    });
                    break;
                case Program::FACTORING_WITHOUT_RECOURSE:
                    $query->whereHas('selectedProducts', function ($q) {
                        $q->whereHas('productCode', function ($q) {
                            $q->where('name', Program::FACTORING_WITHOUT_RECOURSE);
                        });
                    });
                    break;
                default:
                    $query->whereHas('selectedProducts');
                    break;
            }
            // $query->where('product', $selectedStatus);
        }

        $query->orderBy($sortBy, $orderBy);

        $query->with('selectedProducts.productCode.programType', 'selectedProducts.productType');

        $invoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $response = [
            'data' => ContactUIPipelineResource::collection($invoices),
            'total' => $invoices->total(),
            'currentPage' => $invoices->currentPage(),
            'lastPage' => $invoices->lastPage(),
        ];

        return response()->json($response);
    }

    public function getSpecificPipeline($id)
    {
        $pipeline = Pipeline::with('bank')->where('id', $id)->first();

        if (!$pipeline) {
            return response()->json(['message' => 'Pipeline not found'], 404);
        }

        $formattedPipeline = [
            'id' => $pipeline->id,
            'stage' => $pipeline->stage,
            'name' => $pipeline->name,
            'company' => $pipeline->company,
            'tatDays' => $pipeline->tatDays,
            'department' => $pipeline->department,
            'lead_type' => $pipeline->lead_type,
            'product' => $pipeline->product,
            'email' => $pipeline->email,
            'phone_number' => $pipeline->phone_number,
            'point_of_contact' => $pipeline->point_of_contact,
            'contact_role' => $pipeline->contact_role,
            'whatsapp_number' => $pipeline->whatsapp_number,
            'bank_id' => $pipeline->bank_id,
            'bank_name' => $pipeline->bank->name ?? null,
            'region' => $pipeline->region,
            'country' => $pipeline->country,
            'industry' => $pipeline->industry,
            'location' => $pipeline->location,
            'campaign' => $pipeline->campaign,
            'pipeline_id' => $pipeline->pipeline_id,
            'contact_send_email_id' => $pipeline->contact_send_email_id,
            'gender' => $pipeline->gender,
            'status' => $pipeline->status,
            'priority' => $pipeline->priority,
            'source' => $pipeline->source,
            'owner' => $pipeline->owner,
            'branch' => $pipeline->branch,
            'associated_user' => $pipeline->associated_user,
            'interaction_type' => $pipeline->interaction_type,
            'very_next_step' => $pipeline->very_next_step,
            'note' => $pipeline->note,
            'created_at' => $pipeline->created_at->toDateTimeString(),
            'updated_at' => $pipeline->updated_at->toDateTimeString(),
            'selected_products' => $pipeline->selectedProducts->load('productType', 'productCode')
        ];

        return response()->json([$formattedPipeline]);
    }

    public function show($id)
    {
        if (!is_numeric($id)) {
            return response()->json(['error' => 'Invalid ID format'], 400);
        }

        // Fetch the pipeline along with its bank data
        $pipeline = Pipeline::with('bank','uploadedDocuments', 'selectedProducts.productCode.programType', 'selectedProducts.productType')->find($id);

        if (!$pipeline) {
            return response()->json(['error' => 'Pipeline not found'], 404);
        }

        // Fetch the associated document
        $document = UploadDocument::where('pipeline_id', $id)->first();

        // Prepare the response
        $response = $pipeline->toArray();
        $response['bank_name'] = $pipeline->bank ? $pipeline->bank->name : null;
        unset($response['bank_id']);

        if ($document) {
            $response['document_link'] = config('app.crm_url') . "/documents/{$document->slug}";
            // Check if any documents have been uploaded
            $required_documents_count = count(explode(',', str_replace('"', '', str_replace('\\', '', str_replace(']', '', str_replace('[', '', $document->documents))))));
            $uploaded_documents_count = Document::where('uuid', $document->slug)->count();
            $response['required_documents_count'] = $required_documents_count;
            $response['uploaded_documents_count'] = $uploaded_documents_count;
        } else {
            $response['document_link'] = null; // No document available
            $response['required_documents_count'] = 0;
            $response['uploaded_documents_count'] = 0;
        }

        return response()->json($response, 200);
    }

    public function sendToBank($id)
    {
        $pipeline = Pipeline::find($id);

        if (!$pipeline) {
            return response()->json(['message' => 'Invalid Pipeline'], 404);
        }

        $pipeline->uploadedDocuments->first()?->update([
            'sent_to_bank' => true
        ]);

        $bank = Bank::find($pipeline->bank_id);
        $uploaded_documents = [];

        foreach ($pipeline->uploadedDocuments as $uploadedDocument) {
            foreach ($uploadedDocument->companyDocuments as $doc) {
                if ($doc->crm_approval_status == 'approved') {
                    array_push($uploaded_documents, $doc->document_name);
                }
            }
        }

        foreach ($bank->users as $user) {
            SendMail::dispatchAfterResponse(
                $user->email,
                'NotificationBankUploadedDocuments',
                [
                    'company' => $pipeline->name,
                    'documents' => $uploaded_documents,
                ]
            );
        }

        return response()->json(['message' => 'Pipeline updated successfully'], 200);
    }

    public function getLeadsOpportunityCount(Request $request)
    {
        $period = $request->period ?? "current";

        $now = Carbon::now();

        switch ($period) {
            case 'past_3_months':
                $startDate = $now->subMonths(3)->startOfDay();
                break;
            case 'past_6_months':
                $startDate = $now->subMonths(6)->startOfDay();
                break;
            case 'past_year':
                $startDate = $now->subYear()->startOfDay();
                break;
            case 'past_2_years':
                $startDate = $now->subYears(2)->startOfDay();
                break;
            case 'past_3_years':
                $startDate = $now->subYears(3)->startOfDay();
                break;
            case 'past_5_years':
                $startDate = $now->subYears(5)->startOfDay();
                break;
            case 'current':
            default:
                $startDate = $now->startOfYear();
                break;
        }

        $endDate = $now->endOfDay();

        $pipelines = Pipeline::all();

        $pipelines = Pipeline::whereHas('stages', function ($query) {
            $query->where('new_stage', 'Lead');
        })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        return response()->json($pipelines);
    }

    public function canManageDocuments($pipeline_id)
    {
        // If Pipeline is in Opportunity or Closed stage, return true
        $pipeline = Pipeline::find($pipeline_id);
        if (!$pipeline) {
            return response()->json(['error' => 'Pipeline not found'], 404);
        }

        if ($pipeline && $pipeline->created_by !== auth()->id()) {
            return response()->json(false);
        }

        if (!auth()->user()->hasPermissionTo('Manage KYC Documents')) {
            return response()->json(false);
        }

        if (in_array($pipeline->stage, ['Opportunity', 'Closed'])) {
            return response()->json(true);
        }

        return response()->json(false);
    }

    public function updateDocumentStatus(Request $request, $document_id)
    {
        $validator = Validator::make($request->all(), [
            'status' => ['required', 'in:approved,rejected'],
            'rejected_reason' => ['required_if:status,rejected']
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()], 400);
        }

        $document = Document::find($document_id);

        if (!$document) {
            return response()->json(['error' => 'Document not found'], 404);
        }

        // Update the document crm approval status
        $document->crm_approval_status = $request->status;
        $document->rejected_reason = $request->status === 'rejected' ? $request->rejected_reason : null;
        $document->save();

        $url = '';

        if ($request->status == 'rejected') {
            $url = env('CRM_URL') . '/documents/' . $document->uploadedDocument->slug;
        }

        // Send Notification email to contact person
        SendMail::dispatchAfterResponse($document->uploadedDocument->email, 'DocumentUpdated', [
            'user_name' => $document->uploadedDocument->pipeline->name,
            'document_id' => $document->id,
            'status' => $request->status,
            'url' => $url
        ]);

        // Log the activity
        ActivityHelper::logCrmActivity([
            'subject_type' => "Document Approval",
            'subject_id' => $document->id,
            'stage' => "Document Approval",
            'section' => 'Document Approval',
            'pipeline_id' => $document->pipeline_id,
            'user_id' => auth()->id(),
            'description' => "Document {$document->name} has been {$request->status} by " . auth()->user()->name,
            'properties' => $document->toArray(),
            'ip_address' => request()->ip(),
            'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            'url' => config('app.crm_url') . '/documents/' . $document->slug,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Document status updated successfully'], 200);
    }

    public function leadDocumentUpload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'pipeline_id' => 'required|exists:pipelines,id',
            'bank_id' => 'required|exists:banks,id',
            'files' => 'required|array',
            'files.*' => 'file|mimes:pdf|max:2048', // 2MB max size
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()], 400);
        }

        $pipeline = Pipeline::find($request->pipeline_id);

        if (!$pipeline) {
            return response()->json(['error' => 'Pipeline not found'], 404);
        }

        $selected_products = PipelineProduct::where('pipeline_id', $pipeline->id)->get();

        $documents = [];

        $required_documents = BankDocument::where('bank_id', $request->bank_id)
            ->whereNull('product_code_id')
            ->whereNull('product_type_id')
            ->get();

        foreach ($required_documents as $required_document) {
            array_push($documents, $required_document);
        }

        if ($selected_products->count() > 0) {
            foreach ($selected_products as $selected_product) {
                $required_document = BankDocument::where('bank_id', $request->bank_id)
                    ->where('product_type_id', $selected_product->product_type_id)
                    ->where('product_code_id', $selected_product->product_code_id)
                    ->first();
                array_push($documents, $required_document);
            }
        } else {
            $documents = BankDocument::where('bank_id', $request->bank_id)->get();
        }

        $documents = collect($documents)->unique()->filter(function ($value) { return !is_null($value); });

        $uploadDocument = UploadDocument::create([
            'slug' => Str::uuid(),
            'email' => $pipeline->email,
            'pipeline_id' => $pipeline->id,
            'documents' => json_encode($documents->pluck('name')),
        ]);

        $url = config('app.crm_url') . '/documents/' . $uploadDocument->slug;

        $pipeline->update([
            'bank_id' => $request->bank_id,
            'contact_send_email_id' => $pipeline->email,
        ]);

        ActivityHelper::logCrmActivity([
            'subject_type' => "Document",
            'subject_id' => $uploadDocument->id,
            'stage' => "Document Upload",
            'section' => "Document Upload",
            'pipeline_id' => $pipeline->id,
            'user_id' => auth()->id(),
            'description' => "Uploaded Documents for lead name: " . $pipeline->company,
            'properties' => $uploadDocument->toArray(),
            'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            'ip_address' => $request->ip(),
            'url' => $request->fullUrl(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $uploaded_documents = [];

        foreach ($request->file('files') as $file_name => $file) {
            $hash = Str::random(40);
            $extension = $file->getClientOriginalExtension();

            $path = pathinfo($file->storeAs('public/documents', $hash . '.' . $extension), PATHINFO_BASENAME);
            Document::create([
                'original_name' => $file->getClientOriginalName(),
                'path' => 'documents/' . $path,
                'pipeline_id' => $request->pipeline_id,
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
                'uuid' => $uploadDocument->slug,
                'document_name' => $file_name,
            ]);

            array_push($uploaded_documents, $file_name);
        }

        $previousStage = $pipeline->stage;
        $previousStageUpdatedAt = $pipeline->updated_at;

        $transitionPeriod = $previousStageUpdatedAt->diffInMinutes(now());

        PipelineStage::create([
            'pipeline_id' => $pipeline->id,
            'initial_stage' => $previousStage,
            'new_stage' => 'Opportunity',
            'period' => $transitionPeriod,
            'entered_at' => now(),
        ]);

        // Update Pipeline to Opportunity stage
        $pipeline->update([
            'stage' => 'Opportunity',
        ]);

        ActivityHelper::logAdminActivity([
            'subject_type' => "Lead Conversion",
            "stage" => $pipeline->stage,
            'section' => 'Pipeline Update',
            "pipeline_id" => $pipeline->id,
            'user_id' => auth()->id(),
            'description' =>  "Converted pipeline  $pipeline->company from stage Lead to Opprtunity.",
            'properties' => $pipeline,
            'ip_address' => request()->ip(),
            'url' => config('app.crm_url') . '/pipeline/leads/Leads',
            'device_info' => [
                'ip' => request()->ip(),
                'device_info' => request()->userAgent(),
            ],
        ]);

        // Send Notification email to contact person
        // Notify the crm user who owns the pipeline
        SendMail::dispatchAfterResponse(
            $pipeline->user->email,
            'DocumentUploadedSuccessfullyMail',
            [
                'company' => $pipeline->name,
                'documents' => $uploaded_documents,
            ]
        );

        SendMail::dispatchAfterResponse(
            $pipeline->email,
            'DocumentUploadedSuccessfullyMail',
            [
                'company' => $pipeline->name,
                'documents' => $uploaded_documents,
            ]
        );

        $required_documents = UploadDocument::where('slug', $uploadDocument->slug)->first();

        if ($required_documents) {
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

            if (count($not_uploaded_documents) > 0) {
                SendMail::dispatchAfterResponse(
                    $pipeline->email,
                    'DocumentsUploadMail',
                    [
                        'name' => $pipeline->name,
                        'url' => $url,
                        'documents' => $not_uploaded_documents,
                        'pipeline_id' => $pipeline->id
                    ]
                );
            }
        }

        return response()->json(['message' => 'Documents uploaded successfully'], 200);
    }

    public function pipelineByType($type)
    {
        $pipelines = Pipeline::where('stage', $type)->orderBy('company', 'ASC')->get();

        return response()->json($pipelines);
    }

    public function userPipelines(Request $request, $id)
    {
        $searchQuery = $request->query('q');
        $stage = $request->query('stage');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = Pipeline::with('user')->where('created_by', $id);

        if (!is_null($searchQuery)) {
            // Assuming 'searchQuery' applies to a specific field or set of fields
            $query->where(function ($query) use ($searchQuery) {
                $query->where('company', 'LIKE', '%' . $searchQuery . '%')
                    ->orWhere('name', 'LIKE', '%' . $searchQuery . '%');
            });
        }

        if (!is_null($stage)) {
            // Assuming 'searchQuery' applies to a specific field or set of fields
            $query->where('stage', 'like', '%' . $stage . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        $query->orderBy($sortBy, $orderBy);

        $pipelines = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $response = [
            'data' => LeadUIPipelineResource::collection($pipelines),
            'total' => $pipelines->total(),
            'currentPage' => $pipelines->currentPage(),
            'lastPage' => $pipelines->lastPage(),
        ];
        return response()->json($response);
    }

    public function getPipelineOwners(Request $request, $type)
    {
        $status = $request->query('status');

        $users = User::whereHas('pipelines', function ($query) use ($type, $status) {
                $query->when($type && $type != '' && $type != 'all', function ($query) use ($type) {
                    $query->where('stage', $type);
                })
                ->when($status && $status != '', function ($query) use ($status) {
                    $query->where('status', $status);
                });
            })
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                ];
            });

        return response()->json(['data' => $users], 200);
    }

    public function activeUsers($type)
    {
        $users = User::select('id', 'name', 'email')
            ->withCount('pipelines')
            ->where('is_active', true)
            ->when($type && $type != '', function ($query) use ($type) {
                $query->whereHas('roles', function ($query) use ($type) {
                    $query->whereHas('permissions', function ($query) use ($type) {
                        $query->where('name', 'View ' . $type);
                    });
                });
            })
            ->where('id', '!=', auth()->id())
            ->get()
            ->map(function ($user) {
                return [
                    'value' => $user->id,
                    'title' => $user->name. '(Email: ' . $user->email.', Pipelines: ' . $user->pipelines_count.')'
                ];
            });

        return response()->json(['data' => $users]);
    }

    public function reassign(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', 'exists:users,id'],
            'pipelines' => ['required', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json($validator->messages(), 400);
        }

        foreach ($request->pipelines as $pipeline_id) {
            $pipeline = Pipeline::find($pipeline_id);

            if ($pipeline->can_edit && $pipeline->created_by != $request->user_id) {
                $current_owner = User::find($pipeline->created_by);

                $pipeline->update([
                    'created_by' => $request->user_id
                ]);

                ActivityHelper::logCrmActivity([
                    'subject_type' => "Updated Pipeline",
                    "stage" => "Pipeline",
                    "section" => 'Pipeline Owner Change',
                    "pipeline_id" => $pipeline->id,
                    'user_id' => auth()->id(),
                    'description' => auth()->user()->name . " changed the owner of the pipeline " . $pipeline->name . " from ". $current_owner->name ." to " .User::find($request->user_id)->name,
                    'properties' => $pipeline,
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                ]);

                SendMail::dispatchAfterResponse(User::find($request->user_id)->email, 'PipelineReassigned', ['pipeline_id' => $pipeline->id]);
                SendMail::dispatchAfterResponse($current_owner->email, 'PipelineReassigned', ['pipeline_id' => $pipeline->id]);
            }
        }

        return response()->json(['message' => 'Reassignment was successful']);
    }
}
