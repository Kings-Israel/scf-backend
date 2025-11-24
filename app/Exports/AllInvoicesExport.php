<?php

namespace App\Exports;

use App\Models\Invoice;
use App\Models\PaymentRequest;
use App\Models\Program;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class AllInvoicesExport implements FromCollection, WithMapping, WithHeadings, ShouldAutoSize
{
    public function __construct(public $searchQuery, public $selectedStatus, public $selectedFinancingStatus, public $invoiceNumber, public $invoiceAmount,
    public $dueDate, public $dateRequested, public $expiryDate, public $vendor, public $anchor,
    public $bankSearch, public $expired, public $startDate, public $endDate, public $sortBy,
    public $orderBy, public $programTypeId)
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
            'Fees/Charges',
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
            Str::headline($row->stage),
            Str::headline($row->financing_status),
            number_format($row->discount, 2),
            number_format($row->program_fees, 2),
        ];
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        $searchQuery = $this->searchQuery;
        $selectedStatus = $this->selectedStatus;
        $selectedFinancingStatus = $this->selectedFinancingStatus;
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
        $orderBy = $this->orderBy ?? 'desc';
        $programTypeId = $this->programTypeId;

        $query = Invoice::with('program', 'company', 'invoiceDiscounts', 'invoiceItems', 'approvals', 'invoiceFees', 'invoiceTaxes');

        // Possible status filters: pending, approved, pending_maker, pending_checker, approved, disbursed, denied, closed
        if (!is_null($selectedStatus)) {
            $query->where('stage', $selectedStatus);
        }

        // Possible financing status filters: pending, submitted, financed, denied, closed
        if (!is_null($selectedFinancingStatus)) {
            if ($selectedFinancingStatus === 'approved') {
                $query->where('financing_status', 'submitted')
                    ->whereDate('due_date', '>=', now()->format('Y-m-d'))
                    ->whereHas('paymentRequests', function ($query) {
                        $query->where('approval_status', 'approved');
                    });
            } else {
                $query->where('financing_status', $selectedFinancingStatus);
            }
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
                    $query->orderBy('invoices.'. $sortBy, $orderBy);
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

        $invoices = $query->get();

        return $invoices;
    }
}
