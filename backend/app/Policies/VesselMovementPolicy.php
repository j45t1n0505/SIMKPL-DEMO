<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VesselMovement;

class VesselMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_vessel_movement');
    }

    public function view(User $user, VesselMovement $movement): bool
    {
        return $user->can('view_vessel_movement');
    }

    public function create(User $user): bool
    {
        return $user->can('create_vessel_movement');
    }

    public function update(User $user, VesselMovement $movement): bool
    {
        return $user->can('update_vessel_movement');
    }

    public function delete(User $user, VesselMovement $movement): bool
    {
        return $user->can('delete_vessel_movement');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_vessel_movement');
    }

    public function restore(User $user, VesselMovement $movement): bool
    {
        return $user->can('restore_vessel_movement');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_vessel_movement');
    }

    public function forceDelete(User $user, VesselMovement $movement): bool
    {
        return $user->can('force_delete_vessel_movement');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_vessel_movement');
    }

    public function approve(User $user, VesselMovement $movement): bool
    {
        return $user->can('approve_vessel_movement') && $movement->canBeApproved();
    }

    public function reject(User $user, VesselMovement $movement): bool
    {
        return $user->can('reject_vessel_movement') && $movement->status->canBeRejected();
    }

    public function export(User $user): bool
    {
        return $user->can('export_vessel_movement');
    }
}
