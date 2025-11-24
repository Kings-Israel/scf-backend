<?php

namespace App\Http\Controllers;
use App\Models\Industries;
use App\Models\Locations;

use Illuminate\Http\Request;

class IndustriesController extends Controller
{
    public function getIndustries(Request $request){
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $industries = Industries::paginate($itemsPerPage, ['*'], 'page', $page);
        return $industries;
    }

    public function storeIndustries(Request $request){
        $request->validate(
            [
                'name' =>'required',
            ]
        );

        $industry = new Industries;
        $industry->name = $request->name;
        $industry->status = $request->status ?? 'active';
        $industry->save();

        if ($industry) {
            return response()->json(['message' => 'Industry added successfully'], 201);
        }
    }

    public function getLocations(Request $request){
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $locations = Locations::paginate($itemsPerPage, ['*'], 'page', $page);
        return $locations;
    }

    public function storeLocations(Request $request){
        $request->validate(
            [
                'name' =>'required',
            ]
        );

        $location = new Locations;
        $location->name = $request->name;
        $location->status = $request->status ?? 'active';
        $location->save();

        if ($location) {
            return response()->json(['message' => 'Location added successfully'], 201);
        }
    }
}
