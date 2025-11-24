<?php

namespace App\Http\Controllers;

use App\Exports\SourceAnalysisExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class SourceAnalysisController extends Controller
{
    public function sourceAnalysisChannel(Request $request)
    {
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $queryResult = DB::table('pipelines')
            ->select([
                'source',
                DB::raw('count(case when stage = "Contact" then 1 end) as contact_count'),
                DB::raw('count(case when stage = "Lead" then 1 end) as lead_count'),
                DB::raw('count(case when stage = "Opportunity" then 1 end) as opportunity_count'),
                DB::raw('count(case when stage = "Cold" then 1 end) as cold_count'),
                DB::raw('count(case when stage = "Reject" then 1 end) as reject_count'),
            ])
            ->when(auth()->check() && auth()->user()->module === 'CRM', function ($query) {
                $query->where('created_by', auth()->id());
            })
            ->groupBy('source')
            ->paginate($itemsPerPage);

        $response = [
            'data' => $queryResult->items(), // If you have a Resource for formatting, use it here
            'total' => $queryResult->total(),
            'currentPage' => $queryResult->currentPage(),
            'lastPage' => $queryResult->lastPage(),
            'perPage' => $queryResult->perPage(),
            'from' => $queryResult->firstItem(),
            'to' => $queryResult->lastItem(),
        ];

        return response()->json($response);
    }

    public function sourceAnalysisDashboardChannel()
    {
        $queryResult = DB::table('pipelines')
            ->select([
                'source',
                DB::raw('count(*) as count'),
            ])
            ->groupBy('source')
            ->get();
        $response = ['data' => $queryResult];
        return response()->json($response);
    }

    public function sourceAnalysisChannelExport(Request $request)
    {
        $date = now()->format('Y-m-d');

        Excel::store(new SourceAnalysisExport, 'Source_Analysis_' .$date.'.xlsx', 'exports');

        return Storage::disk('exports')->download('Source_Analysis_' .$date.'.xlsx');
    }
}
