<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ConversionTimeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'pipeline_id' => $this->pipeline_id,
            'initial_stage' => $this->initial_stage,
            'final_stage' => $this->final_stage,
            'time_taken' => $this->time_taken,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
