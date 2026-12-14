<?php

namespace App\Policies;

use App\Models\Berth;
use App\Models\User;

class BerthPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_berth');
    }

    public function view(User $user, Berth $berth): bool
    {
        return $user->can('view_berth');
    }

    public function create(User $user): bool
    {
        return $user->can('create_berth');
    }

    public function update(User $user, Berth $berth): bool
    {
        return $user->can('update_berth');
    }

    public function delete(User $user, Berth $berth): bool
    {
        return $user->can('delete_berth');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_berth');
    }

    public function restore(User $user, Berth $berth): bool
    {
        return $user->can('restore_berth');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_berth');
    }

    public function forceDelete(User $user, Berth $berth): bool
    {
        return $user->can('force_delete_berth');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_berth');
    }
}
