<?php

namespace App\Support;

use App\Models\User;

final class AccessControl
{
    /**
     * @var array<string, string>
     */
    public const ROLE_LABELS = [
        'admin' => 'Super Admin',
        'officer' => 'Port Officer',
        'user' => 'User',
    ];

    /**
     * @return array<int, array{name: string, label: string}>
     */
    public static function roles(User $user): array
    {
        return $user->getRoleNames()
            ->map(fn (string $role): array => [
                'name' => $role,
                'label' => self::ROLE_LABELS[$role] ?? ucfirst($role),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function permissions(User $user): array
    {
        return $user->getAllPermissions()
            ->pluck('name')
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Capabilities consumed by the React Native client. The API still
     * validates every write against Laravel policies and permissions.
     *
     * @return array{
     *     is_admin: bool,
     *     is_officer: bool,
     *     is_read_only: bool,
     *     can_create_movements: bool,
     *     can_update_movements: bool,
     *     can_delete_movements: bool,
     *     can_approve_movements: bool,
     *     can_reject_movements: bool,
     *     can_export: bool,
     *     can_download_documents: bool
     * }
     */
    public static function capabilities(User $user): array
    {
        $isAdmin = $user->hasRole('admin');
        $isOfficer = $user->hasRole('officer');

        return [
            'is_admin' => $isAdmin,
            'is_officer' => $isOfficer,
            'is_read_only' => ! ($isAdmin || $isOfficer),
            'can_create_movements' => $isAdmin || $isOfficer,
            'can_update_movements' => $isAdmin || $isOfficer,
            'can_delete_movements' => $isAdmin,
            'can_approve_movements' => $isAdmin || $isOfficer,
            'can_reject_movements' => $isAdmin || $isOfficer,
            'can_export' => $user->can('export_vessel_movement'),
            'can_download_documents' => $user->can('download_vessel_document'),
        ];
    }
}
