<?php

namespace App\Http\Controllers;

use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class CountryController extends Controller
{
    public function index(Request $request)
    {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage');
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'asc');
        $status = $request->query('status');

        $currentUserId = Auth::id();

        $query = Country::query();

        if ($itemsPerPage) {
            if ($searchQuery) {
                $query->where('name', 'like', "%{$searchQuery}%");
            }

            if ($status) {
                if ($status === 'waiting_checker_approval') {
                    $query->whereIn('pending_action', ['activate', 'deactivate']);
                } else {
                    $query->where('status', $status);
                }
            }

            $countries = $query->orderBy($sortBy, $orderBy)
                                ->paginate($itemsPerPage, ['*'], 'page', $page);

            $countries->getCollection()->transform(function ($country) use ($currentUserId) {
                $country->checker_status = ($country->created_by !== $currentUserId);

                if ($country->pending_action === 'activate' || $country->pending_action === 'deactivate') {
                    $country->status = 'waiting_checker_approval';
                }

                return $country;
            });
        } else {
            $countries = $query->get();
        }

        return response()->json($countries);
    }

    public function getActiveCountries(): JsonResponse
    {
        $activeCountries = Country::where('status', 'active')->get();

        return response()->json([
            'success' => true,
            'data' => $activeCountries
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'iso2' => 'required|max:255',
        ]);

        $existingCountry = Country::where('name', $validatedData['name'])->first();
        if ($existingCountry) {
            return response()->json(['error' => 'Country with this name already exists.'], 400);
        }

        // $validatedData['pending_action'] = 'Country Created - Waiting Checker Approval';
        // $validatedData['status'] = 'waiting_checker_approval';
        // $validatedData['created_by'] = Auth::id();

        $country = Country::create($validatedData);

        return response()->json($country, 201);
    }

    public function approveCountry(Request $request)
    {
        $request->validate([
            'country_id' => 'required|exists:countries,id',
        ]);

        try {
            $country = Country::findOrFail($request->country_id);

            if ($country->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot approve a country that you created'], 403);
            }

            $country->status = 'active';
            $country->pending_action = null;
            $country->created_by = null;
            $country->save();

            return response()->json(['message' => 'Country approved successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function rejectCountry(Request $request)
    {
        $request->validate([
            'country_id' => 'required|exists:countries,id',
        ]);

        try {
            $country = Country::findOrFail($request->country_id);

            if ($country->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot reject a country that you created'], 403);
            }

            $country->status = 'inactive';
            $country->pending_action = null;
            $country->created_by = null;
            $country->save();

            return response()->json(['message' => 'Country rejected successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage() ?: 'Something went wrong'], 500);
        }
    }

    public function initiateActivate(Request $request)
    {
        $request->validate([
            'country_id' => 'required|exists:countries,id',
        ]);

        try {
            $country = Country::findOrFail($request->country_id);

            if ($country->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this country'], 403);
            }

            $country->pending_action = 'activate';
            $country->created_by = Auth::id();
            $country->save();

            return response()->json(['message' => 'Activation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function initiateDeactivate(Request $request)
    {
        $request->validate([
            'country_id' => 'required|exists:countries,id',
        ]);

        try {
            $country = Country::findOrFail($request->country_id);

            if ($country->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this country'], 403);
            }

            $country->pending_action = 'deactivate';
            $country->created_by = Auth::id();
            $country->save();

            return response()->json(['message' => 'Deactivation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function show(Country $country): JsonResponse
    {
        return response()->json($country);
    }

    public function update(Request $request, Country $country): JsonResponse
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'iso2' => 'required|max:255',
        ]);

        $country->update($validatedData);

        return response()->json($country);
    }

    public function destroy(Country $country): JsonResponse
    {
        $countryData = $country->toArray();

        $country->delete();

        return response()->json([
            'message' => 'Country deleted successfully.',
            'data' => $countryData
        ], 200);
    }

    public function activate(Country $country): JsonResponse
    {
        if (!$country->pending_action) {
            return response()->json(['message' => 'There is no pending action for this country'], 403);
        }

        if ($country->pending_by === Auth::id()) {
            return response()->json(['message' => 'You cannot approve an action you initiated'], 403);
        }

        if ($country->pending_action === 'activate') {
            $country->update([
                'status' => 'active',
                'pending_action' => null,
                'pending_by' => null,
            ]);
        }

        return response()->json($country);
    }

    public function deactivate(Country $country): JsonResponse
    {
        if (!$country->pending_action) {
            return response()->json(['message' => 'There is no pending action for this country'], 403);
        }

        if ($country->pending_by === Auth::id()) {
            return response()->json(['message' => 'You cannot approve an action you initiated'], 403);
        }

        if ($country->pending_action === 'deactivate') {
            $country->update([
                'status' => 'inactive',
                'pending_action' => null,
                'pending_by' => null,
            ]);
        }

        return response()->json($country);
    }
}
