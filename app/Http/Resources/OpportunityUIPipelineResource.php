<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OpportunityUIPipelineResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company' => $this->company,
            'bank_name' => optional($this->bank)->name,
            'stage' => $this->stage,
            'name' => $this->name,
            'converted_on' => $this->created_at ? $this->created_at->format('d-M-Y') : null,
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'branch' => $this->branch,
            'status' => $this->status,
            'created_by' => $this->user?->name,
            'can_edit' => $this->can_edit,
            'mapped_company' => $this->mappedCompany ? new CompanyResource($this->whenLoaded('mappedCompany')) : null,
            'user' => $this->whenLoaded('user'),
        ];
    }
}
