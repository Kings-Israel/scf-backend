<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContactUIPipelineResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'leadType' => $this->lead_type,
            'stage' => $this->stage,
            'company' => $this->company,
            'department' => $this->department,
            'email' => $this->email,
            'source' => $this->source,
            'status' => $this->status,
            'product' => $this->product,
            'industry' => $this->industry,
            'contacts' => PipelineContactResource::collection($this->whenLoaded('contacts')),
            'created_by' => $this->user?->name,
            'can_edit' => $this->can_edit,
            'user' => $this->whenLoaded('user'),
            'point_of_contact' => $this->point_of_contact,
            'selected_products' => $this->whenLoaded('selectedProducts'),
        ];
    }
}
