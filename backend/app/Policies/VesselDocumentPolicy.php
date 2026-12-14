<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VesselDocument;

class VesselDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_vessel_document');
    }

    public function view(User $user, VesselDocument $document): bool
    {
        return $user->can('view_vessel_document');
    }

    public function create(User $user): bool
    {
        return $user->can('create_vessel_document');
    }

    public function update(User $user, VesselDocument $document): bool
    {
        return $user->can('update_vessel_document');
    }

    public function delete(User $user, VesselDocument $document): bool
    {
        return $user->can('delete_vessel_document');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_vessel_document');
    }

    public function restore(User $user, VesselDocument $document): bool
    {
        return $user->can('restore_vessel_document');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_vessel_document');
    }

    public function forceDelete(User $user, VesselDocument $document): bool
    {
        return $user->can('force_delete_vessel_document');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_vessel_document');
    }

    public function download(User $user, VesselDocument $document): bool
    {
        return $user->can('download_vessel_document');
    }

    public function preview(User $user, VesselDocument $document): bool
    {
        return $user->can('download_vessel_document');
    }
}
