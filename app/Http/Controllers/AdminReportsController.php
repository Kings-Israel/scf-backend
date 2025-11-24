<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\DashboardInvoiceRequestResource;
use App\Http\Resources\CompanyResource;
use Carbon\Carbon;
use App\Models\Invoice;
use Illuminate\Http\Request;
use App\Models\Bank;
use App\Models\Program;
use App\Models\Pipeline;
use App\Models\ProgramRole;
use App\Models\ProgramCompanyRole;
use App\Models\Company;

class AdminReportsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    // public function index(Request $request)
    // {
    //     $with = ['programType', 'discountDetails', 'programCode', 'fees', 'anchorDetails', 'bankUserDetails', 'bankDetails'];

    //     // $startOfMonth = Carbon::now()->startOfMonth();
    //     // $endOfMonth = Carbon::now()->endOfMonth();

    //     $currentDate = Carbon::now();

    //     $startDate = $currentDate->copy()->subMonths(2)->startOfMonth();
    //     $endDate = $currentDate->copy()->endOfMonth();

    //     $programs = Program::with('programType', 'discountDetails', 'programCode', 'fees', 'anchorDetails', 'bankUserDetails', 'bankDetails')->whereBetween('created_at', [$startDate, $endDate])->get();

    //     $programs = $programs->map(function ($program) {
    //         $program->anchorCount = $program->getAnchor()->count();
    //         $program->vendorsCount = $program->getVendors()->count();
    //         $program->buyersCount = $program->getBuyers()->count();
    //         $program->dealersCount = $program->getDealers()->count();
    //         $program->feesCount = $program->fees()->count();

    //         return $program;
    //     });


    //     $totalAnchorCount = $programs->sum('anchorCount');

    //     $anchorCount = $programs->sum('anchorCount');
    //     $vendorCount = $programs->sum('vendorsCount');
    //     $buyerCount = $programs->sum('buyersCount');
    //     $dealerCount = $programs->sum('dealersCount');
    //     $feesCount = $programs->sum('feesCount');
    //     $leadsCount = Pipeline::select(
    //         'stage',
    //         DB::raw('count(*) as count'),
    //     )->whereIn('stage', ['Lead'])
    //         ->groupBy('stage')->get();
    //     $data = [
    //         'totalAnchorCount' => $totalAnchorCount,
    //         'anchorCount' => $anchorCount,
    //         'vendorCount' => $vendorCount,
    //         'buyerCount' => $buyerCount,
    //         'dealerCount' => $dealerCount,
    //         'feesCount' => $feesCount,
    //         'leadsCount' => $leadsCount[0]->count,
    //     ];

    //     // if (request()->wantsJson()) {
    //     // TODO --check this
    //       return response()->json(['data' => $data]);
    //     // }
    // }

    public function index(Request $request)
    {
        $with = [
            'programType', 'discountDetails', 'programCode', 'fees',
            'anchorDetails', 'bankUserDetails', 'bankDetails',
        ];

        $currentDate = Carbon::now();
        $startDate = $currentDate->copy()->subMonths(2)->startOfMonth();
        $endDate = $currentDate->copy()->endOfMonth();

        $programs = Program::with($with)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();
        $programsBuyers = [];
        $programsDealers = [];

        $programs = $programs->map(function ($program) {
            $anchor = $program->getAnchor();
            $program->anchorCount = $anchor ? 1 : 0;
            $program->vendorsCount = $program->getVendors()->count();
            $program->dealersCount = $program->getDealers()->count();
            $program->dealersData = $program->getDealers();
            $program->feesCount = $program->fees()->count();

            return $program;
        });

        $totalAnchorCount = $programs->sum('anchorCount');
        $vendorCount = $this->countBDVD('vendor');
        $buyerCount = $this->countBDVD('buyer');
        $dealerCount = $this->countBDVD('dealer');
        $feesCount = $programs->sum('feesCount');

        $leadsCount = Pipeline::whereIn('stage', ['Lead'])
            ->groupBy('stage')
            ->select(DB::raw('count(*) as count'))
            ->get()
            ->first()->count ?? 0;

        $data = [
            'totalAnchorCount' => $totalAnchorCount,
            'anchorCount' => $totalAnchorCount,
            'vendorCount' => $vendorCount,
            'buyerCount' => $buyerCount,
            'dealerCount' => $dealerCount,
            'feesCount' => $feesCount,
            'leadsCount' => $leadsCount,
            'buyers' => $programsBuyers,
            'dealers' => $programsDealers,
        ];

        return response()->json(['data' => $data]);
    }

    public function buyersDealers(Request $request, $role) {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $selectedBank = $request->query('bank');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'asc');

        if ($role == 'buyers') {
            $role = 'buyer';
        }else if ($role == 'dealers') {
            $role = 'dealer';
        }else if ($role == 'vendors') {
            $role ='vendor';
        }
        $vendor_role = ProgramRole::where('name', $role)->first();
        $vendors_ids = ProgramCompanyRole::where('role_id', $vendor_role->id)->get()->pluck('company_id');

        $query = Company::query();

        if (!is_null($searchQuery)) {
            $query->where('name', 'like', '%' . $searchQuery . '%')
                  ->orWhere('business_identification_number', 'like', '%' . $searchQuery . '%')
                  ->orWhere('unique_identification_number', 'like', '%' . $searchQuery . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        if (!is_null($selectedBank)) {
            $query->where('bank_id', $selectedBank);
        }

        $query->whereIn('id', $vendors_ids)->orderBy($sortBy, $orderBy);

        $buyers = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $data = [
            'data' => CompanyResource::collection($buyers),
            'total' => $buyers->total(),
            'currentPage' => $buyers->currentPage(),
            'lastPage' => $buyers->lastPage(),
        ];
        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }

    private function countBDVD($role){
        $vendor_role = ProgramRole::where('name', $role)->first();
        $vendors_ids = ProgramCompanyRole::where('role_id', $vendor_role->id)->get()->pluck('company_id');
        $count = Company::whereIn('id', $vendors_ids)->count();

        return $count;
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
    public function store(StoreInvoiceRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Invoice $invoice)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Invoice $invoice)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateInvoiceRequest $request, Invoice $invoice)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Invoice $invoice)
    {
        //
    }
}
