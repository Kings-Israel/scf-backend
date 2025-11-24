<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;

class UserListResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $currentUserId = Auth::id();

        // Determine the status based on the conditions
        if ($this->is_active === 1) {
            $status = 'active';
        } elseif ($this->is_active === 0 && $this->created_by === null) {
            $status = 'inactive';
        } elseif ($this->is_active === 0 && $this->created_by !== null) {
            $status = 'waiting_checker_approval';
        } else {
            $status = 'unknown'; // Fallback in case no conditions match
        }

        $usercheckerStatus = $this->changes->isNotEmpty() && $this->changes->contains(function ($change) use ($currentUserId) {
            return $change->created_by !== $currentUserId;
        });

        return [
            'id' => $this->id,
            'fullName' => $this->name,
            'roles' => $this->roles,
            'username' => $this->name,
            'email' => $this->email,
            'status' => $status,
            'contact' => $this->phone_number,
            'avatar' => asset('images/avatars/yofinvoice.png'),
            'checker_status' => $this->created_by !== $currentUserId,
            'user_changes' => $this->changes->isNotEmpty() ? $this->changes->map(function ($change) {
                return [
                    'id' => $change->id,
                    'user_id' => $change->user_id,
                    'changes' => $change->changes,
                    'created_at' => $change->created_at,
                    'updated_at' => $change->updated_at,
                ];
            }) : null,
            'user_checker_status' => $usercheckerStatus,
        ];
    }
}
