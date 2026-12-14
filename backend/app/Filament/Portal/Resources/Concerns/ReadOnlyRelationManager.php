<?php

namespace App\Filament\Portal\Resources\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Blocks every mutating relation-manager operation in the portal panel.
 *
 * Portal resources only expose list/view pages, but a relation manager can add
 * its own create/edit/delete actions. These overrides guarantee that even an
 * administrator browsing the portal cannot mutate records from a relation tab.
 */
trait ReadOnlyRelationManager
{
    protected function canCreate(): bool
    {
        return false;
    }

    protected function canEdit(Model $record): bool
    {
        return false;
    }

    protected function canDelete(Model $record): bool
    {
        return false;
    }

    protected function canDeleteAny(): bool
    {
        return false;
    }

    protected function canForceDelete(Model $record): bool
    {
        return false;
    }

    protected function canForceDeleteAny(): bool
    {
        return false;
    }

    protected function canRestore(Model $record): bool
    {
        return false;
    }

    protected function canRestoreAny(): bool
    {
        return false;
    }

    protected function canAssociate(): bool
    {
        return false;
    }

    protected function canAttach(): bool
    {
        return false;
    }

    protected function canDetach(Model $record): bool
    {
        return false;
    }

    protected function canDetachAny(): bool
    {
        return false;
    }

    protected function canDissociate(Model $record): bool
    {
        return false;
    }

    protected function canDissociateAny(): bool
    {
        return false;
    }

    protected function canReorder(): bool
    {
        return false;
    }

    protected function canReplicate(Model $record): bool
    {
        return false;
    }
}
