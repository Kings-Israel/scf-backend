<?php

namespace App\Http\Controllers;

use App\Exports\EmailTemplates as ExportsEmailTemplates;
use Illuminate\Http\Request;
use App\Models\EmailTemplates;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class EmailTemplatesController extends Controller
{
    public function getTemplates(Request $request) {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'name');
        $orderBy = $request->query('orderBy', 'asc');
        $selectedStatus = $request->query('status');
        $selectedProduct = $request->query('product');

        $currentUserId = $request->user()->id;

        $query = EmailTemplates::query();

        if (!is_null($searchQuery)) {
            $query->where('name', 'like', '%' . $searchQuery . '%')
                  ->orWhere('subject', 'like', '%' . $searchQuery . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        if (!is_null($selectedProduct)) {
            $query->where('product_type', $selectedProduct);
        }

        $query->orderBy($sortBy, $orderBy);

        $templates = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $templates->getCollection()->transform(function ($template) use ($currentUserId) {
            $template->checker_status = ($template->created_by !== $currentUserId);

            if ($template->pending_action === 'activate' || $template->pending_action === 'deactivate') {
                $template->status = 'waiting_checker_approval';
            }

            return $template;
        });

        return response()->json($templates);
    }

    public function exportTemplates(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');

        $date = now()->format('Y-m-d');

        Excel::store(
            new ExportsEmailTemplates($searchQuery, $selectedStatus),
            'Email_Templates_' . $date . '.xlsx',
            'exports'
        );

        return Storage::disk('exports')->download('Email_Templates_' . $date . '.xlsx');
    }

    public function storeTemplates(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'subject' => 'required',
            'product_type' => 'required',
            'body' => 'required',
        ]);

        try {
            $template = EmailTemplates::create([
                'header' => $request->header,
                'name' => $request->name,
                'subject' => $request->subject,
                'product_type' => $request->product_type,
                'body' => $request->body,
                'footer' => $request->footer,
                'signature' => $request->signature,
                'pending_action' => 'Email Template Created - Waiting Checker Approval',
                'status' => 'waiting_checker_approval',
                'created_by' => Auth::id(),
            ]);

            return response()->json(['message' => 'Template added successfully'], 201);
        } catch (\Throwable $th) {
            \Log::error('Template Store Error: ' . $th->getMessage());
            return response()->json(['error' => 'Something went wrong: ' . $th->getMessage()], 500);
        }
    }


    public function approveEmailTemplate(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:email_templates,id',
        ]);

        try {
            $template = EmailTemplates::findOrFail($request->template_id);

            if ($template->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot approve an email template that you created'], 403);
            }

            $template->status = 'active';
            $template->pending_action = null;
            $template->created_by = null;
            $template->save();

            return response()->json(['message' => 'Email template approved successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function rejectEmailTemplate(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:email_templates,id',
        ]);

        try {
            $template = EmailTemplates::findOrFail($request->template_id);

            if ($template->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot deactivate an email template that you created'], 403);
            }

            $template->status = 'inactive';
            $template->created_by = null;
            $template->pending_action = null;
            $template->save();

            return response()->json(['message' => 'Email template deactivated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage() ?: 'Something went wrong'], 500);
        }
    }

    public function editTemplates(Request $request){
        $template_id = $request->input('template_id');
        $template = EmailTemplates::where('id', $template_id)->first();
        if ($template) {
            $template->header = $request->input('header');
            $template->name = $request->input('name');
            $template->subject = $request->input('subject');
            $template->product_type = $request->input('product_type');
            $template->body = $request->input('body');
            $template->footer = $request->input('footer');
            $template->signature = $request->input('signature');
            $template->status = $request->input('status');
            $template->save();
            return response()->json(['message' => 'Template updated successfully'], 201);
        }else{
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function activateTemplates(Request $request){
        $ids = $request->ids;
        $pendingAction = $request->pending_action;

        foreach ($ids as $id) {
            $template = EmailTemplates::find($id);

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
            'message' => 'Email Template(s) updated successfully',
        ]);
    }

    public function deleteTemplates($id){
        $template = EmailTemplates::where('id', $id)->first();
        if ($template) {
            $template->delete();
            return response()->json(['message' => 'Template deleted successfully'], 201);
        }else{
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }
}
