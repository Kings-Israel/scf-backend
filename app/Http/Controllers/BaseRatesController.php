<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BaseRates;
use App\Models\BankBaseRates;
use Illuminate\Support\Facades\Auth;

class BaseRatesController extends Controller
{
    public function storeRates(Request $request){
        $request->validate(
            [
                'rate_code' =>'required',
                'rate' =>'required',
                'future_rate' =>'required',
                'effective_date' =>'required'
            ]
        );

        if (!Auth::check()) {
            return response()->json(['message' => 'User is not authenticated'], 401);
        }

        try {
            $taxes = BaseRates::create([
                'rate_code' => $request->rate_code,
                'rate' => $request->rate,
                'future_rate' => $request->future_rate,
                'effective_date' => $request->effective_date,
                'pending_action' => 'Base Rate Created - Waiting Checker Approval',
                'status' => 'waiting_checker_approval',
                'created_by' => Auth::id(),
            ]);
            return response()->json(['message' => 'Rate added successfully'], 201);
        } catch (\Throwable $th) {
            return $th;
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function storeBankRates(Request $request){
        $request->validate(
            [
                'rate_code' =>'required',
                'rate' =>'required',
                'future_rate' =>'required',
                'effective_date' =>'required'
            ]
        );

        try {
            BankBaseRates::create([
                'bank_id' => $request->input('bank_id'),
                'name' => $request->rate_code,
                'rate' => $request->rate,
                'future_rate' => $request->future_rate,
                'effective_date' => $request->effective_date,
                'status' => $request->status ?? 'active',
            ]);
            return response()->json(['message' => 'Rate added successfully'], 201);
        } catch (\Throwable $th) {
            return $th;
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function getRates(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage');
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'asc');

        $query = BaseRates::query();

        if ($searchQuery) {
            $query->where('rate_code', 'like', '%' . $searchQuery . '%');
        }

        if ($selectedStatus) {
            $query->where('status', $selectedStatus);
        }

        $query->orderBy($sortBy, $orderBy);

        if ($itemsPerPage) {
            $rates = $query->paginate($itemsPerPage, ['*'], 'page', $page);

            $currentUserId = Auth::id();

            $rates->getCollection()->transform(function ($rate) use ($currentUserId) {
                $rate->checker_status = ($rate->created_by !== $currentUserId);

                if ($rate->pending_action === 'activate' || $rate->pending_action === 'deactivate') {
                    $rate->status = 'waiting_checker_approval';
                }

                return $rate;
            });
        } else {
            $rates = $query->where('status', 'active')->get();
        }

        return response()->json($rates);
    }

    public function initiateActivate(Request $request)
    {
        $request->validate([
            'rate_id' => 'required|exists:base_rates,id',
        ]);

        try {
            $tax = BaseRates::findOrFail($request->rate_id);

            if ($tax->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this rate'], 403);
            }

            $tax->pending_action = 'activate';
            $tax->created_by = Auth::id();
            $tax->save();

            return response()->json(['message' => 'Activation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function initiateDeactivate(Request $request)
    {
        $request->validate([
            'rate_id' => 'required|exists:base_rates,id',
        ]);

        try {
            $tax = BaseRates::findOrFail($request->rate_id);

            if ($tax->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this Rate'], 403);
            }

            $tax->pending_action = 'deactivate';
            $tax->created_by = Auth::id();
            $tax->save();

            return response()->json(['message' => 'Deactivation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }


    public function approveRates(Request $request)
    {
        $request->validate([
            'rate_id' => 'required|exists:base_rates,id',
        ]);

        try {
            $tax = BaseRates::findOrFail($request->rate_id);

            // Check if the current user is not the one who created the tax
            if ($tax->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot approve a rate that you created'], 403);
            }

            // Update the status to active
            $tax->status = 'active';
            $tax->created_by = null;
            $tax->pending_action = null;
            $tax->save();

            return response()->json(['message' => 'Rate approved successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }



    public function disableRates(Request $request)
    {
        $request->validate([
            'rate_id' => 'required|exists:base_rates,id',
        ]);

        try {
            $tax = BaseRates::findOrFail($request->rate_id);

            // Check if the current user is not the one who created the tax
            if ($tax->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot deactivate a rate that you created'], 403);
            }

            // Update the status to inactive
            $tax->status = 'inactive';
            $tax->created_by = null;
            $tax->pending_action = null;
            $tax->save();

            return response()->json(['message' => 'Rate deactivated successfully'], 200);
        } catch (\Throwable $th) {
            // Return a more informative message if available
            return response()->json(['message' => $th->getMessage() ?: 'Something went wrong'], 500);
        }
    }

    public function editBaseRatesConfigs(Request $request){
        $rate = BaseRates::where('id', $request->rate_id)->first();
        if ($rate) {
            $rate->rate_code = $request->rate_code;
            $rate->rate = $request->rate;
            $rate->future_rate = $request->future_rate;
            $rate->effective_date = $request->effective_date;
            $rate->status = $request->status;
            $rate->save();
            return response()->json(['message' => 'Configuration updated successfully'], 201);
        }else{
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function activateBaseRatesConfigs(Request $request)
    {
        $ids = $request->ids;
        $pendingAction = $request->pending_action;

        foreach ($ids as $id) {
            $template = BaseRates::find($id);

            if ($pendingAction == 'activate') {
                $template->status = 'active';
            } else if ($pendingAction == 'deactivate') {
                $template->status = 'inactive';
            } else {
                if ($template->pending_action == 'deactivate') {
                    $template->status = 'inactive';
                } else if ($template->pending_action == 'activate') {
                    $template->status = 'active';
                }
            }

            $template->pending_action = null;
            $template->created_by = null;

            $template->save();
        }

        return response()->json([
            'message' => 'Base Rate(s) updated successfully',
        ]);
    }

    public function deleteBaseRatesConfigs($id){
        $rate = BaseRates::where('id', $id)->first();
        if ($rate) {
            $rate->delete();
            return response()->json(['message' => 'Configuration deleted successfully'], 201);
        }else{
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

}
