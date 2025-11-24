<?php

namespace App\Exports;

use App\Http\Resources\ProgramUIResource;
use App\Models\Program;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Str;

class ProgramsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        public $searchQuery,
        public $searchAnchor,
        public $selectedStatus,
        public $fromDate,
        public $bankId,
        public $programType
    )
    {
    }

    public function map($row): array
    {
        return [
            $row->name,
            $row->anchor->name,
            $row->programType->name,
            $row->code,
            $row->bank->name,
            $row->eligibility,
            100 - $row->eligibility,
            number_format($row->program_limit, 2),
            number_format($row->utilized_amount, 2),
            number_format($row->pipeline_amount, 2),
            Carbon::parse($row->approved_date)->format('d M Y'),
            Carbon::parse($row->limit_expiry_date)->format('d M Y'),
            Str::title($row->status),
            Str::title($row->account_status),
        ];
    }

    public function headings(): array
    {
        return [
            'Name',
            'Anchor Name',
            'Product Type',
            'Product Code',
            'Bank',
            'Eligibility(%)',
            'Invoice Margin(%)',
            'Program Limit',
            'Utilized Amount',
            'Pipeline Amount',
            'Approved Date',
            'Limit Expiry Date',
            'Approval Status',
            'Status'
        ];
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        $searchQuery = $this->searchQuery;
        $searchAnchor = $this->searchAnchor;
        $selectedStatus = $this->selectedStatus;
        $fromDate = $this->fromDate;
        $bankId = $this->bankId;
        $programType = $this->programType;

        // Default sorting: program name in ascending order
        $sortBy = $this->sortBy ?? 'name';
        $orderBy = $this->orderBy ?? 'asc';

        $query = Program::with(['programType', 'bank', 'programCode', 'anchor', 'changes'])
            ->orderBy($sortBy, $orderBy);

        if (!is_null($searchQuery)) {
            $query->search('%' . $searchQuery . '%');
        }

        if (!is_null($searchAnchor)) {
            $query->whereHas('anchor', function ($q) use ($searchAnchor) {
                $q->where('name', 'like', '%' . $searchAnchor . '%')
                    ->orWhere('branch_code', 'like', '%' . $searchAnchor . '%')
                    ->orWhere('organization_type', 'like', '%' . $searchAnchor . '%');
            });
        }

        if (!is_null($selectedStatus)) {
            $query->where('account_status', $selectedStatus);
        }

        if (!is_null($fromDate)) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if (!is_null($bankId)) {
            $query->where('bank_id', $bankId);
        }

        if (!is_null($programType)) {
            $query->whereHas('programType', function ($q) use ($programType) {
                $q->where('name', $programType);
            });
        }

        $programs = $query->get();

        return ProgramUIResource::collection($programs);
    }
}
