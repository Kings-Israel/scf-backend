<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FollowUpResouce extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $date = $this->created_at ;
        $date = Carbon::parse($date);
        return [
            'id' => $this->id,
            'stage' => $this->title,
            'touchPoint' => $this->title,
            'checked' => $this->status == 1 ? 'Done' : ' Not Done',
            'description' => $this->title,
            'date' => $date->format('d M Y'),
            'start_date' => Carbon::parse($this->start)->format('d M Y H:i:s'),
            'end_date' => Carbon::parse($this->end)->format('d M Y H:i:s'),
            'meta_data' => $this->extendedProps,
            'pipeline' => $this->whenLoaded('pipeline', function () {
                return [
                    'id' => $this->pipeline->id,
                    'name' => $this->pipeline->name,
                    'user' => $this->pipeline->user ? $this->pipeline->user->name : null,
                ];
            }),
        ];
    }
}
