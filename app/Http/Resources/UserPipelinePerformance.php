<?php

namespace App\Http\Resources;

use App\Models\Pipeline;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserPipelinePerformance extends JsonResource
{
    public $collects = User::class;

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
            'avatar' => $this->avatar,
            'pipelines_count' => Pipeline::where('created_by', $this->id)->count(),
            'contacts_count' => Pipeline::where('stage', 'Contact')->where('status', '!=', 'cold')->where('created_by', $this->id)->count(),
            'leads_count' => Pipeline::where('stage', 'Lead')->where('status', '!=', 'cold')->where('created_by', $this->id)->count(),
            'opportunities_count' => Pipeline::where('stage', 'Opportunity')->where('status', '!=', 'cold')->where('created_by', $this->id)->count(),
            'closed_count' => Pipeline::where('stage', 'Closed')->where('created_by', $this->id)->count(),
            'cold_count' => Pipeline::where('status', 'cold')->where('created_by', $this->id)->count(),
        ];
    }
}
