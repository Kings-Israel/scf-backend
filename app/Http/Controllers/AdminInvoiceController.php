<?php

namespace App\Http\Controllers;

use App\Exports\AllInvoicesExport;
use App\Exports\ExpiredInvoicesReport;
use App\Exports\PaymentRequestsReport;
use App\Exports\RequestedInvoicesExport;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Http\Resources\AllProgramResource;
use App\Http\Resources\DashboardInvoiceRequestResource;
use Carbon\Carbon;
use App\Models\Invoice;
use Illuminate\Http\Request;
use App\Models\Bank;
use App\Models\Company;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\InvoiceResource;
use App\Models\CbsTransaction;
use App\Models\Program;
use App\Models\ProgramRole;
use App\Models\ProgramCompanyRole;
use App\Models\PaymentRequest;
use App\Models\PaymentRequestAccount;
use App\Models\ProgramVendorConfiguration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class AdminInvoiceController extends Controller
{
    public function index(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $selectedFinancingStatus = $request->query('financing_status');
        $invoiceNumber = $request->query('invoice_number');
        $invoiceAmount = $request->query('invoice_amount');
        $dueDate = $request->query('due_date');
        $dateRequested = $request->query('date_requested');
        $expiryDate = $request->query('expiry_date');
        $vendor = $request->query('vendor');
        $anchor = $request->query('anchor');
        $bankSearch = $request->query('bank');
        $expired = $request->query('expired');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'updated_at');
        $orderBy = $request->query('orderBy', 'desc');
        $programTypeId = $request->query('program_type');

        $query = Invoice::with('program', 'company', 'invoiceDiscounts', 'invoiceItems', 'approvals', 'invoiceFees', 'invoiceTaxes');

        // Possible status filters: pending, approved, pending_maker, pending_checker, approved, denied, closed, expired
        if (!is_null($selectedStatus)) {
            $query->where('stage', $selectedStatus);
        }

        // Possible financing status filters: pending, submitted, financed, denied, closed
        if (!is_null($selectedFinancingStatus)) {
            $query->where('financing_status', $selectedFinancingStatus);
        }

        // Default sorting by payment request date if no sortBy is provided
        if ($sortBy === 'created_at' || is_null($sortBy)) {
            $subQuery = PaymentRequest::select('invoice_id', DB::raw('MIN(payment_request_date) as payment_request_date'))
                ->groupBy('invoice_id');

            $query->leftJoinSub($subQuery, 'payment_requests', function ($join) {
                $join->on('invoices.id', '=', 'payment_requests.invoice_id');
            })
                ->select('invoices.*', 'payment_requests.payment_request_date')
                ->orderBy('payment_requests.payment_request_date', 'desc');
        } else {
            switch ($sortBy) {
                case 'asc_invoice_number':
                    $query->orderBy('invoices.invoice_number', 'asc');
                    break;
                case 'desc_invoice_number':
                    $query->orderBy('invoices.invoice_number', 'desc');
                    break;
                case 'asc_vendor':
                    $query->orderBy('invoices.company_id', 'asc');
                    break;
                case 'desc_vendor':
                    $query->orderBy('invoices.company_id', 'desc');
                    break;
                case 'asc_anchor':
                    $query->orderBy('invoices.program_id', 'asc');
                    break;
                case 'desc_anchor':
                    $query->orderBy('invoices.program_id', 'desc');
                    break;
                case 'asc_due_date':
                    $query->orderBy('invoices.due_date', 'asc');
                    break;
                case 'desc_due_date':
                    $query->whereHas('paymentRequests')
                        ->orderBy('invoices.due_date', 'desc');
                    break;
                case 'asc_date_requested':
                    $subQuery = PaymentRequest::select('invoice_id', DB::raw('MIN(payment_request_date) as payment_request_date'))
                        ->groupBy('invoice_id');

                    $query->leftJoinSub($subQuery, 'payment_requests', function ($join) {
                        $join->on('invoices.id', '=', 'payment_requests.invoice_id');
                    })
                        ->select('invoices.*', 'payment_requests.payment_request_date')
                        ->orderBy('payment_requests.payment_request_date', 'asc');
                    break;
                case 'desc_date_requested':
                    $subQuery = PaymentRequest::select('invoice_id', DB::raw('MIN(payment_request_date) as payment_request_date'))
                        ->groupBy('invoice_id');

                    $query->leftJoinSub($subQuery, 'payment_requests', function ($join) {
                        $join->on('invoices.id', '=', 'payment_requests.invoice_id');
                    })
                        ->select('invoices.*', 'payment_requests.payment_request_date')
                        ->orderBy('payment_requests.payment_request_date', 'desc');
                    break;

                case 'asc_expiry_date':
                    $query->orderBy('invoices.due_date', 'asc');
                    break;
                case 'desc_expiry_date':
                    $query->orderBy('invoices.due_date', 'desc');
                    break;
                case 'desc_amount':
                    $query->orderBy('invoices.total_amount', 'desc');
                    break;
                case 'asc_amount':
                    $query->orderBy('invoices.total_amount', 'asc');
                    break;
                case 'desc_created':
                    $query->orderBy('invoices.created_at', 'desc');
                    break;
                case 'asc_created':
                    $query->orderBy('invoices.created_at', 'asc');
                    break;
                default:
                    $query->orderBy('invoices.' . $sortBy, $orderBy);
                    break;
            }
        }

        if (!is_null($invoiceNumber)) {
            $query->where('invoice_number', 'like', '%' . $invoiceNumber . '%');
        }

        if (!is_null($searchQuery)) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('invoice_number', 'like', '%' . $searchQuery . '%')
                    ->orWhereHas('company', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', '%' . $searchQuery . '%');
                    });
            });
        }

        if (!is_null($invoiceAmount)) {
            $query->where('calculated_total_amount', str_replace(',', '', $invoiceAmount));
        }

        if (!is_null($dueDate)) {
            $query->whereDate('invoices.due_date', $dueDate);
        }

        if (!is_null($dateRequested)) {
            $query->whereHas('paymentRequests', function ($q) use ($dateRequested) {
                $q->whereDate('payment_requests.payment_request_date', '=', $dateRequested)
                    ->where('payment_requests.payment_request_date', '=', function ($subQuery) {
                        $subQuery->selectRaw('MIN(payment_request_date)')
                            ->from('payment_requests')
                            ->whereColumn('payment_requests.invoice_id', 'invoices.id');
                    });
            });
        }

        if (!is_null($vendor)) {
            $query->whereHas('company', function ($q) use ($vendor) {
                $q->where('name', 'like', '%' . $vendor . '%');
            });
        }

        if (!is_null($anchor)) {
            $query->whereHas('program', function ($q) use ($anchor) {
                $q->where('name', 'like', '%' . $anchor . '%');
            });
        }

        if (!is_null($bankSearch)) {
            $query->whereHas('program.bank', function ($q) use ($bankSearch) {
                $q->where('id', $bankSearch);
            });
        }

        if (!is_null($programTypeId)) {
            $query->whereHas('program', function ($q) use ($programTypeId) {
                $q->where('program_type_id', $programTypeId)
                    ->where('is_published', 1);
            });
        }

        if (!is_null($expiryDate)) {
            $query->whereDate('invoices.expiry_date', $expiryDate);
        }

        if ($startDate && $endDate) {
            $query->whereBetween('invoices.created_at', [$startDate, $endDate]);
        }

        // Handle expired filter
        $expirationPeriod = Carbon::now();
        $tenDaysFromNow = $expirationPeriod->copy()->addDays(10);
        if (!is_null($expired)) {
            $query->where(function ($q) use ($expirationPeriod, $tenDaysFromNow) {
                $q->where('invoices.due_date', '<', $expirationPeriod)
                    ->orWhereBetween('invoices.due_date', [$expirationPeriod, $tenDaysFromNow]);
            });
        }

        $invoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        foreach ($invoices as $invoice) {
            $invoice->amount = $invoice->total_amount;
            $invoice->discount_amount = $invoice->total_invoice_discount;

            $bankId = optional($invoice->program)->bank_id;
            $bank = $bankId ? Bank::find($bankId) : null;
            $invoice->bank = $bank ? $bank->name : '';

            $invoice->items = $invoice->invoiceItems;
            $invoice->taxes = $invoice->invoiceTaxes;
            $invoice->fees = $invoice->invoiceFees;
        }

        $total_approved = Invoice::whereIn('financing_status', ['financed'])
            ->whereDate('due_date', '>=', now()->format('Y-m-d'))
            ->count();
        $total_pending_approval = Invoice::where('financing_status', 'submitted')
            ->whereDate('due_date', '>=', now()->format('Y-m-d'))
            ->count();
        $total_disbursed = Invoice::where('financing_status', 'disbursed')->whereDate('due_date', '>=', now())->count();
        $total_overdue = Invoice::whereIn('financing_status', ['disbursed'])->whereDate('due_date', '<', now())->count();
        $total_expired = Invoice::where('status', 'expired')->count();
        $total_denied = Invoice::where('financing_status', 'denied')->count();
        $total_closed = Invoice::where('financing_status', 'closed')->count();
        $total_pending_anchor_approval = Invoice::whereIn('status', ['submitted'])
            ->whereDate('due_date', '>=', now()->format('Y-m-d'))
            ->count();
        $total_anchor_approved = Invoice::where('stage', 'approved')->whereDate('due_date', '>', now()->format('Y-m-d'))->count();
        $total_anchor_rejected = Invoice::where(function ($query) {
            $query
              ->where('status', 'denied')
              ->orWhereIn('stage', ['internal_reject', 'rejected']);
          })->count();

        $response = [
            'total_approved' => $total_approved,
            'total_pending_approval' => $total_pending_approval,
            'total_disbursed' => $total_disbursed,
            'total_overdue' => $total_overdue,
            'total_expired' => $total_expired,
            'total_denied' => $total_denied,
            'total_closed' => $total_closed,
            'total_pending_anchor_approval' => $total_pending_anchor_approval,
            'total_anchor_approved' => $total_anchor_approved,
            'total_anchor_rejected' => $total_anchor_rejected,
            'data' => DashboardInvoiceRequestResource::collection($invoices),
            'total' => $invoices->total(),
            'currentPage' => $invoices->currentPage(),
            'lastPage' => $invoices->lastPage(),
            'perPage' => $invoices->perPage(),
        ];

        return response()->json($response, 200);
    }

    public function allInvoicesExport(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $selectedFinancingStatus = $request->query('financing_status');
        $invoiceNumber = $request->query('invoice_number');
        $invoiceAmount = $request->query('invoice_amount');
        $dueDate = $request->query('due_date');
        $dateRequested = $request->query('date_requested');
        $expiryDate = $request->query('expiry_date');
        $vendor = $request->query('vendor');
        $anchor = $request->query('anchor');
        $bankSearch = $request->query('bank');
        $expired = $request->query('expired');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $sortBy = $request->query('sortBy', 'due_date');
        $orderBy = $request->query('orderBy', 'desc');
        $programTypeId = $request->query('program_type');

        $date = now()->format('Y-m-d');

        Excel::store(
            new AllInvoicesExport($searchQuery, $selectedStatus, $selectedFinancingStatus, $invoiceNumber, $invoiceAmount, $dueDate, $dateRequested, $expiryDate, $vendor, $anchor, $bankSearch, $expired, $startDate, $endDate, $sortBy, $orderBy, $programTypeId),
            'Invoices_' . $date . '.csv',
            'exports'
        );

        return Storage::disk('exports')->download('Invoices_' . $date . '.csv');
    }

    public function requestedInvoices(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $invoiceNumber = $request->query('invoice_number');
        $invoiceAmount = $request->query('invoice_amount');
        $dueDate = $request->query('due_date');
        $dateRequested = $request->query('date_requested');
        $expiryDate = $request->query('expiry_date');
        $vendor = $request->query('vendor');
        $anchor = $request->query('anchor');
        $bankSearch = $request->query('bank');
        $expired = $request->query('expired');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'created_at');
        $orderBy = $request->query('orderBy', 'desc');
        $programTypeId = $request->query('program_type');

        $query = Invoice::with('program', 'company', 'invoiceDiscounts')
            ->whereHas('paymentRequests');

        $now = Carbon::now();
        $tenDaysFromNow = $now->copy()->addDays(10);

        if (!is_null($invoiceNumber)) {
            $query->where('invoices.invoice_number', 'like', '%' . $invoiceNumber . '%');
        }

        if (!is_null($searchQuery)) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('invoices.invoice_number', 'like', '%' . $searchQuery . '%')
                    ->orWhereHas('company', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', '%' . $searchQuery . '%');
                    });
            });
        }


        if (!is_null($invoiceAmount)) {
            $query->where('calculated_total_amount', str_replace(',', '', $invoiceAmount));
        }

        if (!is_null($dueDate)) {
            $query->whereDate('invoices.due_date', $dueDate);
        }

        if (!is_null($dateRequested)) {
            $query->whereHas('paymentRequests', function ($q) use ($dateRequested) {
                $q->whereDate('payment_requests.payment_request_date', '=', $dateRequested)
                    ->where('payment_requests.payment_request_date', '=', function ($subQuery) {
                        $subQuery->selectRaw('MIN(payment_request_date)')
                            ->from('payment_requests')
                            ->whereColumn('payment_requests.invoice_id', 'invoices.id');
                    });
            });
        }


        if (!is_null($vendor)) {
            $query->whereHas('company', function ($q) use ($vendor) {
                $q->where('name', 'like', '%' . $vendor . '%');
            });
        }

        if (!is_null($anchor)) {
            $query->whereHas('program', function ($q) use ($anchor) {
                $q->where('name', 'like', '%' . $anchor . '%');
            });
        }

        if (!is_null($bankSearch)) {
            $query->whereHas('program.bank', function ($q) use ($bankSearch) {
                $q->where('name', 'like', '%' . $bankSearch . '%');
            });
        }

        if (!is_null($programTypeId)) {
            $query->whereHas('program', function ($q) use ($programTypeId) {
                $q->where('program_type_id', $programTypeId)
                    ->where('is_published', 1);
            });
        }

        if (!is_null($dateRequested)) {
            $query->whereHas('paymentRequests', function ($q) use ($dateRequested) {
                $q->whereDate('payment_requests.payment_request_date', $dateRequested);
            });
        }

        if (!is_null($expiryDate)) {
            $query->whereDate('invoices.expiry_date', $expiryDate);
        }

        if ($startDate && $endDate) {
            $query->whereBetween('invoices.created_at', [$startDate, $endDate]);
        }

        if (!is_null($expired)) {
            $query->where(function ($q) use ($now, $tenDaysFromNow) {
                $q->where('invoices.due_date', '<', $now)
                    ->orWhereBetween('invoices.due_date', [$now, $tenDaysFromNow]);
            });
        }

        if ($selectedStatus === 'denied') {
            $query->where('status', 'denied');
        } elseif ($selectedStatus === 'pending_approval') {
            $query->where('status', 'submitted')
                ->whereHas('approvals', function ($q) {
                    $q->select('invoice_id')
                        ->selectRaw('COUNT(*) as approval_count')
                        ->groupBy('invoice_id')
                        ->having('approval_count', '>=', 1);
                });
        } elseif ($selectedStatus === 'submitted') {
            $query->where('status', 'submitted')
                ->whereHas('approvals', function ($q) {
                    $q->select('invoice_id')
                        ->selectRaw('COUNT(*) as approval_count')
                        ->groupBy('invoice_id')
                        ->having('approval_count', '<', 2);
                });
        } elseif ($selectedStatus === 'disbursed') {
            $query->where('status', 'disbursed')
                ->where('financing_status', 'financed');
        } elseif ($selectedStatus === 'closed') {
            $query->where('status', 'disbursed')
                ->where('financing_status', 'closed');
        } elseif ($selectedStatus === 'approved') {
            $query->where('status', 'approved')
                ->where('due_date', '>', now());
        } elseif (!is_null($selectedStatus)) {
            $query->where('invoices.status', $selectedStatus);
        }

        // Sorting options
        switch ($sortBy) {
            case 'asc_invoice_number':
                $query->orderBy('invoices.invoice_number', 'asc');
                break;
            case 'desc_invoice_number':
                $query->orderBy('invoices.invoice_number', 'desc');
                break;
            case 'asc_vendor':
                $query->orderBy('invoices.company_id', 'asc');
                break;
            case 'desc_vendor':
                $query->orderBy('invoices.company_id', 'desc');
                break;
            case 'asc_anchor':
                $query->orderBy('invoices.program_id', 'asc');
                break;
            case 'desc_anchor':
                $query->orderBy('invoices.program_id', 'desc');
                break;
            case 'asc_due_date':
                $query->orderBy('invoices.due_date', 'asc');
                break;
            case 'desc_due_date':
                $query->whereHas('paymentRequests')
                    ->orderBy('invoices.due_date', 'desc');
                break;
            case 'asc_date_requested':
                $subQuery = PaymentRequest::select('invoice_id', DB::raw('MIN(payment_request_date) as payment_request_date'))
                    ->groupBy('invoice_id');

                $query->leftJoinSub($subQuery, 'payment_requests', function ($join) {
                    $join->on('invoices.id', '=', 'payment_requests.invoice_id');
                })
                    ->select('invoices.*', 'payment_requests.payment_request_date')
                    ->orderBy('payment_requests.payment_request_date', 'asc');
                break;
            case 'desc_date_requested':
                $subQuery = PaymentRequest::select('invoice_id', DB::raw('MIN(payment_request_date) as payment_request_date'))
                    ->groupBy('invoice_id');

                $query->leftJoinSub($subQuery, 'payment_requests', function ($join) {
                    $join->on('invoices.id', '=', 'payment_requests.invoice_id');
                })
                    ->select('invoices.*', 'payment_requests.payment_request_date')
                    ->orderBy('payment_requests.payment_request_date', 'desc');
                break;

            case 'asc_expiry_date':
                $query->orderBy('invoices.due_date', 'asc');
                break;
            case 'desc_expiry_date':
                $query->orderBy('invoices.due_date', 'desc');
                break;
            case 'desc_amount':
                $query->orderBy('invoices.total_amount', 'desc');
                break;
            case 'asc_amount':
                $query->orderBy('invoices.total_amount', 'asc');
                break;
            case 'desc_created':
                $query->orderBy('invoices.created_at', 'desc');
                break;
            case 'asc_created':
                $query->orderBy('invoices.created_at', 'asc');
                break;
            default:
                $query->orderBy('invoices.' . $sortBy, $orderBy);
                break;
        }


        $invoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        foreach ($invoices as $invoice) {
            $invoice->amount = $invoice->total_amount;
            $invoice->discount_amount = $invoice->total_invoice_discount;
            $invoice->bank = optional($invoice->program->bank)->name ?? '';
        }

        $totalRequested = Invoice::whereHas('paymentRequests')->count();
        $totalExpired = Invoice::where('due_date', '<', $now)->count();

        return response()->json([
            'data' => DashboardInvoiceRequestResource::collection($invoices),
            'total' => $invoices->total(),
            'totalRequested' => $totalRequested,
            'totalExpired' => $totalExpired,
            'currentPage' => $invoices->currentPage(),
            'lastPage' => $invoices->lastPage(),
        ]);
    }

    public function requestedInvoicesExport(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $invoiceNumber = $request->query('invoice_number');
        $invoiceAmount = $request->query('invoice_amount');
        $dueDate = $request->query('due_date');
        $dateRequested = $request->query('date_requested');
        $expiryDate = $request->query('expiry_date');
        $vendor = $request->query('vendor');
        $anchor = $request->query('anchor');
        $bankSearch = $request->query('bank');
        $expired = $request->query('expired');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $sortBy = $request->query('sortBy', 'created_at');
        $orderBy = $request->query('orderBy', 'desc');
        $programTypeId = $request->query('program_type');

        $date = now()->format('Y-m-d');

        Excel::store(
            new RequestedInvoicesExport($searchQuery, $selectedStatus, $invoiceNumber, $invoiceAmount, $dueDate, $dateRequested, $expiryDate, $vendor, $anchor, $bankSearch, $expired, $startDate, $endDate, $sortBy, $orderBy, $programTypeId),
            'Requested_Invoices_' . $date . '.csv',
            'exports'
        );

        return Storage::disk('exports')->download('Requested_Invoices_' . $date . '.csv');
    }

    public function expiredInvoices(Request $request)
    {
        // Fetching query parameters
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $invoiceNumber = $request->query('invoice_number');
        $invoiceAmount = $request->query('invoice_amount');
        $dueDate = $request->query('due_date');
        $dateRequested = $request->query('date_requested');
        $expiryDate = $request->query('expiry_date');
        $vendor = $request->query('vendor');
        $anchor = $request->query('anchor');
        $bankSearch = $request->query('bank');
        $expired = $request->query('expired');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'due_date');
        $orderBy = $request->query('orderBy', 'desc');
        $programTypeId = $request->query('program_type');

        $expirationPeriod = Carbon::now()->subDay();

        $query = Invoice::with('program', 'company', 'invoiceDiscounts')
            ->where('due_date', '<', $expirationPeriod)
            ->whereIn('invoices.financing_status', ['financed']);

        if (!in_array($selectedStatus, ['denied', 'pending_checker', 'pending_maker'])) {
            $query->whereHas('paymentRequests');
        }

        // Other filters...
        if (!is_null($invoiceNumber)) {
            $query->where('invoice_number', 'like', '%' . $invoiceNumber . '%');
        }

        if (!is_null($searchQuery)) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('invoice_number', 'like', '%' . $searchQuery . '%')
                    ->orWhereHas('company', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', '%' . $searchQuery . '%');
                    });
            });
        }

        if (!is_null($invoiceAmount)) {
            $query->where('calculated_total_amount', str_replace(',', '', $invoiceAmount));
        }

        if (!is_null($dueDate)) {
            $query->whereDate('due_date', $dueDate);
        }

        if (!is_null($dateRequested)) {
            $query->whereHas('paymentRequests', function ($q) use ($dateRequested) {
                $q->whereDate('payment_requests.payment_request_date', '=', $dateRequested)
                    ->where('payment_requests.payment_request_date', '=', function ($subQuery) {
                        $subQuery->selectRaw('MIN(payment_request_date)')
                            ->from('payment_requests')
                            ->whereColumn('payment_requests.invoice_id', 'invoices.id');
                    });
            });
        }

        if (!is_null($vendor)) {
            $query->whereHas('company', function ($q) use ($vendor) {
                $q->where('name', 'like', '%' . $vendor . '%');
            });
        }

        if (!is_null($anchor)) {
            $query->whereHas('program', function ($q) use ($anchor) {
                $q->where('name', 'like', '%' . $anchor . '%');
            });
        }

        if (!is_null($bankSearch)) {
            $query->whereHas('program.bank', function ($q) use ($bankSearch) {
                $q->where('name', 'like', '%' . $bankSearch . '%');
            });
        }

        if (!is_null($programTypeId)) {
            $query->whereHas('program', function ($q) use ($programTypeId) {
                $q->where('program_type_id', $programTypeId)
                    ->where('is_published', 1);
            });
        }

        if (!is_null($dateRequested)) {
            $query->whereHas('paymentRequests', function ($q) use ($dateRequested) {
                $q->whereDate('payment_requests.payment_request_date', $dateRequested);
            });
        }

        if (!is_null($expiryDate)) {
            $query->whereDate('expiry_date', $expiryDate);
        }

        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }

        if (!is_null($selectedStatus)) {
            $query->where('invoices.status', $selectedStatus);
        }

        // Sorting options
        switch ($sortBy) {
            case 'asc_invoice_number':
                $query->orderBy('invoices.invoice_number', 'asc');
                break;
            case 'desc_invoice_number':
                $query->orderBy('invoices.invoice_number', 'desc');
                break;
            case 'asc_vendor':
                $query->orderBy('invoices.company_id', 'asc');
                break;
            case 'desc_vendor':
                $query->orderBy('invoices.company_id', 'desc');
                break;
            case 'asc_anchor':
                $query->orderBy('invoices.program_id', 'asc');
                break;
            case 'desc_anchor':
                $query->orderBy('invoices.program_id', 'desc');
                break;
            case 'asc_due_date':
                $query->orderBy('invoices.due_date', 'asc');
                break;
            case 'desc_due_date':
                $query->whereHas('paymentRequests')
                    ->orderBy('invoices.due_date', 'desc');
                break;
            case 'asc_date_requested':
                $subQuery = PaymentRequest::select('invoice_id', DB::raw('MIN(payment_request_date) as payment_request_date'))
                    ->groupBy('invoice_id');

                $query->leftJoinSub($subQuery, 'payment_requests', function ($join) {
                    $join->on('invoices.id', '=', 'payment_requests.invoice_id');
                })
                    ->select('invoices.*', 'payment_requests.payment_request_date')
                    ->orderBy('payment_requests.payment_request_date', 'asc');
                break;
            case 'desc_date_requested':
                $subQuery = PaymentRequest::select('invoice_id', DB::raw('MIN(payment_request_date) as payment_request_date'))
                    ->groupBy('invoice_id');

                $query->leftJoinSub($subQuery, 'payment_requests', function ($join) {
                    $join->on('invoices.id', '=', 'payment_requests.invoice_id');
                })
                    ->select('invoices.*', 'payment_requests.payment_request_date')
                    ->orderBy('payment_requests.payment_request_date', 'desc');
                break;

            case 'asc_expiry_date':
                $query->orderBy('invoices.due_date', 'asc');
                break;
            case 'desc_expiry_date':
                $query->orderBy('invoices.due_date', 'desc');
                break;
            case 'desc_amount':
                $query->orderBy('invoices.total_amount', 'desc');
                break;
            case 'asc_amount':
                $query->orderBy('invoices.total_amount', 'asc');
                break;
            case 'desc_created':
                $query->orderBy('invoices.created_at', 'desc');
                break;
            case 'asc_created':
                $query->orderBy('invoices.created_at', 'asc');
                break;
            default:
                $query->orderBy('invoices.' . $sortBy, $orderBy);
                break;
        }

        $expiredInvoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        foreach ($expiredInvoices as $invoice) {
            $invoice->status = 'Past Due';
            $invoice->amount = $invoice->total_amount;
            $invoice->discount_amount = $invoice->total_invoice_discount;
            $invoice->bank = optional($invoice->program->bank)->name ?? '';
        }

        $totalExpired = Invoice::where('due_date', '<', $expirationPeriod)->count();

        return response()->json([
            'data' => DashboardInvoiceRequestResource::collection($expiredInvoices),
            'total' => $expiredInvoices->total(),
            'totalExpired' => $totalExpired,
            'currentPage' => $expiredInvoices->currentPage(),
            'lastPage' => $expiredInvoices->lastPage(),
        ]);
    }

    public function expiredInvoicesExport(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $invoiceNumber = $request->query('invoice_number');
        $invoiceAmount = $request->query('invoice_amount');
        $dueDate = $request->query('due_date');
        $dateRequested = $request->query('date_requested');
        $expiryDate = $request->query('expiry_date');
        $vendor = $request->query('vendor');
        $anchor = $request->query('anchor');
        $bankSearch = $request->query('bank');
        $expired = $request->query('expired');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $sortBy = $request->query('sortBy', 'due_date');
        $orderBy = $request->query('orderBy', 'desc');
        $programTypeId = $request->query('program_type');

        $date = now()->format('Y-m-d');

        Excel::store(
            new ExpiredInvoicesReport($searchQuery, $selectedStatus, $invoiceNumber, $invoiceAmount, $dueDate, $dateRequested, $expiryDate, $vendor, $anchor, $bankSearch, $expired, $startDate, $endDate, $sortBy, $orderBy, $programTypeId),
            'Expired_Invoices_' . $date . '.csv',
            'exports'
        );

        return Storage::disk('exports')->download('Expired_Invoices_' . $date . '.csv');
    }

    public function invoiceReports()
    {
        $all_banks = Bank::select('id', 'name')->get();
        $banks[] = ['value' => 'all', 'title' => 'All Banks'];
        foreach ($all_banks as $bank) {
            $banks[] = [
                'value' => $bank->id,
                'title' => $bank->name,
            ];
        }

        $allInvoicesCount = Invoice::count();

        $totalInvoiceAmount = Invoice::sum('calculated_total_amount');
        $activeInvoicesCount = Invoice::whereHas('paymentRequests')->count();
        $totalApprovedInvoiceAmount = Invoice::whereHas('paymentRequests')->sum('calculated_total_amount');

        $inactiveInvoicesCount = Invoice::whereDoesntHave('paymentRequests')->count();
        $totalInactiveInvoiceAmount = Invoice::whereDoesntHave('paymentRequests')->sum('calculated_total_amount');

        $activePercentage = $allInvoicesCount > 0 ? ($activeInvoicesCount / $allInvoicesCount) * 100 : 0;
        $inactivePercentage = $allInvoicesCount > 0 ? ($inactiveInvoicesCount / $allInvoicesCount) * 100 : 0;

        // Calculate discount, penal and fees over the past year
        $discount_income_series_data = [];

        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = Carbon::today()
                ->startOfMonth()
                ->subMonth($i);

            array_push($months, $month);
        }

        // Calculate Revenue
        $total_revenue = 0;
        $total_revenue = CbsTransaction::where('status', 'Successful')
            ->whereIn('transaction_type', [CbsTransaction::ACCRUAL_POSTED_INTEREST, CbsTransaction::FEES_CHARGES])
            ->whereHas('paymentRequest', function ($query) {
                $query->whereHas('invoice', function ($query) {
                    $query->where('financing_status', 'closed');
                });
            })
            ->sum('amount');

        $total_requested_amount = 0;
        $total_requested_amount = CbsTransaction::where('status', 'Created')
            ->whereIn('transaction_type', [CbsTransaction::PAYMENT_DISBURSEMENT, CbsTransaction::ACCRUAL_POSTED_INTEREST, CbsTransaction::FEES_CHARGES])
            ->whereHas('paymentRequest', function ($query) {
                $query->whereHas('invoice', function ($query) {
                    $query->whereIn('financing_status', ['submitted']);
                });
            })
            ->sum('amount');

        $total_disbursed_amount = 0;
        $total_disbursed_amount = CbsTransaction::where('status', 'Successful')
            ->whereIn('transaction_type', [CbsTransaction::PAYMENT_DISBURSEMENT, CbsTransaction::ACCRUAL_POSTED_INTEREST, CbsTransaction::FEES_CHARGES])
            ->whereHas('paymentRequest', function ($query) {
                $query->whereHas('invoice', function ($query) {
                    $query->whereIn('financing_status', ['financed']);
                });
            })
            ->sum('amount');

        $total_discount_amount = 0;
        $total_discount_amount = CbsTransaction::where('status', 'Successful')
            ->whereIn('transaction_type', [CbsTransaction::ACCRUAL_POSTED_INTEREST])
            ->whereHas('paymentRequest', function ($query) {
                $query->whereHas('invoice', function ($query) {
                    $query->whereIn('financing_status', ['financed', 'closed']);
                });
            })
            ->whereBetween('created_at', [
                now()
                  ->subYears(30)
                  ->startOfYear(),
                now(),
              ])
            ->sum('amount');

        // Data to be returned
        $data = [
            'revenue' => number_format(($total_revenue), 2),
            'totalInvoiceAmount' => number_format($totalInvoiceAmount, 2),
            'activePercentage' => $activePercentage,
            'inactivePercentage' => $inactivePercentage,
            'totalApprovedInvoiceAmount' => number_format($totalApprovedInvoiceAmount, 2),
            'totalInactiveInvoiceAmount' => number_format($totalInactiveInvoiceAmount, 2),
            'approvedPercentage' => $allInvoicesCount > 0 ? ($totalApprovedInvoiceAmount / $totalInvoiceAmount) * 100 : 0,
            'totaldiscount' => $total_discount_amount,
            'totalDisbursed' => $total_disbursed_amount ?? 0,
            'totalDrawdown' => $total_requested_amount ?? 0,
            'banks' => $banks,
            'discount_income_series_data' => $discount_income_series_data,
        ];

        return response()->json($data);
    }

    public function requestsTracker(Request $request)
    {
        $all_banks = Bank::select('id', 'name')->get();
        $banks[] = ['value' => 'all', 'title' => 'All Banks'];
        foreach ($all_banks as $bank) {
            $banks[] = [
                'value' => $bank->id,
                'title' => $bank->name,
            ];
        }

        $selected_bank = $request->query('bank');
        $selected_product_type = $request->query('product_type');
        $selected_duration = $request->query('duration');

        $total_invoices_count = Invoice::whereHas('paymentRequests')
            ->whereIn('financing_status', ['submitted', 'financed', 'disbursed'])
            ->when($selected_bank && $selected_bank != 'all', function ($query) use ($selected_bank) {
                $query->whereHas('program', function ($query) use ($selected_bank) {
                    $query->where('bank_id', $selected_bank);
                });
            })
            ->when($selected_product_type && $selected_product_type != '', function ($query) use ($selected_product_type) {
                switch ($selected_product_type) {
                    case 'vendor_financing':
                        $query->whereHas('program', function ($query) {
                            $query->whereHas('programCode', function ($query) {
                                $query->where('name', Program::VENDOR_FINANCING_RECEIVABLE);
                            });
                        });
                        break;
                    case 'factoring':
                        $query->whereHas('program', function ($query) {
                            $query->whereHas('programCode', function ($query) {
                                $query->whereIn('name', [Program::FACTORING_WITH_RECOURSE, Program::FACTORING_WITHOUT_RECOURSE]);
                            });
                        });
                        break;
                    case 'dealer_financing':
                        $query->whereHas('program', function ($query) {
                            $query->whereHas('programType', function ($query) {
                                $query->where('name', Program::DEALER_FINANCING);
                            });
                        });
                        break;
                    default:
                        # code...
                        break;
                }
            })
            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration) {
                switch ($selected_duration) {
                    case 'today':
                        $query->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()]);
                        break;
                    case 'this_month':
                        $query->whereBetween('created_at', [now()->startOfMonth(), now()]);
                        break;
                    case 'last_month':
                        $query->whereBetween('created_at', [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()]);
                        break;
                    case 'last_60_days':
                        $query->whereBetween('created_at', [now()->subDays(59), now()]);
                        break;
                    case 'last_90_days':
                        $query->whereBetween('created_at', [now()->subDays(89), now()]);
                        break;
                    case 'this_year':
                        $query->whereBetween('created_at', [now()->startOfYear(), now()]);
                        break;
                    case 'last_year':
                        $query->whereBetween('created_at', [now()->subYear()->startOfYear(), now()->subYear()->endOfYear()]);
                        break;
                    case 'last_5_years':
                        $query->whereBetween('created_at', [now()->subYears(4), now()]);
                        break;
                    case 'last_10_years':
                        $query->whereBetween('created_at', [now()->subYears(9), now()]);
                        break;
                    default:
                        # code...
                        break;
                }
            })
            ->count();

        $total_requested_invoices_count = Invoice::where('financing_status', 'submitted')
            ->when($selected_bank && $selected_bank != 'all', function ($query) use ($selected_bank) {
                $query->whereHas('program', function ($query) use ($selected_bank) {
                    $query->where('bank_id', $selected_bank);
                });
            })
            ->when($selected_product_type && $selected_product_type != '', function ($query) use ($selected_product_type) {
                switch ($selected_product_type) {
                    case 'vendor_financing':
                        $query->whereHas('program', function ($query) {
                            $query->whereHas('programCode', function ($query) {
                                $query->where('name', Program::VENDOR_FINANCING_RECEIVABLE);
                            });
                        });
                        break;
                    case 'factoring':
                        $query->whereHas('program', function ($query) {
                            $query->whereHas('programCode', function ($query) {
                                $query->whereIn('name', [Program::FACTORING_WITH_RECOURSE, Program::FACTORING_WITHOUT_RECOURSE]);
                            });
                        });
                        break;
                    case 'dealer_financing':
                        $query->whereHas('program', function ($query) {
                            $query->whereHas('programType', function ($query) {
                                $query->where('name', Program::DEALER_FINANCING);
                            });
                        });
                        break;
                    default:
                        # code...
                        break;
                }
            })
            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration) {
                $query->whereHas('paymentRequests', function ($query) use ($selected_duration) {
                    switch ($selected_duration) {
                        case 'today':
                            $query->whereBetween('payment_request_date', [now()->startOfDay()->format('Y-m-d'), now()->endOfDay()->format('Y-m-d')]);
                            break;
                        case 'this_month':
                            $query->whereBetween('payment_request_date', [now()->startOfMonth()->format('Y-m-d'), now()->format('Y-m-d')]);
                            break;
                        case 'last_month':
                            $query->whereBetween('payment_request_date', [now()->subMonth()->startOfMonth()->format('Y-m-d'), now()->subMonth()->endOfMonth()->format('Y-m-d')]);
                            break;
                        case 'last_60_days':
                            $query->whereBetween('payment_request_date', [now()->subDays(59)->format('Y-m-d'), now()->format('Y-m-d')]);
                            break;
                        case 'last_90_days':
                            $query->whereBetween('payment_request_date', [now()->subDays(89)->format('Y-m-d'), now()->format('Y-m-d')]);
                            break;
                        case 'this_year':
                            $query->whereBetween('payment_request_date', [now()->startOfYear()->format('Y-m-d'), now()->format('Y-m-d')]);
                            break;
                        case 'last_year':
                            $query->whereBetween('payment_request_date', [now()->subYear()->startOfYear()->format('Y-m-d'), now()->subYear()->endOfYear()->format('Y-m-d')]);
                            break;
                        case 'last_5_years':
                            $query->whereBetween('payment_request_date', [now()->subYears(4)->format('Y-m-d'), now()->format('Y-m-d')]);
                            break;
                        case 'last_10_years':
                            $query->whereBetween('payment_request_date', [now()->subYears(9)->format('Y-m-d'), now()->format('Y-m-d')]);
                            break;
                        default:
                            # code...
                            break;
                    }
                });
            })
            ->count();

        $total_approved_invoices_count = Invoice::whereIn('financing_status', ['financed'])
            ->when($selected_bank && $selected_bank != 'all', function ($query) use ($selected_bank) {
                $query->whereHas('program', function ($query) use ($selected_bank) {
                    $query->where('bank_id', $selected_bank);
                });
            })
            ->when($selected_product_type && $selected_product_type != '', function ($query) use ($selected_product_type) {
                switch ($selected_product_type) {
                    case 'vendor_financing':
                        $query->whereHas('program', function ($query) {
                            $query->whereHas('programCode', function ($query) {
                                $query->where('name', Program::VENDOR_FINANCING_RECEIVABLE);
                            });
                        });
                        break;
                    case 'factoring':
                        $query->whereHas('program', function ($query) {
                            $query->whereHas('programCode', function ($query) {
                                $query->whereIn('name', [Program::FACTORING_WITH_RECOURSE, Program::FACTORING_WITHOUT_RECOURSE]);
                            });
                        });
                        break;
                    case 'dealer_financing':
                        $query->whereHas('program', function ($query) {
                            $query->whereHas('programType', function ($query) {
                                $query->where('name', Program::DEALER_FINANCING);
                            });
                        });
                        break;
                    default:
                        # code...
                        break;
                }
            })
            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration) {
                $query->whereHas('paymentRequests', function ($query) use ($selected_duration) {
                    switch ($selected_duration) {
                        case 'today':
                            $query->whereBetween('payment_request_date', [now()->startOfDay()->format('Y-m-d'), now()->endOfDay()->format('Y-m-d')]);
                            break;
                        case 'this_month':
                            $query->whereBetween('payment_request_date', [now()->startOfMonth()->format('Y-m-d'), now()->format('Y-m-d')]);
                            break;
                        case 'last_month':
                            $query->whereBetween('payment_request_date', [now()->subMonth()->startOfMonth()->format('Y-m-d'), now()->subMonth()->endOfMonth()->format('Y-m-d')]);
                            break;
                        case 'last_60_days':
                            $query->whereBetween('payment_request_date', [now()->subDays(59)->format('Y-m-d'), now()->format('Y-m-d')]);
                            break;
                        case 'last_90_days':
                            $query->whereBetween('payment_request_date', [now()->subDays(89)->format('Y-m-d'), now()->format('Y-m-d')]);
                            break;
                        case 'this_year':
                            $query->whereBetween('payment_request_date', [now()->startOfYear()->format('Y-m-d'), now()->format('Y-m-d')]);
                            break;
                        case 'last_year':
                            $query->whereBetween('payment_request_date', [now()->subYear()->startOfYear()->format('Y-m-d'), now()->subYear()->endOfYear()->format('Y-m-d')]);
                            break;
                        case 'last_5_years':
                            $query->whereBetween('payment_request_date', [now()->subYears(4)->format('Y-m-d'), now()->format('Y-m-d')]);
                            break;
                        case 'last_10_years':
                            $query->whereBetween('payment_request_date', [now()->subYears(9)->format('Y-m-d'), now()->format('Y-m-d')]);
                            break;
                        default:
                            # code...
                            break;
                    }
                });
            })
            ->count();

        $total_disbursed_count = Invoice::whereIn('financing_status', ['disbursed'])
            ->when($selected_bank && $selected_bank != 'all', function ($query) use ($selected_bank) {
                $query->whereHas('program', function ($query) use ($selected_bank) {
                    $query->where('bank_id', $selected_bank);
                });
            })
            ->when($selected_product_type && $selected_product_type != '', function ($query) use ($selected_product_type) {
                switch ($selected_product_type) {
                    case 'vendor_financing':
                        $query->whereHas('program', function ($query) {
                            $query->whereHas('programCode', function ($query) {
                                $query->where('name', Program::VENDOR_FINANCING_RECEIVABLE);
                            });
                        });
                        break;
                    case 'factoring':
                        $query->whereHas('program', function ($query) {
                            $query->whereHas('programCode', function ($query) {
                                $query->whereIn('name', [Program::FACTORING_WITH_RECOURSE, Program::FACTORING_WITHOUT_RECOURSE]);
                            });
                        });
                        break;
                    case 'dealer_financing':
                        $query->whereHas('program', function ($query) {
                            $query->whereHas('programType', function ($query) {
                                $query->where('name', Program::DEALER_FINANCING);
                            });
                        });
                        break;
                    default:
                        # code...
                        break;
                }
            })
            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration) {
                switch ($selected_duration) {
                    case 'today':
                        $query->whereBetween('created_at', [now()->startOfDay()->format('Y-m-d'), now()->endOfDay()->format('Y-m-d')]);
                        break;
                    case 'this_month':
                        $query->whereBetween('created_at', [now()->startOfMonth()->format('Y-m-d'), now()->format('Y-m-d')]);
                        break;
                    case 'last_month':
                        $query->whereBetween('created_at', [now()->subMonth()->startOfMonth()->format('Y-m-d'), now()->subMonth()->endOfMonth()->format('Y-m-d')]);
                        break;
                    case 'last_60_days':
                        $query->whereBetween('created_at', [now()->subDays(59)->format('Y-m-d'), now()->format('Y-m-d')]);
                        break;
                    case 'last_90_days':
                        $query->whereBetween('created_at', [now()->subDays(89)->format('Y-m-d'), now()->format('Y-m-d')]);
                        break;
                    case 'this_year':
                        $query->whereBetween('created_at', [now()->startOfYear()->format('Y-m-d'), now()->format('Y-m-d')]);
                        break;
                    case 'last_year':
                        $query->whereBetween('created_at', [now()->subYear()->startOfYear()->format('Y-m-d'), now()->subYear()->endOfYear()->format('Y-m-d')]);
                        break;
                    case 'last_5_years':
                        $query->whereBetween('created_at', [now()->subYears(4)->format('Y-m-d'), now()->format('Y-m-d')]);
                        break;
                    case 'last_10_years':
                        $query->whereBetween('created_at', [now()->subYears(9)->format('Y-m-d'), now()->format('Y-m-d')]);
                        break;
                    default:
                        # code...
                        break;
                }
            })
            ->count();

        $data = [
            'totalDisbursed' => $total_disbursed_amount ?? 0,
            'totalDrawdown' => $total_requested_amount ?? 0,
            'disbursedPercentage' => $total_invoices_count > 0 ? $total_disbursed_count / $total_invoices_count * 100 : 0,
            'totalInvoices' => $total_invoices_count,
            'totalDisbursedCount' => $total_disbursed_count,
            'invoicesRequested' => $total_requested_invoices_count,
            'invoicesApproved' => $total_approved_invoices_count,
            'banks' => $banks,
        ];

        return response()->json($data);
    }

    public function revenue(Request $request)
    {
        $selected_bank = $request->query('bank');
        $selected_product_type = $request->query('product_type');
        $selected_duration = $request->query('duration');

        $total_revenue = 0;
        $total_revenue = CbsTransaction::where('status', 'Successful')
            ->when($selected_bank && $selected_bank != 'all', function ($query) use ($selected_bank) {
                $query->where('bank_id', $selected_bank);
            })
            ->when($selected_product_type && $selected_product_type != '', function ($query) use ($selected_product_type) {
                switch ($selected_product_type) {
                    case 'vendor_financing':
                        $query->whereHas('paymentRequest', function ($query) {
                            $query->whereHas('invoice', function ($query) {
                                $query->whereHas('program', function ($query) {
                                    $query->whereHas('programCode', function ($query) {
                                        $query->where('name', Program::VENDOR_FINANCING_RECEIVABLE);
                                    });
                                });
                            });
                        });
                        break;
                    case 'factoring':
                        $query->whereHas('paymentRequest', function ($query) {
                            $query->whereHas('invoice', function ($query) {
                                $query->whereHas('program', function ($query) {
                                    $query->whereHas('programCode', function ($query) {
                                        $query->whereIn('name', [Program::FACTORING_WITH_RECOURSE, Program::FACTORING_WITHOUT_RECOURSE]);
                                    });
                                });
                            });
                        });
                        break;
                    case 'dealer_financing':
                        $query->whereHas('paymentRequest', function ($query) {
                            $query->whereHas('invoice', function ($query) {
                                $query->whereHas('program', function ($query) {
                                    $query->whereHas('programType', function ($query) {
                                        $query->where('name', Program::DEALER_FINANCING);
                                    });
                                });
                            });
                        });
                        break;
                    default:
                        # code...
                        break;
                }
            })
            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration) {
                switch ($selected_duration) {
                    case 'today':
                        $query->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()]);
                        break;
                    case 'this_month':
                        $query->whereBetween('created_at', [now()->startOfMonth(), now()]);
                        break;
                    case 'last_month':
                        $query->whereBetween('created_at', [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()]);
                        break;
                    case 'last_60_days':
                        $query->whereBetween('created_at', [now()->subDays(60), now()]);
                        break;
                    case 'last_90_days':
                        $query->whereBetween('created_at', [now()->subDays(90), now()]);
                        break;
                    case 'this_year':
                        $query->whereBetween('created_at', [now()->startOfYear(), now()]);
                        break;
                    case 'last_year':
                        $query->whereBetween('created_at', [now()->subYear()->startOfYear(), now()->subYear()->endOfYear()]);
                        break;
                    case 'last_5_years':
                        $query->whereBetween('created_at', [now()->subYears(5), now()]);
                        break;
                    case 'last_10_years':
                        $query->whereBetween('created_at', [now()->subYears(10), now()]);
                        break;
                    default:
                        # code...
                        break;
                }
            })
            ->whereIn('transaction_type', [CbsTransaction::ACCRUAL_POSTED_INTEREST, CbsTransaction::FEES_CHARGES])
            ->sum('amount');

        // Data to be returned
        $data = [
            'revenue' => number_format(($total_revenue), 2),
        ];

        return response()->json($data);
    }

    public function earningReports($period = 'this_month', $product_type = 'all', $bank = 'all')
    {
        $total_earnings = 0;
        $total_requested_amount = 0;
        $total_fees_amount = 0;
        $total_disbursed_amount = 0;
        $total_discount_amount = 0;

        switch ($period) {
            case 'today':
                $startDate = Carbon::now()->startOfDay();
                $endDate = Carbon::now()->endOfDay();
                break;
            case 'yesterday':
                $startDate = Carbon::yesterday()->startOfDay();
                $endDate = Carbon::yesterday()->endOfDay();
                break;
            case 'this_week':
                $startDate = Carbon::now()->startOfWeek();
                $endDate = Carbon::now();
                break;
            case 'last_week':
                $startDate = Carbon::now()->subWeek()->startOfWeek();
                $endDate = Carbon::now()->subWeek()->endOfWeek();
                break;
            case 'last_thirty_days':
                $startDate = Carbon::now()->subDays(30)->startOfDay();
                $endDate = Carbon::now();
                break;
            case 'last_sixty_days':
                $startDate = Carbon::now()->subDays(60)->startOfDay();
                $endDate = Carbon::now();
                break;
            case 'last_ninety_days':
                $startDate = Carbon::now()->subDays(90)->startOfDay();
                $endDate = Carbon::now();
                break;
            case 'this_month':
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now();
                break;
            case 'last_month':
                $startDate = Carbon::now()->subMonth()->startOfMonth();
                $endDate = Carbon::now()->subMonth()->endOfMonth();
                break;
            case 'this_year':
                $startDate = Carbon::now()->startOfYear();
                $endDate = Carbon::now();
                break;
            case 'last_year':
                $startDate = Carbon::now()->subYear()->startOfYear();
                $endDate = Carbon::now()->subYear()->endOfYear();
                break;
            case 'last_five_years':
                $startDate = Carbon::now()->subYears(5)->startOfYear()->format('Y-m-d H:i:s');
                $endDate = Carbon::now()->format('Y-m-d H:i:s');
                break;
            case 'last_ten_years':
                $startDate = Carbon::now()->subYears(10)->startOfYear();
                $endDate = Carbon::now();
                break;

            default:
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now();
                break;
        }

        if ($product_type == 'all') {
            $total_earnings = CbsTransaction::where('status', 'Successful')
                ->when($bank && $bank != 'all', function ($query) use ($bank) {
                    $query->where('bank_id', $bank);
                })
                ->whereIn('transaction_type', [CbsTransaction::ACCRUAL_POSTED_INTEREST, CbsTransaction::FEES_CHARGES])
                // ->whereHas('paymentRequest', function ($query) {
                //     $query->whereHas('invoice', function ($query) {
                //         $query->whereIn('financing_status', ['closed']);
                //     });
                // })
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('amount');

            $total_requested_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                ->when($bank && $bank != 'all', function ($query) use ($bank) {
                    $query->where('bank_id', $bank);
                })
                ->whereIn('transaction_type', [CbsTransaction::PAYMENT_DISBURSEMENT, CbsTransaction::ACCRUAL_POSTED_INTEREST, CbsTransaction::FEES_CHARGES])
                // ->whereHas('paymentRequest', function ($query) {
                //     $query->whereHas('invoice', function ($query) {
                //         $query->whereIn('financing_status', ['financed', 'closed', 'submitted']);
                //     });
                // })
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('amount');

            $total_fees_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                ->when($bank && $bank != 'all', function ($query) use ($bank) {
                    $query->where('bank_id', $bank);
                })
                ->whereIn('transaction_type', [CbsTransaction::FEES_CHARGES])
                // ->whereHas('paymentRequest', function ($query) {
                //     $query->whereHas('invoice', function ($query) {
                //         $query->whereIn('financing_status', ['financed', 'closed']);
                //     });
                // })
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('amount');

            $total_disbursed_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                ->when($bank && $bank != 'all', function ($query) use ($bank) {
                    $query->where('bank_id', $bank);
                })
                ->whereIn('transaction_type', [CbsTransaction::PAYMENT_DISBURSEMENT])
                // ->whereHas('paymentRequest', function ($query) {
                //     $query->whereHas('invoice', function ($query) {
                //         $query->whereIn('financing_status', ['financed', 'closed']);
                //     });
                // })
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('amount');

            $total_discount_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                ->when($bank && $bank != 'all', function ($query) use ($bank) {
                    $query->where('bank_id', $bank);
                })
                ->whereIn('transaction_type', [CbsTransaction::ACCRUAL_POSTED_INTEREST])
                // ->whereHas('paymentRequest', function ($query) {
                //     $query->whereHas('invoice', function ($query) {
                //         $query->whereIn('financing_status', ['financed', 'closed']);
                //     });
                // })
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('amount');
        } else {
            if ($product_type == 'vendor_financing') {
                $total_earnings = CbsTransaction::where('status', 'Successful')
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::ACCRUAL_POSTED_INTEREST, CbsTransaction::FEES_CHARGES])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->where('name', Program::VENDOR_FINANCING_RECEIVABLE);
                                });
                            });
                            // ->whereIn('financing_status', ['closed']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');

                $total_requested_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::PAYMENT_DISBURSEMENT, CbsTransaction::ACCRUAL_POSTED_INTEREST, CbsTransaction::FEES_CHARGES])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->where('name', Program::VENDOR_FINANCING_RECEIVABLE);
                                });
                            });
                            // ->whereIn('financing_status', ['financed', 'closed', 'submitted']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');

                $total_fees_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::FEES_CHARGES])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->where('name', Program::VENDOR_FINANCING_RECEIVABLE);
                                });
                            });
                            // ->whereIn('financing_status', ['financed', 'closed']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');

                $total_disbursed_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::PAYMENT_DISBURSEMENT])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->where('name', Program::VENDOR_FINANCING_RECEIVABLE);
                                });
                            });
                            // ->whereIn('financing_status', ['financed', 'closed']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');

                $total_discount_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::ACCRUAL_POSTED_INTEREST])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->where('name', Program::VENDOR_FINANCING_RECEIVABLE);
                                });
                            });
                            // ->whereIn('financing_status', ['financed', 'closed']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');
            } elseif ($product_type == 'factoring') {
                $total_earnings = CbsTransaction::where('status', 'Successful')
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::ACCRUAL_POSTED_INTEREST, CbsTransaction::FEES_CHARGES])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->whereIn('name', [Program::FACTORING_WITH_RECOURSE, Program::FACTORING_WITHOUT_RECOURSE]);
                                });
                            });
                            // ->whereIn('financing_status', ['closed']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');

                $total_requested_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::PAYMENT_DISBURSEMENT, CbsTransaction::ACCRUAL_POSTED_INTEREST, CbsTransaction::FEES_CHARGES])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->whereIn('name', [Program::FACTORING_WITH_RECOURSE, Program::FACTORING_WITHOUT_RECOURSE]);
                                });
                            });
                            // ->whereIn('financing_status', ['financed', 'closed', 'submitted']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');

                $total_fees_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::FEES_CHARGES])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->whereIn('name', [Program::FACTORING_WITH_RECOURSE, Program::FACTORING_WITHOUT_RECOURSE]);
                                });
                            });
                            // ->whereIn('financing_status', ['financed', 'closed']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');

                $total_disbursed_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::PAYMENT_DISBURSEMENT])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->whereIn('name', [Program::FACTORING_WITH_RECOURSE, Program::FACTORING_WITHOUT_RECOURSE]);
                                });
                            });
                            // ->whereIn('financing_status', ['financed', 'closed']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');

                $total_discount_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::ACCRUAL_POSTED_INTEREST])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->whereIn('name', [Program::FACTORING_WITH_RECOURSE, Program::FACTORING_WITHOUT_RECOURSE]);
                                });
                            });
                            // ->whereIn('financing_status', ['financed', 'closed']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');
            } elseif ($product_type == 'dealer_financing') {
                $total_earnings = CbsTransaction::where('status', 'Successful')
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::ACCRUAL_POSTED_INTEREST, CbsTransaction::FEES_CHARGES])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->where('name', Program::DEALER_FINANCING);
                                });
                            });
                            // ->whereIn('financing_status', ['closed']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');

                $total_requested_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::PAYMENT_DISBURSEMENT, CbsTransaction::ACCRUAL_POSTED_INTEREST, CbsTransaction::FEES_CHARGES])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->where('name', Program::DEALER_FINANCING);
                                });
                            });
                            // ->whereIn('financing_status', ['financed', 'closed', 'submitted']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');

                $total_fees_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::FEES_CHARGES])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->where('name', Program::DEALER_FINANCING);
                                });
                            });
                            // ->whereIn('financing_status', ['financed', 'closed']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');

                $total_disbursed_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::PAYMENT_DISBURSEMENT])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->where('name', Program::DEALER_FINANCING);
                                });
                            });
                            // ->whereIn('financing_status', ['financed', 'closed']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');

                $total_discount_amount = CbsTransaction::whereIn('status', ['Created', 'Successful'])
                    ->when($bank && $bank != 'all', function ($query) use ($bank) {
                        $query->where('bank_id', $bank);
                    })
                    ->whereIn('transaction_type', [CbsTransaction::ACCRUAL_POSTED_INTEREST])
                    ->whereHas('paymentRequest', function ($query) {
                        $query->whereHas('invoice', function ($query) {
                            $query->whereHas('program', function ($query) {
                                $query->whereHas('programCode', function ($query) {
                                    $query->where('name', Program::DEALER_FINANCING);
                                });
                            });
                            // ->whereIn('financing_status', ['financed', 'closed']);
                        });
                    })
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->sum('amount');
            }
        }

        return response()->json([
            'total_earnings' => $total_earnings,
            'total_requested_amount' => $total_requested_amount,
            'total_fees_amount' => $total_fees_amount,
            'total_disbursed_amount' => $total_disbursed_amount,
            'total_discount_amount' => $total_discount_amount,
        ]);
    }

    public function anchorReports(Request $request)
    {
        $programs = AllProgramResource::collection(Program::all());

        return response()->json($programs);
    }

    public function statistics(Request $request)
    {
        $anchor = Company::count();
        $banks = Bank::count();
        $programs = Program::count();

        $buyer_role = ProgramRole::where('name', 'buyer')->first();
        $buyers = ProgramCompanyRole::where('role_id', $buyer_role->id)->pluck('company_id')->unique()->count();
        $vendor_role = ProgramRole::where('name', 'vendor')->first();
        $vendors = ProgramCompanyRole::where('role_id', $vendor_role->id)->pluck('company_id')->unique()->count();
        $dealer_role = ProgramRole::where('name', 'dealer')->first();
        $dealers = ProgramCompanyRole::where('role_id', $dealer_role->id)->pluck('company_id')->unique()->count();

        $allinvoices = Invoice::count();
        $approvedInvoices = Invoice::whereIn('financing_status', ['financed', 'disbursed', 'closed'])
            ->count();

        $approvedPercentage = 0;
        if ($approvedInvoices > 0 && $allinvoices > 0) {
            $approvedPercentage = ($approvedInvoices / $allinvoices) * 100;
        }

        $program_limit = Program::where('account_status', 'active')
            ->where('limit_expiry_date', '>', Carbon::now())
            ->sum('program_limit');

        $companies_total_limit = ProgramVendorConfiguration::sum('sanctioned_limit');

        // $closedInvoices = InvoiceResource::collection(Invoice::where('financing_status', 'closed')->get());
        // foreach ($closedInvoices as $closed_invoice) {
        //     $totalDiscount += $closed_invoice->discount;
        // }

        $totalDiscount = CbsTransaction::where('status', 'Successful')
            ->where('transaction_type', CbsTransaction::ACCRUAL_POSTED_INTEREST)
            // ->whereHas('paymentRequest', function ($query) {
            //     $query->whereHas('invoice', function ($query) {
            //         $query->where('financing_status', 'closed');
            //     });
            // })
            ->sum('amount');

        $months = [];
        for ($i = 6; $i >= 0; $i--) {
            $month = Carbon::today()
                ->startOfMonth()
                ->subMonth($i);

            array_push($months, $month);
        }

        $discount_income_series_data = [];

        foreach ($months as $key => $month) {
            $discount_amount_per_month = CbsTransaction::where('status', 'Successful')
            ->where('transaction_type', CbsTransaction::ACCRUAL_POSTED_INTEREST)
            // ->whereHas('paymentRequest', function ($query) {
            //     $query->whereHas('invoice', function ($query) {
            //         $query->where('financing_status', 'closed');
            //     });
            // })
            ->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()])
            ->sum('amount');

            array_push($discount_income_series_data, ceil($discount_amount_per_month));
        }

        $data = [
            'anchors' => $anchor,
            'vendors' => $vendors,
            'dealers' => $dealers,
            'banks' => $banks,
            'buyers' => $buyers,
            'programs' => $programs,
            'total_invoices' => $allinvoices,
            'approved_invoices' => $approvedPercentage,
            'totaldiscount' => $totalDiscount,
            'program_limit' => $program_limit,
            'companies_total_limit' => $companies_total_limit,
            'discount_income_series_data' => $discount_income_series_data,
        ];

        return response()->json($data, 200);
    }

    public function DFInvoices(Request $request)
    {
        // Retrieve query parameters
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $invoiceNumber = $request->query('invoice_number');
        $invoiceAmount = $request->query('invoice_amount');
        $dueDate = $request->query('due_date');
        $dateRequested = $request->query('date_requested');
        $expiryDate = $request->query('expiry_date');
        $vendor = $request->query('vendor');
        $anchor = $request->query('anchor');
        $bankSearch = $request->query('bank');
        $expired = $request->query('expired');
        $startDate = $request->query('start_date'); // Start date filter
        $endDate = $request->query('end_date'); // End date filter
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'created_at'); // Default sort by 'created_at'
        $orderBy = $request->query('orderBy', 'desc'); // Default order is descending
        $programTypeId = 2;

        // Initialize query with relationships
        $query = Invoice::with(['program', 'company', 'invoiceDiscounts'])
            ->where('status', 'approved')
            ->whereDate('due_date', '>', now())
            ->doesntHave('paymentRequests');

        // Filter based on program type and publication status
        $query->whereHas('program', function ($q) use ($programTypeId) {
            $q->where('program_type_id', $programTypeId)
                ->where('is_published', 1);
        });

        // Additional filters
        if ($invoiceNumber) {
            $query->where('invoice_number', 'like', '%' . $invoiceNumber . '%');
        }

        if ($searchQuery) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('invoice_number', 'like', '%' . $searchQuery . '%')
                    ->orWhereHas('company', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', '%' . $searchQuery . '%');
                    });
            });
        }

        if ($invoiceAmount) {
            $query->where('total_amount', $invoiceAmount);
        }

        if ($dueDate) {
            $query->whereDate('due_date', $dueDate);
        }

        if ($dateRequested) {
            $query->whereDate('created_at', $dateRequested);
        }

        if ($vendor) {
            $query->whereHas('company', function ($q) use ($vendor) {
                $q->where('name', 'like', '%' . $vendor . '%');
            });
        }

        if ($anchor) {
            $query->whereHas('program', function ($q) use ($anchor) {
                $q->where('name', 'like', '%' . $anchor . '%');
            });
        }

        if ($bankSearch) {
            $query->whereHas('program.bank', function ($q) use ($bankSearch) {
                $q->where('name', 'like', '%' . $bankSearch . '%');
            });
        }

        if ($expiryDate) {
            $query->whereDate('expiry_date', $expiryDate);
        }

        // Filter based on start_date and end_date
        if ($startDate) {
            $query->whereDate('due_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('due_date', '<=', $endDate);
        }

        // Expired filter
        $now = Carbon::now();
        $tenDaysFromNow = $now->copy()->addDays(10);

        if ($expired) {
            $query->where(function ($q) use ($now, $tenDaysFromNow) {
                $q->where('due_date', '<', $now)
                    ->orWhereBetween('due_date', [$now, $tenDaysFromNow]);
            });
        }

        // Paginate the results with sorting
        $invoices = $query->orderBy($sortBy, $orderBy)
            ->paginate($itemsPerPage, ['*'], 'page', $page);

        // Modify each invoice
        foreach ($invoices as $invoice) {
            $invoice->amount = $invoice->total_amount;
            $invoice->discount_amount = $invoice->total_invoice_discount;

            $bankId = optional($invoice->program)->bank_id;
            $bank = $bankId ? Bank::find($bankId) : null;
            $invoice->bank = $bank ? $bank->name : '';
        }

        // Totals for dashboard
        $expirationPeriod = now();
        $totalCreated = Invoice::whereHas('paymentRequests')->count();
        $totalExpired = Invoice::whereNotIn('status', ['disbursed', 'denied'])
            ->where('due_date', '<', $expirationPeriod)
            ->whereHas('paymentRequests')->count();
        $totalApproved = Invoice::where('status', 'approved')
            ->where('due_date', '>', $now)
            ->whereHas('paymentRequests')->count();
        $totalPending = Invoice::where('status', 'submitted')->count();
        $totalDenied = Invoice::where('status', 'denied')->count();
        $totalPaid = Invoice::where('status', 'disbursed')
            ->where('financing_status', 'financed')
            ->whereHas('paymentRequests')->count();

        // Response structure
        $response = [
            'data' => DashboardInvoiceRequestResource::collection($invoices),
            'total' => $invoices->total(),
            'totalCreated' => $totalCreated,
            'totalExpired' => $totalExpired,
            'totalApproved' => $totalApproved,
            'totalPending' => $totalPending,
            'totalDenied' => $totalDenied,
            'totalPaid' => $totalPaid,
            'currentPage' => $invoices->currentPage(),
            'perPage' => $invoices->perPage()
        ];

        return response()->json($response);
    }

    public function VFInvoices(Request $request)
    {
        // Retrieve query parameters
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $invoiceNumber = $request->query('invoice_number');
        $invoiceAmount = $request->query('invoice_amount');
        $dueDate = $request->query('due_date');
        $dateRequested = $request->query('date_requested');
        $expiryDate = $request->query('expiry_date');
        $vendor = $request->query('vendor');
        $anchor = $request->query('anchor');
        $bankSearch = $request->query('bank');
        $expired = $request->query('expired');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'created_at');
        $orderBy = $request->query('orderBy', 'desc');
        $programTypeId = 1;

        // Initialize query with relationships
        $query = Invoice::with(['program', 'company', 'invoiceDiscounts'])
            ->where('status', 'approved')
            ->whereDate('due_date', '>', now())
            ->doesntHave('paymentRequests');

        // Filter based on program type and publication status
        $query->whereHas('program', function ($q) use ($programTypeId) {
            $q->where('program_type_id', $programTypeId)
                ->where('is_published', 1);
        });

        // Additional filters
        if ($invoiceNumber) {
            $query->where('invoice_number', 'like', '%' . $invoiceNumber . '%');
        }

        if ($searchQuery) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('invoice_number', 'like', '%' . $searchQuery . '%')
                    ->orWhereHas('company', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', '%' . $searchQuery . '%');
                    });
            });
        }

        if ($invoiceAmount) {
            $query->where('total_amount', $invoiceAmount);
        }

        if ($dueDate) {
            $query->whereDate('due_date', $dueDate);
        }

        if ($dateRequested) {
            $query->whereDate('created_at', $dateRequested);
        }

        if ($vendor) {
            $query->whereHas('company', function ($q) use ($vendor) {
                $q->where('name', 'like', '%' . $vendor . '%');
            });
        }

        if ($anchor) {
            $query->whereHas('program', function ($q) use ($anchor) {
                $q->where('name', 'like', '%' . $anchor . '%');
            });
        }

        if ($bankSearch) {
            $query->whereHas('program.bank', function ($q) use ($bankSearch) {
                $q->where('name', 'like', '%' . $bankSearch . '%');
            });
        }

        if ($expiryDate) {
            $query->whereDate('expiry_date', $expiryDate);
        }

        if ($startDate) {
            $query->whereDate('due_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('due_date', '<=', $endDate);
        }

        // Expired filter
        $now = Carbon::now();
        $tenDaysFromNow = $now->copy()->addDays(10);

        if ($expired) {
            $query->where(function ($q) use ($now, $tenDaysFromNow) {
                $q->where('due_date', '<', $now)
                    ->orWhereBetween('due_date', [$now, $tenDaysFromNow]);
            });
        }

        // Paginate the results
        $invoices = $query->orderBy($sortBy, $orderBy)
            ->paginate($itemsPerPage, ['*'], 'page', $page);

        // Modify each invoice
        foreach ($invoices as $invoice) {
            $invoice->amount = $invoice->total_amount;
            $invoice->discount_amount = $invoice->total_invoice_discount;

            $bankId = optional($invoice->program)->bank_id;
            $bank = $bankId ? Bank::find($bankId) : null;
            $invoice->bank = $bank ? $bank->name : '';
        }

        // Totals for dashboard
        $totalCreated = Invoice::whereHas('paymentRequests')->count();
        $totalOverdue = Invoice::whereIn('status', ['approved'])
            ->whereIn('financing_status', ['disbursed'])
            ->whereDate('due_date', '<', now()->format('Y-m-d'))
            ->whereHas('paymentRequests')->count();
        $totalExpired = Invoice::whereIn('status', ['expired'])
            ->whereIn('financing_status', ['pending', 'submitted', 'financed'])
            ->whereDate('due_date', '<', now()->format('Y-m-d'))
            ->whereHas('paymentRequests')->count();
        $totalApproved = Invoice::where('status', 'approved')
            ->where('financing_status', 'pending')
            ->where('due_date', '>', now()->format('Y-m-d'))
            ->whereHas('paymentRequests')->count();
        $totalPending = Invoice::where('status', 'approved')->whereIn('financing_status', ['submitted', 'financed'])->count();
        $totalDenied = Invoice::where(function ($query) {
            $query
              ->where('status', 'denied')
              ->orWhereIn('stage', ['internal_reject', 'rejected'])
              ->orWhere('financing_status', 'denied');
          })->count();
        $totalPaid = Invoice::where('status', 'approved')
            ->where('financing_status', 'disbursed')
            ->whereDate('due_date', '>', now()->format('Y-m-d'))
            ->whereHas('paymentRequests')->count();

        // Response structure
        $response = [
            'data' => DashboardInvoiceRequestResource::collection($invoices),
            'total' => $invoices->total(),
            'totalCreated' => $totalCreated,
            'totalExpired' => $totalExpired,
            'totalOverdue' => $totalOverdue,
            'totalApproved' => $totalApproved,
            'totalPending' => $totalPending,
            'totalDenied' => $totalDenied,
            'totalPaid' => $totalPaid,
            'currentPage' => $invoices->currentPage(),
            'perPage' => $invoices->perPage()
        ];

        return response()->json($response);
    }

    public function paymentRequestsExport(Request $request)
    {
        // Retrieve query parameters
        $type = $request->query('type');
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $invoiceNumber = $request->query('invoice_number');
        $invoiceAmount = $request->query('invoice_amount');
        $dueDate = $request->query('due_date');
        $dateRequested = $request->query('date_requested');
        $expiryDate = $request->query('expiry_date');
        $vendor = $request->query('vendor');
        $anchor = $request->query('anchor');
        $bankSearch = $request->query('bank');
        $expired = $request->query('expired');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $sortBy = $request->query('sortBy', 'created_at');
        $orderBy = $request->query('orderBy', 'desc');

        $date = now()->format('Y-m-d');

        Excel::store(new PaymentRequestsReport(
            $type,
            $searchQuery,
            $selectedStatus,
            $invoiceNumber,
            $invoiceAmount,
            $dueDate,
            $dateRequested,
            $expiryDate,
            $vendor,
            $anchor,
            $bankSearch,
            $expired,
            $startDate,
            $endDate,
            $sortBy,
            $orderBy
        ), 'Payment_Requests_' . $date . '.csv', 'exports');

        return Storage::disk('exports')->download('Payment_Requests_' . $date . '.csv');
    }

    public function bankDashboardData(Request $request)
    {
        $program_type = $request->query('program_type');
        $selected_duration = $request->query('duration');

        // Get past 12 months
        $months = [];
        switch ($selected_duration) {
            case 'last_three_months':
                for ($i = 2; $i >= 0; $i--) {
                        $month = Carbon::today()
                            ->startOfMonth()
                            ->subMonth($i);

                        array_push($months, $month);
                    }

                    // Format months
                    $months_formatted = [];
                    foreach ($months as $key => $month) {
                        array_push($months_formatted, Carbon::parse($month)->format('M'));
                    }
                break;
            case 'last_six_months':
                for ($i = 5; $i >= 0; $i--) {
                        $month = Carbon::today()
                            ->startOfMonth()
                            ->subMonth($i);

                        array_push($months, $month);
                    }

                    // Format months
                    $months_formatted = [];
                    foreach ($months as $key => $month) {
                        array_push($months_formatted, Carbon::parse($month)->format('M'));
                    }
                break;
            case 'last_year':
                for ($i = 11; $i >= 0; $i--) {
                        $month = Carbon::today()
                            ->subYear()
                            ->subMonth($i);

                        array_push($months, $month);
                    }

                    // Format months
                    $months_formatted = [];
                    foreach ($months as $key => $month) {
                        array_push($months_formatted, Carbon::parse($month)->format('M'));
                    }
                break;
            case 'last_five_years':
                for ($i = 4; $i >= 0; $i--) {
                        $month = Carbon::today()
                            ->startOfYear()
                            ->subYear($i);

                        array_push($months, $month);
                    }

                    // Format months
                    $months_formatted = [];
                    foreach ($months as $key => $month) {
                        array_push($months_formatted, Carbon::parse($month)->format('Y'));
                    }
                break;
            case 'last_ten_years':
                for ($i = 9; $i >= 0; $i--) {
                        $month = Carbon::today()
                            ->startOfYear()
                            ->subYear($i);

                        array_push($months, $month);
                    }

                    // Format months
                    $months_formatted = [];
                    foreach ($months as $key => $month) {
                        array_push($months_formatted, Carbon::parse($month)->format('Y'));
                    }
                break;
            default:
                for ($i = 11; $i >= 0; $i--) {
                    $month = Carbon::today()
                        ->startOfMonth()
                        ->subMonth($i);

                    array_push($months, $month);
                }

                // Format months
                $months_formatted = [];
                foreach ($months as $key => $month) {
                    array_push($months_formatted, Carbon::parse($month)->format('M'));
                }
                break;
        }

        switch ($program_type) {
            case 'factoring':
                // Get all uploaded total amount by month
                $all_invoices_data = [];
                foreach ($months as $key => $month) {
                    $invoices = InvoiceResource::collection(
                      Invoice::factoring()
                        ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                            switch ($selected_duration) {
                                case 'last_three_months':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                    break;
                                case 'last_six_months':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                    break;
                                case 'this_year':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                    break;
                                case 'last_year':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                    break;
                                case 'last_five_years':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                    break;
                                case 'last_ten_years':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                    break;
                                default:
                                    # code...
                                    break;
                            }
                        })
                        ->get()
                    );

                    $amount_per_month = $invoices->sum('invoice_total_amount');

                    array_push($all_invoices_data, ceil($amount_per_month));
                }

                // Get Financed Invoices
                $financed_invoices_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::factoring()
                            ->where('status', 'Successful')
                            ->whereIn('transaction_type', [CbsTransaction::PAYMENT_DISBURSEMENT])
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($financed_invoices_data, ceil($amount_per_month));
                }

                // Get Closed Invoices
                $closed_invoices_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::factoring()
                            ->where('status', 'Successful')
                            ->whereIn('transaction_type', [CbsTransaction::REPAYMENT, CbsTransaction::BANK_INVOICE_PAYMENT])
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($closed_invoices_data, ceil($amount_per_month));
                }

                // Get Overdue Invoices
                $overdue_invoices_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::factoring()
                            ->where('status', 'Created')
                            ->whereIn('transaction_type', [CbsTransaction::OVERDUE_ACCOUNT])
                            ->where(function ($query) {
                                $query->whereHas('paymentRequest', function ($query) {
                                    $query->whereHas('invoice', function ($query) {
                                        $query->where('financing_status', 'disbursed')
                                            ->whereDate('due_date', '<=', now());
                                    });
                                });
                            })
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($overdue_invoices_data, ceil($amount_per_month));
                }

                // Get Total Income Invoice from Discount
                $discount_income_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::factoring()->where('status', 'Successful')
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($discount_income_data, ceil($amount_per_month));
                }

                // Get Total Income Invoice from Discount
                $fees_income_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::factoring()
                            ->where('status', 'Successful')
                            ->whereIn('transaction_type', [CbsTransaction::FEES_CHARGES])
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($fees_income_data, ceil($amount_per_month));
                }
                break;
            case 'dealer_financing':
                // Get all uploaded total amount by month
                $all_invoices_data = [];
                foreach ($months as $key => $month) {
                    $invoices = InvoiceResource::collection(
                      Invoice::dealerFinancing()
                        ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                            switch ($selected_duration) {
                                case 'last_three_months':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                    break;
                                case 'last_six_months':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                    break;
                                case 'this_year':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                    break;
                                case 'last_year':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                    break;
                                case 'last_five_years':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                    break;
                                case 'last_ten_years':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                    break;
                                default:
                                    # code...
                                    break;
                            }
                        })
                        ->get()
                    );

                    $amount_per_month = $invoices->sum('invoice_total_amount');

                    array_push($all_invoices_data, ceil($amount_per_month));
                }

                // Get Financed Invoices
                $financed_invoices_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::dealerFinancing()
                            ->where('status', 'Successful')
                            ->whereIn('transaction_type', [CbsTransaction::PAYMENT_DISBURSEMENT])
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($financed_invoices_data, ceil($amount_per_month));
                }

                // Get Closed Invoices
                $closed_invoices_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::dealerFinancing()
                            ->where('status', 'Successful')
                            ->whereIn('transaction_type', [CbsTransaction::REPAYMENT, CbsTransaction::BANK_INVOICE_PAYMENT])
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($closed_invoices_data, ceil($amount_per_month));
                }

                // Get Overdue Invoices
                $overdue_invoices_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::dealerFinancing()
                            ->where('status', 'Created')
                            ->whereIn('transaction_type', [CbsTransaction::OVERDUE_ACCOUNT])
                            ->where(function ($query) {
                                $query->whereHas('paymentRequest', function ($query) {
                                    $query->whereHas('invoice', function ($query) {
                                        $query->where('financing_status', 'disbursed')
                                            ->whereDate('due_date', '<=', now());
                                    });
                                });
                            })
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($overdue_invoices_data, ceil($amount_per_month));
                }

                // Get Total Income Invoice from Discount
                $discount_income_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::dealerFinancing()->where('status', 'Successful')
                            ->whereIn('transaction_type', [CbsTransaction::ACCRUAL_POSTED_INTEREST])
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($discount_income_data, ceil($amount_per_month));
                }

                // Get Total Income Invoice from Discount
                $fees_income_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::dealerFinancing()
                            ->where('status', 'Successful')
                            ->whereIn('transaction_type', [CbsTransaction::FEES_CHARGES])
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($fees_income_data, ceil($amount_per_month));
                }
                break;
            default:
                // Get all uploaded total amount by month
                $all_invoices_data = [];
                foreach ($months as $key => $month) {
                    $invoices = InvoiceResource::collection(
                    Invoice::vendorFinancing()
                        ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                            switch ($selected_duration) {
                                case 'last_three_months':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                    break;
                                case 'last_six_months':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                    break;
                                case 'this_year':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                    break;
                                case 'last_year':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                    break;
                                case 'last_five_years':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                    break;
                                case 'last_ten_years':
                                    $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                    break;
                                default:
                                    # code...
                                    break;
                            }
                        })
                        ->get()
                    );

                    $amount_per_month = $invoices->sum('invoice_total_amount');

                    array_push($all_invoices_data, ceil($amount_per_month));
                }
                // Get Financed Invoices
                $financed_invoices_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::vendorFinancing()
                            ->where('status', 'Successful')
                            ->whereIn('transaction_type', [CbsTransaction::PAYMENT_DISBURSEMENT])
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($financed_invoices_data, ceil($amount_per_month));
                }

                // Get Closed Invoices
                $closed_invoices_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::vendorFinancing()
                            ->where('status', 'Successful')
                            ->whereIn('transaction_type', [CbsTransaction::REPAYMENT, CbsTransaction::BANK_INVOICE_PAYMENT])
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($closed_invoices_data, ceil($amount_per_month));
                }

                // Get Overdue Invoices
                $overdue_invoices_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::vendorFinancing()
                            ->where('status', 'Created')
                            ->whereIn('transaction_type', [CbsTransaction::OVERDUE_ACCOUNT])
                            ->where(function ($query) {
                                $query->whereHas('paymentRequest', function ($query) {
                                    $query->whereHas('invoice', function ($query) {
                                        $query->where('financing_status', 'disbursed')
                                            ->whereDate('due_date', '<=', now());
                                    });
                                });
                            })
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($overdue_invoices_data, ceil($amount_per_month));
                }

                // Get Total Income Invoice from Discount
                $discount_income_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::vendorFinancing()->where('status', 'Successful')
                            ->whereIn('transaction_type', [CbsTransaction::ACCRUAL_POSTED_INTEREST])
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($discount_income_data, ceil($amount_per_month));
                }

                // Get Total Income Invoice from Discount
                $fees_income_data = [];
                foreach ($months as $key => $month) {
                    $amount_per_month = round(
                        CbsTransaction::vendorFinancing()
                            ->where('status', 'Successful')
                            ->whereIn('transaction_type', [CbsTransaction::FEES_CHARGES])
                            ->when($selected_duration && $selected_duration != '', function ($query) use ($selected_duration, $month) {
                                switch ($selected_duration) {
                                    case 'last_three_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_six_months':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'this_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_year':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfMonth(), Carbon::parse($month)->endOfMonth()]);
                                        break;
                                    case 'last_five_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    case 'last_ten_years':
                                        $query->whereBetween('created_at', [Carbon::parse($month)->startOfYear(), Carbon::parse($month)->endOfYear()]);
                                        break;
                                    default:
                                        # code...
                                        break;
                                }
                            })
                            ->sum('amount'),
                            2
                        );

                    array_push($fees_income_data, ceil($amount_per_month));
                }
                break;
        }


        return response()->json([
            'months' => $months_formatted,
            'data' => [
                'All_Invoices' => $all_invoices_data,
                'Financed_Invoices' => $financed_invoices_data,
                'Closed_Invoices' => $closed_invoices_data,
                'Discount_Income' => $discount_income_data,
                'Fees_Income' => $fees_income_data,
                'Overdue_Invoices' => $overdue_invoices_data,
            ]
        ]);
    }
}
