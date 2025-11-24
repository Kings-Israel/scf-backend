<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyUIResource extends JsonResource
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
            'username' => $this->name,
            'company' => $this->company,
            'email' => $this->email,
            'county' => $this->region ?? "Nairobi",
            'contact' => $this->phone_number,
            'status' => $this->status,
            'industry' => $this->product,
            'avatar' => asset('images/avatars/yofinvoice.png'),
            'documents' => $this->documents,
            'pipeline' => $this->pipeline ? $this->pipeline->load('uploadedDocuments.companyDocuments') : NULL,
            'company_users' => $this->companyUsers->map(function ($companyUser) {
                return [
                    'id' => $companyUser->user->id,
                    'name' => $companyUser->user->name,
                    'username' => $companyUser->user->name,
                    'email' => $companyUser->user->email,
                    'phone_number' => $companyUser->user->phone_number,
                    'status' => $companyUser->user->is_active ? 'active' : 'inactive',
                ];
            }),
            'bank' => $this->bank,
            'total_program_limit' => $this->total_program_limit,
        ];
    }
}
