<?php

namespace App\Exports;

use App\Models\Invoice;
use App\Models\Program;
use App\Models\ProgramType;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Str;

class PaymentRequestsReport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        public $type, public $searchQuery = '', public $selectedStatus = '', public $invoiceNumber = '', public $invoiceAmount = '',
        public $dueDate = '', public $dateRequested = '', public $expiryDate = '', public $vendor = '', public $anchor = '',
        public $bankSearch = '', public $expired = '', public $startDate = '', public $endDate = '', public $sortBy = '',
        public $orderBy = '',
    )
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
        $orderBy = $this->orderBy ?? 'desc';

        if ($this->type == 'Vendor Financing') {
            $programTypeId = ProgramType::where('name', Program::VENDOR_FINANCING)->first()->id;
        } else {
            $programTypeId = ProgramType::where('name', Program::DEALER_FINANCING)->first()->id;
        }

        // Initialize query with relationships
        $query = Invoice::with(['program', 'company', 'invoiceDiscounts'])
            ->where('status', 'approved')
            ->where('due_date', '>', now())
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
            $query->where('total_amount', str_replace(',', '', $invoiceAmount));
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

        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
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
        $invoices = $query->orderBy($sortBy, $orderBy)->get();

        return $invoices;
    }
}
