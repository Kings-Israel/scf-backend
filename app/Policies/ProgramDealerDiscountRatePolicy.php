<?php

namespace App\Policies;

use App\Models\ProgramDealerDiscountRate;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProgramDealerDiscountRatePolicy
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
    public function view(User $user, ProgramDealerDiscountRate $programDealerDiscountRate): bool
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
    public function update(User $user, ProgramDealerDiscountRate $programDealerDiscountRate): bool
    {
        //
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ProgramDealerDiscountRate $programDealerDiscountRate): bool
    {
        //
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, ProgramDealerDiscountRate $programDealerDiscountRate): bool
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, ProgramDealerDiscountRate $programDealerDiscountRate): bool
    {
        //
    }
}
