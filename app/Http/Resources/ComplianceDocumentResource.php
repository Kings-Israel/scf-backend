<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComplianceDocumentResource extends JsonResource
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
            'type' => $this->mime_type,
            'status' => $this->status ?? 'pending',
            'rejected_reason' => $this->rejected_reason,
            'createdAt' => $this->created_at->format('d M Y'),
            'path' => asset('storage/' . $this->path), // Modify this line
            'originalName' => $this->original_name,
            'documentName' => $this->document_name,
            'crmApprovalStatus' => $this->crm_approval_status,
        ];
    }

}
