<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vessel;

class VesselPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_vessel');
    }

    public function view(User $user, Vessel $vessel): bool
    {
        return $user->can('view_vessel');
    }

    public function create(User $user): bool
    {
        return $user->can('create_vessel');
    }

    public function update(User $user, Vessel $vessel): bool
    {
        return $user->can('update_vessel');
    }

    public function delete(User $user, Vessel $vessel): bool
    {
        return $user->can('delete_vessel');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_vessel');
    }

    public function restore(User $user, Vessel $vessel): bool
    {
        return $user->can('restore_vessel');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_vessel');
    }

    public function forceDelete(User $user, Vessel $vessel): bool
    {
        return $user->can('force_delete_vessel');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_vessel');
    }
}
