<?php

namespace App\Http\Controllers;

use App\Imports\CitiesImport;
use App\Models\Bank;
use App\Models\City;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class CityController extends Controller
{
    public function importCities()
    {
        $file = resource_path('excel/worldcities.xlsx');

        Excel::import(new CitiesImport, $file);

        return response()->json("Upload successful");
    }
    public function getCountries()
    {
        return response()->json(Country::whereHas('cities')->get(), 200);
    }
    public function getCounties($country)
    {
        $country = Country::whereName($country)->first();

        return response()->json(City::whereCountryId($country->id)->pluck('name'));
    }
    public function getCountryCities()
    {
        return response()->json(Bank::select('id', 'name')->withCount('requiredDocuments')->get());
    }

    public function index(Request $request): JsonResponse
    {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'asc');
        $status = $request->query('status');

        $query = City::query();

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

        $cities = $query->with('country')  // Eager load the country
                        ->orderBy($sortBy, $orderBy)
                        ->paginate($itemsPerPage, ['*'], 'page', $page);

        $cities->getCollection()->transform(function ($city) {
            if ($city->pending_action === 'activate' || $city->pending_action === 'deactivate') {
                $city->status = 'waiting_checker_approval';
            }

            $city->country_name = $city->country ? $city->country->name : null;
            return $city;
        });

        return response()->json($cities);
    }


    public function getActiveCities(): JsonResponse
    {
        $activeCities = City::where('status', 'active')->get();

        return response()->json([
            'success' => true,
            'data' => $activeCities
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'country_id' => 'required|exists:countries,id'
        ]);

        $existingCity = City::where('name', $validatedData['name'])
                            ->where('country_id', $validatedData['country_id'])
                            ->first();
        if ($existingCity) {
            return response()->json(['error' => 'City with this name already exists in the selected country.'], 400);
        }

        // $validatedData['pending_action'] = 'City Created - Waiting Checker Approval';
        // $validatedData['status'] = 'waiting_checker_approval';

        $city = City::create($validatedData);

        return response()->json($city, 201);
    }

    public function approveCity(Request $request): JsonResponse
    {
        $request->validate([
            'city_id' => 'required|exists:cities,id',
        ]);

        try {
            $city = City::findOrFail($request->city_id);

            $city->status = 'active';
            $city->pending_action = null;
            $city->save();

            return response()->json(['message' => 'City approved successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function rejectCity(Request $request): JsonResponse
    {
        $request->validate([
            'city_id' => 'required|exists:cities,id',
        ]);

        try {
            $city = City::findOrFail($request->city_id);

            $city->status = 'inactive';
            $city->pending_action = null;
            $city->save();

            return response()->json(['message' => 'City rejected successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function initiateActivate(Request $request): JsonResponse
    {
        $request->validate([
            'city_id' => 'required|exists:cities,id',
        ]);

        try {
            $city = City::findOrFail($request->city_id);

            if ($city->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this city'], 403);
            }

            $city->pending_action = 'activate';
            $city->save();

            return response()->json(['message' => 'Activation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function initiateDeactivate(Request $request): JsonResponse
    {
        $request->validate([
            'city_id' => 'required|exists:cities,id',
        ]);

        try {
            $city = City::findOrFail($request->city_id);

            if ($city->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this city'], 403);
            }

            $city->pending_action = 'deactivate';
            $city->save();

            return response()->json(['message' => 'Deactivation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function show(City $city): JsonResponse
    {
        return response()->json($city);
    }

    public function update(Request $request, City $city): JsonResponse
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'country_id' => 'required|exists:countries,id',
            'region' => 'nullable|string',
            'subregion' => 'nullable|string',
        ]);

        $city->update($validatedData);

        return response()->json($city);
    }

    public function destroy(City $city): JsonResponse
    {
        $cityData = $city->toArray();

        $city->delete();

        return response()->json([
            'message' => 'City deleted successfully.',
            'data' => $cityData
        ], 200);
    }
}
