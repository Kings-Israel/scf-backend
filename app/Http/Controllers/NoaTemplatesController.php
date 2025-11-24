<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\NoaTemplates;
use Illuminate\Support\Facades\Auth;


class NoaTemplatesController extends Controller
{
    public function getTemplates(Request $request)
    {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage');
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'asc');
        $selectedStatus = $request->query('status');
        $selectedProduct = $request->query('product');

        $query = NOATemplates::query();

        if (!is_null($searchQuery)) {
            $query->where('name', 'like', '%' . $searchQuery . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        if (!is_null($selectedProduct)) {
            $query->where('product_type', $selectedProduct);
        }

        $query->orderBy($sortBy, $orderBy);

        if ($itemsPerPage) {
            $templates = $query->paginate($itemsPerPage, ['*'], 'page', $page);

            $currentUserId = Auth::id();

            $templates->getCollection()->transform(function ($template) use ($currentUserId) {
                $template->checker_status = ($template->created_by !== $currentUserId);

                if ($template->pending_action === 'activate' || $template->pending_action === 'deactivate') {
                    $template->status = 'waiting_checker_approval';
                }

                return $template;
            });
        } else {
            $templates = $query->where('status', 'active')->where('bank_id', NULL)->get();
        }

        return response()->json($templates);
    }


    public function storeTemplates(Request $request){
        $request->validate(
            [
                'name' =>'required',
                'product_type' =>'required',
                'body' =>'required'
            ]
        );

        try {
            NoaTemplates::create([
                'name' => $request->name,
                'product_type' => $request->product_type,
                'body' => $request->body,
                'pending_action' => 'NoaTemplates Created - Waiting Checker Approval',
                'status' => 'waiting_checker_approval',
                'created_by' => Auth::id(),
            ]);
            return response()->json(['message' => 'Template added successfully'], 201);
        } catch (\Throwable $th) {
            return $th;
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function approveTemplates(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:noa_templates,id',
        ]);

        try {
            $template = NoaTemplates::findOrFail($request->template_id);

            if ($template->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot approve a template that you created'], 403);
            }

            $template->status = 'active';
            $template->created_by = null;
            $template->pending_action = null;
            $template->save();

            return response()->json(['message' => 'Template approved successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong', 'error' => $th->getMessage()], 500);
        }
    }

    public function rejectTemplates(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:noa_templates,id',
        ]);

        try {
            $template = NoaTemplates::findOrFail($request->template_id);

            if ($template->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot deactivate a template that you created'], 403);
            }

            $template->status = 'inactive';
            $template->created_by = null;
            $template->pending_action = null;
            $template->save();

            return response()->json(['message' => 'Template rejected successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong', 'error' => $th->getMessage()], 500);
        }
    }

    public function initiateActivate(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:noa_templates,id',
        ]);

        try {
            $template = NoaTemplates::findOrFail($request->template_id);

            if ($template->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this template'], 403);
            }

            $template->pending_action = 'activate';
            $template->created_by = Auth::id();
            $template->save();

            return response()->json(['message' => 'Activation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong', 'error' => $th->getMessage()], 500);
        }
    }

    public function initiateDeactivate(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:noa_templates,id',
        ]);

        try {
            $template = NoaTemplates::findOrFail($request->template_id);

            if ($template->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this template'], 403);
            }

            $template->pending_action = 'deactivate';
            $template->created_by = Auth::id();
            $template->save();

            return response()->json(['message' => 'Deactivation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong', 'error' => $th->getMessage()], 500);
        }
    }
    public function activateTemplates(Request $request)
    {
        $ids = $request->ids;
        $pendingAction = $request->pending_action;

        foreach ($ids as $id) {
            $template = NoaTemplates::find($id);

            if (!$template) {
                continue;
            }

            if ($pendingAction === 'activate') {
                $template->status = 'active';
            } elseif ($pendingAction === 'deactivate') {
                $template->status = 'inactive';
            } else {
                if ($template->pending_action === 'deactivate') {
                    $template->status = 'inactive';
                } elseif ($template->pending_action === 'activate') {
                    $template->status = 'active';
                }
            }

            $template->pending_action = null;
            $template->created_by = null;

            $template->save();
        }

        return response()->json([
            'message' => 'NOA Template(s) updated successfully',
        ]);
    }

    public function editTemplates(Request $request){
        $request->validate(
            [
                'name' =>'required',
                'product_type' =>'required',
                'body' =>'required'
            ]
        );
        $taxes = NoaTemplates::where('id', $request->id)->update([
            'name' => $request->name,
            'product_type' => $request->product_type,
            'body' => $request->body,
            'status' => $request->status ?? 'active',
            'is_default' => $request->is_default ?? false,
        ]);
        return response()->json(['message' => 'Template updated successfully'], 201);
    }

    public function deleteTemplates($id){
        $taxes = NoaTemplates::where('id', $id)->delete();
        return response()->json(['message' => 'Template deleted successfully'], 201);
    }
}
