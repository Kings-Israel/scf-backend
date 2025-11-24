<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ReimbursementManagementResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $formattedAmount = 'Ksh ' . number_format($this->amount, 2);

        return [
            'id' => $this->id,
            'user' => $this->user->name ?? '',
            'lead_name' => $this->lead_name,
            'type' => $this->type,
            'activity' => $this->activity,
            'amount' => $formattedAmount,
            'status' => $this->status,
            'notes' => $this->notes,
            'approval_date' => $this->approved_date,
            'attachment' => $this->document ? url('storage/attachments/' . $this->document) : null,
            'date' => $this->created_at->format('d M Y'),
        ];
    }

}
