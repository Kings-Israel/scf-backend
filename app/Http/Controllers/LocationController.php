<?php

namespace App\Http\Controllers;

use App\Models\Locations;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class LocationController extends Controller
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

        // Base query for locations
        $query = Locations::query();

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
        $locations = $query->orderBy($sortBy, $orderBy)
                            ->paginate($itemsPerPage, ['*'], 'page', $page);

        // Transform the collection
        $locations->getCollection()->transform(function ($location) use ($currentUserId) {
            $location->checker_status = ($location->created_by !== $currentUserId);

            if ($location->pending_action === 'activate' || $location->pending_action === 'deactivate') {
                $location->status = 'waiting_checker_approval';
            }

            return $location;
        });

        return response()->json($locations);
    }


    public function getActiveLocations(): JsonResponse
    {
        $activeLocations = Locations::where('status', 'active')->get();

        return response()->json([
            'success' => true,
            'data' => $activeLocations
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $existingLocation = Locations::where('name', $validatedData['name'])->first();
        if ($existingLocation) {
            return response()->json(['error' => 'Location with this name already exists.'], 400);
        }

        $validatedData['pending_action'] = 'Location Created - Waiting Checker Approval';
        $validatedData['status'] = 'waiting_checker_approval';
        $validatedData['created_by'] = Auth::id();

        $location = Locations::create($validatedData);

        return response()->json($location, 201);
    }



    public function ApproveLocation(Request $request)
    {
        $request->validate([
            'location_id' => 'required|exists:locations,id',
        ]);

        try {
            $location = Locations::findOrFail($request->location_id);

            if ($location->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot approve a location that you created'], 403);
            }

            $location->status = 'active';
            $location->pending_action = null;
            $location->created_by = null;
            $location->save();

            return response()->json(['message' => 'Location approved successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function RejectLocation(Request $request)
    {
        $request->validate([
            'location_id' => 'required|exists:locations,id',
        ]);

        try {
            $location = Locations::findOrFail($request->location_id);

            if ($location->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot reject a location that you created'], 403);
            }

            $location->status = 'inactive';
            $location->pending_action = null;
            $location->created_by = null;
            $location->save();

            return response()->json(['message' => 'Location rejected successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage() ?: 'Something went wrong'], 500);
        }
    }

    public function initiateActivate(Request $request)
    {
        $request->validate([
            'location_id' => 'required|exists:locations,id',
        ]);

        try {
            $location = Locations::findOrFail($request->location_id);

            if ($location->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this location'], 403);
            }

            $location->pending_action = 'activate';
            $location->created_by = Auth::id();
            $location->save();

            return response()->json(['message' => 'Activation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function initiateDeactivate(Request $request)
    {
        $request->validate([
            'location_id' => 'required|exists:locations,id',
        ]);

        try {
            $location = Locations::findOrFail($request->location_id);

            if ($location->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this location'], 403);
            }

            $location->pending_action = 'deactivate';
            $location->created_by = Auth::id();
            $location->save();

            return response()->json(['message' => 'Deactivation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }





    public function show(Location $location): JsonResponse
    {
        return response()->json($location);
    }

    public function update(Request $request, Locations $location): JsonResponse
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $location->update($validatedData);

        return response()->json($location);
    }

    public function destroy(Location $location): JsonResponse
    {
        $locationData = $location->toArray();

        $location->delete();

        return response()->json([
            'message' => 'Location deleted successfully.',
            'data' => $locationData
        ], 200);
    }

    public function activate(Location $location): JsonResponse
    {
        // Check if there is a pending action
        if (!$location->pending_action) {
            return response()->json(['message' => 'There is no pending action for this location'], 403);
        }

        // Check if the current user initiated the action
        if ($location->pending_by === Auth::id()) {
            return response()->json(['message' => 'You cannot approve an action you initiated'], 403);
        }

        // If the pending action is 'activate'
        if ($location->pending_action === 'activate') {
            $location->update([
                'status' => 'active',
                'pending_action' => null,
                'pending_by' => null,
            ]);
        }

        return response()->json($location);
    }

    public function deactivate(Location $location): JsonResponse
    {
        // Check if there is a pending action
        if (!$location->pending_action) {
            return response()->json(['message' => 'There is no pending action for this location'], 403);
        }

        // Check if the current user initiated the action
        if ($location->pending_by === Auth::id()) {
            return response()->json(['message' => 'You cannot approve an action you initiated'], 403);
        }

        // If the pending action is 'deactivate'
        if ($location->pending_action === 'deactivate') {
            $location->update([
                'status' => 'inactive',
                'pending_action' => null,
                'pending_by' => null,
            ]);
        }

        return response()->json($location);
    }

}
