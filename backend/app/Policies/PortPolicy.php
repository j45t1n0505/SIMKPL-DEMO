<?php

namespace App\Policies;

use App\Models\Port;
use App\Models\User;

class PortPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_port');
    }

    public function view(User $user, Port $port): bool
    {
        return $user->can('view_port');
    }

    public function create(User $user): bool
    {
        return $user->can('create_port');
    }

    public function update(User $user, Port $port): bool
    {
        return $user->can('update_port');
    }

    public function delete(User $user, Port $port): bool
    {
        return $user->can('delete_port');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_port');
    }

    public function restore(User $user, Port $port): bool
    {
        return $user->can('restore_port');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_port');
    }

    public function forceDelete(User $user, Port $port): bool
    {
        return $user->can('force_delete_port');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_port');
    }
}
