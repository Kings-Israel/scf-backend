<?php

namespace App\Http\Resources;

use App\Http\Resources\Schedule\AllFollowUpsResource;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AllUIPipelineResource extends JsonResource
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
            'name' => $this->name,
            'stage' => $this->stage,
            'company' => $this->company,
            'phone_number' => $this->phone_number,
            'leadType' => $this->lead_type,
            'email' => $this->email,
            'pointOfContact' => $this->point_of_contact ?? null,
            'tatDays' => $this->tatDays,
            'department' => $this->department ?? null,
            'product' => $this->product,
            'whatsapp_number' => $this->whatsapp_number ?? null,
            'bank_id' => $this->bank_id,
            'region' => $this->region ?? null,
            'country' => $this->country ?? null,
            'industry' => $this->industry ?? null,
            'location' => $this->location ?? null,
            'campaign' => $this->campaign ?? null,
            'pipeline_id' => $this->pipeline_id ?? null,
            'contact_send_email_id' => $this->contact_send_email_id ?? null,
            'gender' => $this->gender,
            'status' => $this->status,
            'priority' => $this->priority,
            'source' => $this->source,
            'owner' => $this->owner,
            'schedules' => AllFollowUpsResource::collection($this->whenLoaded('Schedules')),
            'created_by' => $this->user?->name,
            'can_edit' => $this->can_edit,
            'user' => $this->whenLoaded('user')
        ];
    }

    public function getTatDays($date)
    {
        $now = Carbon::now();
        return $now->diffInDays($date);
    }
}
