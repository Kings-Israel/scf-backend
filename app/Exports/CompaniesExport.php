<?php

namespace App\Exports;

use App\Http\Resources\CompanyResource;
use App\Models\Company;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Str;

class CompaniesExport implements FromCollection, WithMapping, WithHeadings, ShouldAutoSize
{
    public function __construct(
        public $searchQuery,
        public $branchCode,
        public $companyType,
        public $status,
        public $approvalStatus,
        public $bank,
        public $selected_company_type
    )
    {
    }

    public function map($row): array
    {
        $company_type = '';

        foreach (collect($row->roles)->unique('name') as $key => $company_role) {
            if ($key == count($row->roles) - 1) {
                $company_type .= Str::title($company_role->name);
            } else {
                $company_type .= Str::title($company_role->name).', ';
            }
        }

        return [
            $row->name,
            $row->bank->name,
            $row->branch_code ?? '-',
            $row->business_identification_number,
            $company_type,
            $row->customer_type,
            number_format(collect($row)->toArray()['total_sanctioned_limit'], 2),
            Str::title($row->approval_status),
            Str::title($row->status),
        ];
    }

    public function headings(): array
    {
        return [
            'Name',
            'Bank',
            'Branch Code',
            'Business Registration Number',
            'Company Type',
            'Customer Type',
            'Sanctioned Limit',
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
        $searchBranchCode = $this->branchCode;
        $searchCompanyType = $this->companyType;
        $selectedStatus = $this->status;
        $selectedApprovalStatus = $this->approvalStatus;
        $selectedBank = $this->bank;
        $program_role_type = $this->selected_company_type;

        // Default sorting: name in ascending order
        $sortBy = $this->sortBy ?? 'name';
        $orderBy = $this->orderBy ?? 'asc';

        $query = Company::query();

        if (!is_null($searchQuery)) {
            $query->where('name', 'like', '%' . $searchQuery . '%')
                ->orWhere('business_identification_number', 'like', '%' . $searchQuery . '%')
                ->orWhere('unique_identification_number', 'like', '%' . $searchQuery . '%');
        }

        if (!is_null($searchBranchCode)) {
            $query->where('branch_code', 'like', '%' . $searchBranchCode . '%');
        }

        if (!is_null($searchCompanyType)) {
            $query->where('organization_type', 'like', '%' . $searchCompanyType . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        if (!is_null($selectedApprovalStatus)) {
            $query->where('approval_status', $selectedApprovalStatus);
        }

        if (!is_null($selectedBank)) {
            $query->where('bank_id', $selectedBank);
        }

        $query->when($program_role_type && $program_role_type != '', function ($query) use ($program_role_type) {
            $query->whereHas('roles', function ($query) use ($program_role_type) {
                    $query->whereIn('name', [$program_role_type]);
                });
        });

        // Apply default sorting
        $query->orderBy($sortBy, $orderBy);

        $companies = $query->with('roles')->get();

        return CompanyResource::collection($companies);
    }
}
