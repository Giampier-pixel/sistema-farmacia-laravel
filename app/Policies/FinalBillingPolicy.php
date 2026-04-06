<?php

namespace App\Policies;

use App\Models\User;
use App\Models\FinalBilling;
use Illuminate\Auth\Access\HandlesAuthorization;

class FinalBillingPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_return::medicine');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, FinalBilling $finalBilling): bool
    {
        return $user->can('view_return::medicine');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_return::medicine');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, FinalBilling $finalBilling): bool
    {
        return $user->can('update_return::medicine');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, FinalBilling $finalBilling): bool
    {
        return $user->can('delete_return::medicine');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_return::medicine');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, FinalBilling $finalBilling): bool
    {
        return $user->can('force_delete_return::medicine');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_return::medicine');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, FinalBilling $finalBilling): bool
    {
        return $user->can('restore_return::medicine');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_return::medicine');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, FinalBilling $finalBilling): bool
    {
        return $user->can('replicate_return::medicine');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_return::medicine');
    }
}
