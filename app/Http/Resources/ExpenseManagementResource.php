<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ExpenseManagementResource extends JsonResource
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
            'approved_date' => $this->approved_date ? Carbon::parse($this->approved_date)->format('d M Y') : null,
            'attachment' => $this->document ? url('storage/attachments/' . $this->document) : null,
            'notes' => $this->notes,
            'date' => $this->request_date ? Carbon::parse($this->request_date)->format('d M Y') : null,
            'paid_date' => $this->paid_date ? Carbon::parse($this->paid_date)->format('d M Y') : null,
            'rejection_reason' => $this->rejection_reason,
        ];
    }

}
