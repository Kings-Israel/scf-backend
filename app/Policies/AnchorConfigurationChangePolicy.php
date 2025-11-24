<?php

namespace App\Policies;

use App\Models\AnchorConfigurationChange;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AnchorConfigurationChangePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        //
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, AnchorConfigurationChange $anchorConfigurationChange): bool
    {
        //
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        //
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, AnchorConfigurationChange $anchorConfigurationChange): bool
    {
        //
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, AnchorConfigurationChange $anchorConfigurationChange): bool
    {
        //
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, AnchorConfigurationChange $anchorConfigurationChange): bool
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, AnchorConfigurationChange $anchorConfigurationChange): bool
    {
        //
    }
}
