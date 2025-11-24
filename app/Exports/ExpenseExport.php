<?php

namespace App\Exports;

use App\Models\ExpenseManagement;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ExpenseExport implements FromCollection, WithMapping, WithHeadings, ShouldAutoSize
{
    public function __construct(public $searchQuery, public $selectedStatus, public $requestedBy, public $fdate, public $sortBy, public $orderBy, public $type)
    {

    }

    public function headings(): array
    {
        return [
            'ID',
            'User',
            'Lead Name',
            'Type',
            'Activity',
            'Amount',
            'Status',
            'Approved Date',
            'Attachment',
            'Notes',
            'Request Date',
            'Paid Date'
        ];
    }

    public function map($expense): array
    {
        return [
            $expense->id,
            $expense->user->name ?? '',
            $expense->lead_name,
            $expense->type,
            $expense->activity,
            'Ksh ' . number_format($expense->amount, 2),
            $expense->status,
            $expense->approved_date ? \Carbon\Carbon::parse($expense->approved_date)->format('d M Y') : null,
            $expense->document ? url('storage/attachments/' . $expense->document) : null,
            $expense->notes,
            $expense->request_date ? \Carbon\Carbon::parse($expense->request_date)->format('d M Y') : null,
            $expense->paid_date ? \Carbon\Carbon::parse($expense->paid_date)->format('d M Y') : null,
        ];
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        $searchQuery = $this->searchQuery;
        $selectedStatus = $this->selectedStatus;
        $requestedby = $this->requestedBy;
        $fdate = $this->fdate;
        $sortBy = $this->sortBy ?? 'id';
        $orderBy = $this->orderBy ?? 'desc';
        $type = $this->type;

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

        return $query->get();
    }
}
