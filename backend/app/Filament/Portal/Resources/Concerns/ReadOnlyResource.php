<?php

namespace App\Filament\Portal\Resources\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Enforces the portal's read-only contract at the Filament UI layer.
 *
 * The policy layer remains the authoritative backend guard, while these
 * overrides make sure no mutating action can ever be rendered in the portal,
 * even for an administrator who happens to browse this panel.
 */
trait ReadOnlyResource
{
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canForceDelete(Model $record): bool
    {
        return false;
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }

    public static function canRestore(Model $record): bool
    {
        return false;
    }

    public static function canRestoreAny(): bool
    {
        return false;
    }
}
