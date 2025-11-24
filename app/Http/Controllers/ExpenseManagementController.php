<?php

namespace App\Http\Controllers;

use App\Exports\ExpenseExport;
use App\Helpers\ActivityHelper;
use App\Http\Resources\ExpenseManagementResource;
use App\Http\Resources\ReimbursementManagementResource;
use App\Models\ExpenseManagement;
use App\Models\Reimbursement;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Requests\StoreExpenseManagementRequest;
use App\Http\Requests\StoreReimbursementRequest;
use App\Mail\ExpenseApproved;
use App\Mail\ExpenseClosed;
use Illuminate\Support\Facades\Mail;
use App\Mail\ExpenseStatusUpdate;
use App\Models\SystemConfigurations;
use App\Helpers\NotificationHelper;
use App\Jobs\SendMail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ExpenseManagementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $requestedby = $request->query('requestedBy');
        $fdate = $request->query('date');
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');
        $type = $request->query('type');

        $query = ExpenseManagement::query();
        $query->with('user');

        if (!is_null($searchQuery)) {
            $query->search('%' . $searchQuery . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        if (!is_null($requestedby)) {
            $query->where('user_id', $requestedby);
        }

        if (!is_null($fdate)) {
            $query->whereDate('request_date', $fdate);
        }

        if (!is_null($type)) {
            $query->where('type', $type);
        } else {
            $query->whereIn('type', ['New Request', 'reimbursement']);
        }

        if (auth()->check() && auth()->user()->module === 'CRM') {
            $query->where('user_id', auth()->id());
        }

        $query->orderBy($sortBy, $orderBy);

        $invoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $adminconfig = SystemConfigurations::first();
        $adminchecker = $adminconfig?->admin_maker_checker;

        if ($adminchecker) {
            foreach ($invoices as $invoice) {
                if ($adminchecker == 1 && $invoice['status'] === 'pending') {
                    $invoice['status'] = 'pending_checker_approval';
                }
            }
        }

        $response = [
            'data' => ExpenseManagementResource::collection($invoices),
            'total' => $invoices->total(),
            'currentPage' => $invoices->currentPage(),
            'lastPage' => $invoices->lastPage(),
        ];

        return response()->json($response);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreExpenseManagementRequest $request)
    {
        $user = $request->user();
        $fileName = '';

        if ($request->hasFile('file')) {
            // $file = $request->file('file');
            // $destinationPath = 'attachments';
            // $fileName = time() . '_' . $file->getClientOriginalName();
            // $file->move($destinationPath, $fileName);
            $fileName = pathinfo($request->file('file')->store('attachments', 'public'), PATHINFO_BASENAME);
        }

        $requestDate = $request->input('requestDate') ?? now();
        $formattedRequestDate = \Carbon\Carbon::parse($requestDate)->toDateString();

        $result = ExpenseManagement::create([
            'user_id' => $request->input('user_id') ?? $user->id,
            'lead_name' => $request->input('leadName'),
            'type' => $request->input('type'),
            'document' => $fileName,
            'activity' => $request->input('activity'),
            'request_date' => $formattedRequestDate,
            'amount' => $request->input('amount'),
            'notes' => $request->input('notes'),
            'status' => 'pending',
        ]);

        ActivityHelper::logCrmActivity([
            'subject_type' => "Expense Creation",
            'stage' => "Expense Management",
            'section' => "Expense Management",
            'subject_id' => $user->id,
            'pipeline_id' => $result->id ?? 1,
            'user_id' => $user->id,
            'description' => "New expense request #{$result->id} for {$result->lead_name} has been created by {$user->name}.",
            'properties' => $result,
            'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            'ip_address' => $request->ip(),
            'url' => config('app.crm_url') . '/expense-management',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        ActivityHelper::logAdminActivity([
            'subject_type' => "Expense Creation",
            'stage' => "Expense Management",
            'section' => "Expense Management",
            'subject_id' => $user->id,
            'pipeline_id' => $result->id ?? 1,
            'user_id' => $user->id,
            'description' => "New expense request #{$result->id} for {$result->lead_name} has been created by {$user->name}.",
            'properties' => $result,
            'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            'ip_address' => $request->ip(),
            'url' => config('app.crm_url') . '/expense-management',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // FIX: Re-enable email notifications
        // Mail::to($user->email)->send(new \App\Mail\ExpenseCreated($result));

        // $adminEmails = User::where('module', 'Admin')->pluck('email');
        // foreach ($adminEmails as $adminEmail) {
        //     Mail::to($adminEmail)->send(new \App\Mail\ExpenseCreated($result));
        // }

        NotificationHelper::createNotification(
            'Expense Created',
            "A new expense request #{$result->id}  for {$result->lead_name} has been created successfully. Amount: {$result->amount}."
        );

        NotificationHelper::createAdminNotification(
            'Expense Created',
            "A new expense request #{$result->id}  by {$user->name} for {$result->lead_name} has been created successfully. Amount: {$result->amount}."
        );

        return response()->json(['message' => 'Expense management entry created successfully'], 201);
    }

    public function storeReimbursement(StoreReimbursementRequest $request)
    {
        $user = $request->user();
        $fileName = '';
        if ($request->hasFile('file')) {
            // $file = $request->file('file');

            // $destinationPath = 'attachments';
            // $fileName = time() . '_' . $file->getClientOriginalName();

            // $file->move($destinationPath, $fileName);

            $fileName = pathinfo($request->file('file')->store('attachments', 'public'), PATHINFO_BASENAME);
        }

        $result = Reimbursement::create([
            'user_id' => $user->id,
            'lead_name' => $request->input('leadName'),
            'document' => $fileName,
            'activity' => $request->input('activity'),
            'request_date' => $request->input('requestDate') ?? now(),
            'amount' => $request->input('amount'),
            'notes' => $request->input('notes'),
            'status' => 'pending',
        ]);

        ActivityHelper::logCrmActivity([
            'subject_type' => "Reimbursement Management",
            "stage" => "Reimbursement Management",
            "section" => "Reimbursement Management",
            'subject_id' => $user->id,
            'pipeline_id' => $result->id ?? 1,
            'user_id' => $request->user()->id,
            'description' => "Request for lead name {$result->lead_name}",
            'properties' => $result,
            'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'url' => config('app.crm_url') . '/expense-management',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        ActivityHelper::logAdminActivity([
            'subject_type' => "Reimbursement Management",
            "stage" => "Reimbursement Management",
            "section" => "Reimbursement Management",
            'subject_id' => $user->id,
            'pipeline_id' => $result->id ?? 1,
            'user_id' => $request->user()->id,
            'description' => "Request for lead name {$result->lead_name}",
            'properties' => $result,
            'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'url' => config('app.crm_url') . '/expense-management',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($result) {
            NotificationHelper::createNotification(
                'Expense Status Changed',
                'Expense has been closed successfully'
            );

            NotificationHelper::createAdminNotification(
                'Expense Status Changed',
                'Expense has been closed successfully'
            );

            return response()->json(['message' => 'Expense management entry created successfully'], 201);
        } else {
            return response()->json(['message' => 'Error creating expense management entry'], 500);
        }
    }

    public function closeExpense(Request $request)
    {
        foreach ($request->input('expense_ids') as $expense) {
            $expense_details = ExpenseManagement::find($expense);
            if ($expense_details && $expense_details->status == 'approved') {
                $expense_details->status = 'closed';
                $expense_details->paid_date = $request->has('closed_date') && !empty($request->input('closed_date')) ? Carbon::parse($request->input('closed_date'))->format('Y-m-d') : now();
                $expense_details->save();

                $user = $expense_details->user;

                SendMail::dispatchAfterResponse($user->email, 'ExpenseClosed', ['expense' => $expense_details->id]);

                ActivityHelper::logCrmActivity([
                    'subject_type' => "Expense Closure",
                    'stage' => "Expense Management",
                    'section' => "Expense Management",
                    'subject_id' => $request->user()->id,
                    'pipeline_id' => $request->user()->id ?? 1,
                    'user_id' => $request->user()->id,
                    'description' => "Expense #{$expense_details->id} for {$expense_details->activity} has been closed by " . auth()->user()->name . ".",
                    'properties' => $expense_details,
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                    'ip_address' => $request->ip(),
                    'url' => config('app.crm_url') . '/expense-management',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                ActivityHelper::logAdminActivity([
                    'subject_type' => "Expense Closure",
                    'stage' => "Expense Management",
                    'section' => "Expense Management",
                    'subject_id' => $request->user()->id,
                    'pipeline_id' => $request->user()->id ?? 1,
                    'user_id' => $request->user()->id,
                    'description' => "Expense #{$expense_details->id} for {$expense_details->activity} has been closed by ". auth()->user()->name,
                    'properties' => $expense_details,
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                    'ip_address' => $request->ip(),
                    'url' => config('app.admin_url') . '/expense-management',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                NotificationHelper::createNotification(
                    'Expense Closed',
                    "Expense request #{$expense_details->id} - {$expense_details->lead_name} for {$expense_details->activity} by {$user->name} has been successfully closed."
                );

                NotificationHelper::createAdminNotification(
                    'Expense Closed',
                    "Expense request #{$expense_details->id} - {$expense_details->lead_name} for {$expense_details->activity} by {$user->name} has been  closed ."
                );
            }
        }

        return response()->json(['message' => 'Expenses updated successfully'], 201);
    }

    public function getReimbursements(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $fdate = $request->query('date');
        $requestedby = $request->query('requestedBy');
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = ExpenseManagement::query();
        $query->with('user');

        if (!is_null($searchQuery)) {
            $query->search('%' . $searchQuery . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        if (!is_null($requestedby)) {
            $query->where('user_id', $requestedby);
        }

        if (!is_null($fdate)) {
            $query->whereDate('created_at', $fdate);
        }

        if (auth()->check() && auth()->user()->module === 'CRM') {
            $query->where('user_id', auth()->id());
        }

        $query->where('type', 'reimbursement');

        $query->orderBy($sortBy, $orderBy);

        $invoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        $adminconfig = SystemConfigurations::first();
        $adminchecker = $adminconfig?->admin_maker_checker;

        if ($adminchecker) {
            foreach ($invoices as $invoice) {
                if ($adminchecker == 1 && $invoice['status'] === 'pending') {
                    $invoice['status'] = 'pending_checker_approval';
                }
            }
        }

        // Prepare the response
        $response = [
            'data' => ReimbursementManagementResource::collection($invoices),
            'total' => $invoices->total(),
            'currentPage' => $invoices->currentPage(),
            'lastPage' => $invoices->lastPage(),
        ];

        return response()->json($response);
    }

    public function closeReimbursement(Request $request)
    {
        // $reimbursement = Reimbursement::find($request->input('id'));
        $reimbursement = ExpenseManagement::find($request->input('id'));
        $reimbursement->status = 'closed';
        $reimbursement->save();

        ActivityHelper::logCrmActivity([
            'subject_type' => "Reimbursement Management",
            "stage" => "Reimbursement Management",
            "section" => "Reimbursement Management",
            'subject_id' => $reimbursement->id,
            'pipeline_id' => $reimbursement->id ?? 1,
            'user_id' => $request->user()->id,
            'description' => "Reimbursement closed",
            'properties' => $reimbursement,
            'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            'ip_address' => $request->ip(),
            'url' => '',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        ActivityHelper::logAdminActivity([
            'subject_type' => "Reimbursement Management",
            "stage" => "Reimbursement Management",
            "section" => "Reimbursement Management",
            'subject_id' => $reimbursement->id,
            'pipeline_id' => $reimbursement->id ?? 1,
            'user_id' => $request->user()->id,
            'description' => "Reimbursement closed",
            'properties' => $reimbursement,
            'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            'ip_address' => $request->ip(),
            'url' => '',
            'created_at' => now(),
            'updated_at' => now(),
        ]);


        NotificationHelper::createNotification(
            'Expense Status Changed',
            'Expense has been closed successfully'
        );

        NotificationHelper::createAdminNotification(
            'Expense Status Changed',
            'Expense has been closed successfully'
        );


        return response()->json(['message' => 'Reimbursement updated successfully'], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(ExpenseManagement $expenseManagement)
    {
        //
    }

    public function updateExpenseStatus(Request $request)
    {
        $ids = $request->ids;
        $status = $request->status;

        foreach ($ids as $id) {
            $expense = ExpenseManagement::find($id);
            if (!$expense) {
                continue;
            }

            // Check if the expense status is pending before updating
            if ($expense->status !== 'pending') {
                continue;
            }

            // Update status and other attributes
            if ($status == 'approved') {
                $expense->status = 'approved';
                $expense->approved_date = now();
            } else if ($status == 'rejected') {
                $expense->status = 'rejected';
            }

            $expense->save();

            $user = $expense->user;

            // FIX: Re-enable email notifications
            // // Notify user and admins via email
            // Mail::to($user->email)->send(new ExpenseStatusUpdate($expense, $user, $status));

            // $adminEmails = User::where('module', 'Admin')->pluck('email');
            // foreach ($adminEmails as $adminEmail) {
            //     Mail::to($adminEmail)->send(new ExpenseStatusUpdate($expense, $user, $status));
            // }

            // Log CRM and Admin activities
            ActivityHelper::logCrmActivity([
                'subject_type' => "Expense Status Update",
                'stage' => "Expense Management",
                'section' => "Expense Management",
                'subject_id' => $request->user()->id,
                'pipeline_id' => $request->user()->id ?? 1,
                'user_id' => $request->user()->id,
                'description' => "Expense #{$expense->id} for {$expense->activity} has been {$status} by {$user->name}.",
                'properties' => $expense,
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                'ip_address' => $request->ip(),
                'url' => config('app.crm_url') . '/expense-management',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            ActivityHelper::logAdminActivity([
                'subject_type' => "Expense Status Update",
                'stage' => "Expense Management",
                'section' => "Expense Management",
                'subject_id' => $request->user()->id,
                'pipeline_id' => $request->user()->id ?? 1,
                'user_id' => $request->user()->id,
                'description' => "Expense #{$expense->id} for {$expense->activity} has been {$status} by {$user->name}.",
                'properties' => $expense,
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                'ip_address' => $request->ip(),
                'url' => config('app.admin_url') . '/expense-management',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Create user and admin notifications
            NotificationHelper::createNotification(
                'Expense Status Updated',
                "Expense request #{$expense->id} - {$expense->lead_name} for {$expense->activity} has been {$status}."
            );

            NotificationHelper::createAdminNotification(
                'Expense Status Updated',
                "Expense request #{$expense->id} - {$expense->lead_name} for {$expense->activity} by {$user->name} has been {$status}. All relevant notifications have been sent."
            );
        }

        return response()->json([
            'message' => 'Expense status updated successfully',
        ]);
    }

    /**
     * Update the specified resource in storage.
     */

     public function update(Request $request)
     {
         $data = $request->all();
         $expenses = ExpenseManagement::whereIn('id', $data)->get();

         foreach ($expenses as $expense) {
            if ($expense->status === 'pending') {
                $expense->update(['status' => 'approved', 'approved_date' => now()]);

                $user = $expense->user;

                SendMail::dispatchAfterResponse($user->email, 'ExpenseApproved', ['expense' => $expense->id]);

                $description = "Expense #{$expense->id} for {$expense->activity} has been approved by {$user->name}.";

                ActivityHelper::logCrmActivity([
                    'subject_type' => "Expense Status Update",
                    'stage' => "Expense Management",
                    'section' => "Expense Management",
                    'subject_id' => $request->user()->id,
                    'pipeline_id' => $request->user()->id ?? 1,
                    'user_id' => $request->user()->id,
                    'description' => $description,
                    'properties' => $expense,
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                    'ip_address' => $request->ip(),
                    'url' => config('app.crm_url') . '/expense-management',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                ActivityHelper::logAdminActivity([
                    'subject_type' => "Expense Status Update",
                    'stage' => "Expense Management",
                    'section' => "Expense Management",
                    'subject_id' => $request->user()->id,
                    'pipeline_id' => $request->user()->id ?? 1,
                    'user_id' => $request->user()->id,
                    'description' => $description,
                    'properties' => $expense,
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                    'ip_address' => $request->ip(),
                    'url' => config('app.admin_url') . '/expense-management',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                NotificationHelper::createNotification(
                    'Expense Approved',
                    "Expense request #{$expense->id} - {$expense->lead_name} for {$expense->activity} by {$user->name} has been approved."
                );

                NotificationHelper::createAdminNotification(
                    'Expense Approved',
                    "Expense request #{$expense->id} - {$expense->lead_name} for {$expense->activity} by {$user->name} has been approved and notified."
                );
            }
         }

         return response()->json(['message' => 'Expense management updated successfully'], 201);
     }

    public function updateReject(Request $request)
    {
        $expenses = ExpenseManagement::whereIn('id', $request->expense_ids)->get();

        foreach ($expenses as $expense) {
            if ($expense->status === 'pending') {
                $expense->update(['status' => 'rejected', 'rejection_reason' => $request->reason]);

                $user = auth()->user();

                //  FIX: Re-enable email notifications
                //  Mail::to($user->email)->send(new ExpenseApproved($expense, $user));
                SendMail::dispatchAfterResponse($expense->user->email, 'ExpenseUpdated', ['expense' => $expense->id, 'status' => 'Rejected']);

                $description = "Expense #{$expense->id} for {$expense->activity} has been rejected by {$user->name}.";

                ActivityHelper::logCrmActivity([
                    'subject_type' => "Expense Status Update",
                    'stage' => "Expense Management",
                    'section' => "Expense Management",
                    'subject_id' => $request->user()->id,
                    'pipeline_id' => $request->user()->id ?? 1,
                    'user_id' => $request->user()->id,
                    'description' => $description,
                    'properties' => $expense,
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                    'ip_address' => $request->ip(),
                    'url' => config('app.crm_url') . '/crm/expense-management',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                ActivityHelper::logAdminActivity([
                    'subject_type' => "Expense Status Update",
                    'stage' => "Expense Management",
                    'section' => "Expense Management",
                    'subject_id' => $request->user()->id,
                    'pipeline_id' => $request->user()->id ?? 1,
                    'user_id' => $request->user()->id,
                    'description' => $description,
                    'properties' => $expense,
                    'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                    'ip_address' => $request->ip(),
                    'url' => config('app.admin_url') . '/crm/expense-management',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                NotificationHelper::createNotification(
                    'Expense Rejected',
                    "Expense request #{$expense->id} - {$expense->lead_name} for {$expense->activity} by {$user->name} has been rejected."
                );

                NotificationHelper::createAdminNotification(
                    'Expense Rejected',
                    "Expense request #{$expense->id} - {$expense->lead_name} for {$expense->activity} by {$user->name} has been rejected and notified."
                );
            }
        }

        return response()->json(['message' => 'Expense management updated successfully'], 201);
    }

    public function updateReimbursement(Request $request)
    {
        $id = $request->input('id');

        // Check if $id is provided
        if (!$id) {
            return response()->json(['message' => 'No reimbursement ID provided'], 400);
        }

        ExpenseManagement::where('id', $id)
            ->where('status', 'pending')
            ->update(['status' => 'approved', 'approved_date' => now()]);

        NotificationHelper::createNotification(
            'Reimbursement Status Updated',
            'The status of the reimbursement has been successfully updated to approved.'
        );

        NotificationHelper::createAdminNotification(
            'Reimbursement Status Updated',
            'The status of the reimbursement has been successfully updated to approved.'
        );

        return response()->json(['message' => 'Reimbursement updated successfully'], 201);
    }

    public function updateRejectReimbursement(Request $request)
    {
        $id = $request->input('id');

        if (!$id) {
            return response()->json(['message' => 'No reimbursement ID provided'], 400);
        }

        ExpenseManagement::where('id', $id)
            ->where('status', 'pending')
            ->update(['status' => 'rejected', 'approved_date' => now()]);

        NotificationHelper::createNotification(
            'Reimbursement Status Updated',
            'The status of the reimbursement has been successfully updated to approved.'
        );

        NotificationHelper::createAdminNotification(
            'Reimbursement Status Updated',
            'The status of the reimbursement has been successfully updated to approved.'
        );

        return response()->json(['message' => 'Reimbursement updated successfully'], 201);
    }

    public function destroy(ExpenseManagement $expenseManagement)
    {
        //
    }

    public function export(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $requestedby = $request->query('requestedBy');
        $fdate = $request->query('date');
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');
        $type = $request->query('type');

        $date = now()->format('Y-m-d');

        Excel::store(new ExpenseExport(
            $searchQuery,
            $selectedStatus,
            $requestedby,
            $fdate,
            $sortBy,
            $orderBy,
            $type
        ), 'expense_management_'.$date.'.xlsx', 'exports');

        return Storage::disk('exports')->download('expense_management_'.$date.'.xlsx');
    }
}
