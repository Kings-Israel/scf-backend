<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Program;
use App\Models\Bank;

class ReportController extends Controller
{
    public function TaskActivities(Request $request)
    {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'type_of_activity');
        $orderBy = $request->query('orderBy', 'asc');

        $data = [
        ];

        if (!is_null($searchQuery)) {
            $filteredData = array_filter($data, function ($item) use ($searchQuery) {
                return strpos($item['type_of_activity'], $searchQuery) !== false;
            });
        } else {
            $filteredData = $data;
        }

        // Sort the data
        if ($orderBy === 'asc') {
            usort($filteredData, function ($a, $b) use ($sortBy) {
                return strcmp($a[$sortBy], $b[$sortBy]);
            });
        } else {
            usort($filteredData, function ($a, $b) use ($sortBy) {
                return strcmp($b[$sortBy], $a[$sortBy]);
            });
        }

        // Paginate the data
        $total = count($filteredData);
        $start = ($page - 1) * $itemsPerPage;
        $slicedData = array_slice($filteredData, $start, $itemsPerPage);

        $response = [
            'data' => $slicedData,
            'total' => $total,
            'currentPage' => $page,
            'lastPage' => ceil($total / $itemsPerPage),
        ];

        return response()->json($response);
    }

    public function CustomerFeedback(Request $request)
    {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'company');
        $orderBy = $request->query('orderBy', 'asc');

        $data = [

        ];

        if (!is_null($searchQuery)) {
            $filteredData = array_filter($data, function ($item) use ($searchQuery) {
                return strpos($item['company'], $searchQuery) !== false;
            });
        } else {
            $filteredData = $data;
        }

        // Sort the data
        if ($orderBy === 'asc') {
            usort($filteredData, function ($a, $b) use ($sortBy) {
                return strcmp($a[$sortBy], $b[$sortBy]);
            });
        } else {
            usort($filteredData, function ($a, $b) use ($sortBy) {
                return strcmp($b[$sortBy], $a[$sortBy]);
            });
        }

        // Paginate the data
        $total = count($filteredData);
        $start = ($page - 1) * $itemsPerPage;
        $slicedData = array_slice($filteredData, $start, $itemsPerPage);

        $response = [
            'data' => $slicedData,
            'total' => $total,
            'currentPage' => $page,
            'lastPage' => ceil($total / $itemsPerPage),
        ];

        return response()->json($response);
    }

    public function ConversionRateAnalysis(Request $request)
    {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'expense_value');
        $orderBy = $request->query('orderBy', 'asc');

        $data = [
        ];

        if (!is_null($searchQuery)) {
            $filteredData = array_filter($data, function ($item) use ($searchQuery) {
                return strpos($item['expense_value'], $searchQuery) !== false;
            });
        } else {
            $filteredData = $data;
        }

        // Sort the data
        if ($orderBy === 'asc') {
            usort($filteredData, function ($a, $b) use ($sortBy) {
                return strcmp($a[$sortBy], $b[$sortBy]);
            });
        } else {
            usort($filteredData, function ($a, $b) use ($sortBy) {
                return strcmp($b[$sortBy], $a[$sortBy]);
            });
        }

        // Paginate the data
        $total = count($filteredData);
        $start = ($page - 1) * $itemsPerPage;
        $slicedData = array_slice($filteredData, $start, $itemsPerPage);

        $response = [
            'data' => $slicedData,
            'total' => $total,
            'currentPage' => $page,
            'lastPage' => ceil($total / $itemsPerPage),
        ];

        return response()->json($response);
    }

    public function TargetPerformance(Request $request)
    {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'type');
        $orderBy = $request->query('orderBy', 'asc');

        $data = [
        ];

        if (!is_null($searchQuery)) {
            $filteredData = array_filter($data, function ($item) use ($searchQuery) {
                return strpos($item['type_of_activity'], $searchQuery) !== false;
            });
        } else {
            $filteredData = $data;
        }

        // Sort the data
        if ($orderBy === 'asc') {
            usort($filteredData, function ($a, $b) use ($sortBy) {
                return strcmp($a[$sortBy], $b[$sortBy]);
            });
        } else {
            usort($filteredData, function ($a, $b) use ($sortBy) {
                return strcmp($b[$sortBy], $a[$sortBy]);
            });
        }

        // Paginate the data
        $total = count($filteredData);
        $start = ($page - 1) * $itemsPerPage;
        $slicedData = array_slice($filteredData, $start, $itemsPerPage);

        $response = [
            'data' => $slicedData,
            'total' => $total,
            'currentPage' => $page,
            'lastPage' => ceil($total / $itemsPerPage),
        ];

        return response()->json($response);
    }

    public function anchorReports(Request $request)
    {
        $per_page = $request->query('per_page');
        $anchor = $request->query('anchor');

        $programs = Program::with('programType', 'programCode', 'anchor', 'bank')
                    ->when($anchor && $anchor != '', function ($query) use ($anchor) {
                    $query->whereHas('anchor', function ($query) use ($anchor) {
                        $query->where('name', 'LIKE', '%'.$anchor.'%');
                    });
                    })
                    ->whereHas('programType', function ($query) {
                    $query->where('name', 'Dealer Financing');
                    })
                    ->orderBy('created_at', 'DESC')
                    ->paginate($per_page);

        foreach ($programs as $program) {
            $program['dealers'] = $program->getDealers()->count();
            $program['active_dealers'] = $program->getActiveDealers()->count();
            $program['passive_dealers'] = $program->getPassiveDealers()->count();
            $program['active_dealers_percent'] = $program->getDealers()->count() ? ($program->getActiveDealers()->count() / $program->getDealers()->count()) * 100 : 0;
        }

        return $programs;
    }

    public function vendorReports(Request $request)
    {
        $per_page = $request->query('per_page');
        $anchor = $request->query('anchor');

        $programs = Program::with('programType', 'programCode', 'anchor')
                    ->when($anchor && $anchor != '', function ($query) use ($anchor) {
                    $query->whereHas('anchor', function ($query) use ($anchor) {
                        $query->where('name', 'LIKE', '%'.$anchor.'%');
                    });
                    })
                    ->whereHas('programType', function ($query) {
                    $query->where('name', 'Vendor Financing');
                    })
                    ->orderBy('created_at', 'DESC')
                    ->paginate($per_page);

        foreach ($programs as $program) {
            $program['dealers'] = $program->getDealers()->count();
            $program['active_dealers'] = $program->getActiveDealers()->count();
            $program['passive_dealers'] = $program->getPassiveDealers()->count();
            $program['active_dealers_percent'] = $program->getDealers()->count() ? ($program->getActiveDealers()->count() / $program->getDealers()->count()) * 100 : 0;
        }

        return $programs;
    }
}
