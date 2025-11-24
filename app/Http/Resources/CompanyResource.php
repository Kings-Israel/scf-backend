<?php

namespace App\Http\Resources;

use App\Models\ProgramVendorConfiguration;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;

class CompanyResource extends JsonResource
{

    public function toArray($request)
    {
        // Get the latest company changes if any
        $latestChanges = $this->changes()->latest()->first(); // Use $this->changes()

        // Calculate checker_status
        $currentUserId = Auth::id();
        $checkerStatus = $latestChanges && $this->changes()->where('user_id', '!=', $currentUserId)->exists();
        $totalSanctionedLimit = ProgramVendorConfiguration::where('company_id', $this->id)->where('is_approved', true)->sum('sanctioned_limit');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'branch_code' => $this->branch_code,
            'organization_type' => $this->organization_type,
            'unique_identification_number' => $this->unique_identification_number,
            'business_identification_number' => $this->business_identification_number,
            'status' => $this->status,
            'approval_status' => $this->approval_status,
            'customer_type' => $this->customer_type ?? 'Bank Customer',
            'relationship_manager_name' => $this->relationship_manager_name,
            'business_segment' => $this->business_segment,
            'bank' => $this->bank->name,
            'created_at' => $this->created_at->toIso8601String(),
            'changes' => $latestChanges
                ? (is_string($latestChanges->changes) ? json_decode($latestChanges->changes, true) : $latestChanges->changes)
                : null,
            'checker_status' => $checkerStatus,
            'roles' => $this->roles ? $this->whenLoaded('roles')->unique('id') : [],
            'total_sanctioned_limit' => $totalSanctionedLimit,
        ];
    }
}
