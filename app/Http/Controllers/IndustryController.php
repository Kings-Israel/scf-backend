<?php

namespace App\Http\Controllers;

use App\Models\Industry;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class IndustryController extends Controller
{

    public function index(Request $request)
    {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'asc');
        $status = $request->query('status');

        // Get the current user ID
        $currentUserId = Auth::id();

        // Base query for industries
        $query = Industry::query();

        // Apply search filter
        if ($searchQuery) {
            $query->where('name', 'like', "%{$searchQuery}%");
        }

        // Status filtering
        if ($status) {
            if ($status === 'waiting_checker_approval') {
                $query->whereIn('pending_action', ['activate', 'deactivate']);
            } else {
                $query->where('status', $status);
            }
        }

        // Apply sorting and pagination
        $industries = $query->orderBy($sortBy, $orderBy)
                            ->paginate($itemsPerPage, ['*'], 'page', $page);

        // Transform the collection
        $industries->getCollection()->transform(function ($industry) use ($currentUserId) {
            $industry->checker_status = ($industry->created_by !== $currentUserId);

            if ($industry->pending_action === 'activate' || $industry->pending_action === 'deactivate') {
                $industry->status = 'waiting_checker_approval';
            }

            return $industry;
        });

        return response()->json($industries);
    }


    public function getActiveIndustries(): JsonResponse
    {
        $activeIndustries = Industry::where('status', 'active')->get();

        return response()->json([
            'success' => true,
            'data' => $activeIndustries
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $existingIndustry = Industry::where('name', $validatedData['name'])->first();
        if ($existingIndustry) {
            return response()->json(['error' => 'Industry with this name already exists.'], 400);
        }

        $validatedData['pending_action'] = 'Industry Created - Waiting Checker Approval';
        $validatedData['status'] = 'waiting_checker_approval';
        $validatedData['created_by'] = Auth::id();

        $industry = Industry::create($validatedData);

        return response()->json($industry, 201);
    }



    public function ApproveIndustry(Request $request)
    {
        $request->validate([
            'industry_id' => 'required|exists:industries,id',
        ]);

        try {
            $industry = Industry::findOrFail($request->industry_id);

            if ($industry->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot approve an industry that you created'], 403);
            }

            $industry->status = 'active';
            $industry->pending_action = null;
            $industry->created_by = null;
            $industry->save();

            return response()->json(['message' => 'Industry approved successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function RejectIndustry(Request $request)
    {
        $request->validate([
            'industry_id' => 'required|exists:industries,id',
        ]);

        try {
            $industry = Industry::findOrFail($request->industry_id);

            if ($industry->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot reject an industry that you created'], 403);
            }

            $industry->status = 'inactive';
            $industry->pending_action = null;
            $industry->created_by = null;
            $industry->save();

            return response()->json(['message' => 'Industry rejected successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage() ?: 'Something went wrong'], 500);
        }
    }

    public function initiateActivate(Request $request)
    {
        $request->validate([
            'industry_id' => 'required|exists:industries,id',
        ]);

        try {
            $industry = Industry::findOrFail($request->industry_id);

            if ($industry->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this industry'], 403);
            }

            $industry->pending_action = 'activate';
            $industry->created_by = Auth::id();
            $industry->save();

            return response()->json(['message' => 'Activation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function initiateDeactivate(Request $request)
    {
        $request->validate([
            'industry_id' => 'required|exists:industries,id',
        ]);

        try {
            $industry = Industry::findOrFail($request->industry_id);

            if ($industry->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this industry'], 403);
            }

            $industry->pending_action = 'deactivate';
            $industry->created_by = Auth::id();
            $industry->save();

            return response()->json(['message' => 'Deactivation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }





    public function show(Industry $industry): JsonResponse
    {
        return response()->json($industry);
    }

    public function update(Request $request, Industry $industry): JsonResponse
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $industry->update($validatedData);

        return response()->json($industry);
    }

    public function destroy(Industry $industry): JsonResponse
    {
        $industryData = $industry->toArray();

        $industry->delete();

        return response()->json([
            'message' => 'Industry deleted successfully.',
            'data' => $industryData
        ], 200);
    }

    public function activate(Industry $industry): JsonResponse
    {
        // Check if there is a pending action
        if (!$industry->pending_action) {
            return response()->json(['message' => 'There is no pending action for this industry'], 403);
        }

        // Check if the current user initiated the action
        if ($industry->pending_by === Auth::id()) {
            return response()->json(['message' => 'You cannot approve an action you initiated'], 403);
        }

        // If the pending action is 'activate'
        if ($industry->pending_action === 'activate') {
            $industry->update([
                'status' => 'active',
                'pending_action' => null,
                'pending_by' => null,
            ]);
        }

        return response()->json($industry);
    }

    public function deactivate(Industry $industry): JsonResponse
    {
        // Check if there is a pending action
        if (!$industry->pending_action) {
            return response()->json(['message' => 'There is no pending action for this industry'], 403);
        }

        // Check if the current user initiated the action
        if ($industry->pending_by === Auth::id()) {
            return response()->json(['message' => 'You cannot approve an action you initiated'], 403);
        }

        // If the pending action is 'deactivate'
        if ($industry->pending_action === 'deactivate') {
            $industry->update([
                'status' => 'inactive',
                'pending_action' => null,
                'pending_by' => null,
            ]);
        }

        return response()->json($industry);
    }

}
