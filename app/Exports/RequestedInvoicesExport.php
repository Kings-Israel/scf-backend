<?php

namespace App\Exports;

use App\Models\Invoice;
use App\Models\PaymentRequest;
use App\Models\Program;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Str;

class RequestedInvoicesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(public $searchQuery = '', public $selectedStatus = '', public $invoiceNumber = '', public $invoiceAmount = '',
    public $dueDate = '', public $dateRequested = '', public $expiryDate = '', public $vendor = '', public $anchor = '',
    public $bankSearch = '', public $expired = '', public $startDate = '', public $endDate = '', public $sortBy = '',
    public $orderBy = '', public $programTypeId = '')
    {
    }

    public function headings(): array
    {
        return [
            'ID',
            'Invoice Number',
            'Vendor',
            'Anchor',
            'PI Number',
            'Bank',
            'Invoice Date',
            'Due Date',
            'Invoice Amount',
            'PI Amount',
            'Status',
            'Financing Status',
            'Discount Amount',
        ];
    }

    public function map($row): array
    {
        $vendor = '';
        $anchor = '';
        if ($row->program->programType->name == Program::DEALER_FINANCING) {
            $vendor = $row->company->name;
            $anchor = $row->program->anchor->name;
        } else {
            if ($row->program->programCode->name == Program::VENDOR_FINANCING_RECEIVABLE) {
                $vendor = $row->company->name;
                $anchor = $row->program->anchor->name;
            } else {
                $vendor = $row->program->anchor->name;
                $anchor = $row->buyer->name;
            }
        }
        return [
            $row->id,
            $row->invoice_number,
            $vendor,
            $anchor,
            $row->pi_number,
            $row->program->bank->name,
            Carbon::parse($row->invoice_date)->format('d M Y'),
            Carbon::parse($row->due_date)->format('d M Y'),
            number_format($row->total, 2),
            number_format($row->invoice_total_amount, 2),
            Str::headline($row->status),
            Str::headline($row->financing_status),
            number_format($row->discount, 2),
        ];
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        $searchQuery = $this->searchQuery;
        $selectedStatus = $this->selectedStatus;
        $invoiceNumber = $this->invoiceNumber;
        $invoiceAmount = $this->invoiceAmount;
        $dueDate = $this->dueDate;
        $dateRequested = $this->dateRequested;
        $expiryDate = $this->expiryDate;
        $vendor = $this->vendor;
        $anchor = $this->anchor;
        $bankSearch = $this->bankSearch;
        $expired = $this->expired;
        $startDate = $this->startDate;
        $endDate = $this->endDate;
        $sortBy = $this->sortBy ?? 'created_at';
        $orderBy = $this->orderBy;
        $programTypeId = $this->programTypeId;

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
            $query->where('calculated_total_amount', $invoiceAmount);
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


        $invoices = $query->get();

        return $invoices;
    }
}
