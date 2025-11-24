<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ActivityResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_id,
            'user_id' => $this->user_id,
            'user_type' => $this->user_type,
            'stage' => $this->stage,
            'section' => $this->section,
            'pipeline' => $this->pipeline->company ?? null,
            'user' => $this->user->name ?? null,
            'description' => $this->description,
            'properties' => $this->properties,
            'device_info' => $this->device_info ? json_decode($this->device_info)->device_info : '',
            'ip_address' => $this->ip_address,
            'url' => $this->url,
            'created_at' => $this->created_at->format('d M Y h:i A'),
            'updated_at' => $this->updated_at->format('d M Y h:i A'),
            'user' => $this->user->name ?? null,
            'pipeline' => $this->pipeline->name ?? null,
        ];
    }
}
