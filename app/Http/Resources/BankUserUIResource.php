<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankUserUIResource extends JsonResource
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
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'created_at' => $this->created_at->format('d M Y'),
            'last_login' => Carbon::parse($this->last_login)->format('d M Y') ?? '-',
            'status' => $this->is_active == 1 ? 'Active' : 'Waiting Approval',
            'checker_status' => $this->checker_status,  // Ensure checker_status is included here
            'roles' => $this->whenLoaded('roles'),
        ];
    }
}
