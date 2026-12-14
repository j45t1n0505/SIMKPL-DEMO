<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    public const ENTITIES = [
        'port',
        'berth',
        'shipping_agency',
        'vessel',
        'vessel_movement',
        'vessel_document',
        'user',
    ];

    /**
     * @var list<string>
     */
    public const CRUD_ACTIONS = [
        'view_any',
        'view',
        'create',
        'update',
        'delete',
        'restore',
        'force_delete',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = $this->permissions();

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $admin = Role::findOrCreate('admin', 'web');
        $officer = Role::findOrCreate('officer', 'web');
        $user = Role::findOrCreate('user', 'web');

        $admin->syncPermissions($permissions);

        $officer->syncPermissions([
            'view_any_port', 'view_port',
            'view_any_berth', 'view_berth',
            'view_any_shipping_agency', 'view_shipping_agency',
            'view_any_vessel', 'view_vessel',
            'view_any_vessel_movement', 'view_vessel_movement',
            'create_vessel_movement', 'update_vessel_movement', 'delete_vessel_movement', 'restore_vessel_movement',
            'approve_vessel_movement', 'reject_vessel_movement', 'export_vessel_movement',
            'view_any_vessel_document', 'view_vessel_document',
            'create_vessel_document', 'update_vessel_document', 'delete_vessel_document', 'restore_vessel_document',
            'download_vessel_document',
        ]);

        $user->syncPermissions([
            'view_any_port', 'view_port',
            'view_any_berth', 'view_berth',
            'view_any_shipping_agency', 'view_shipping_agency',
            'view_any_vessel', 'view_vessel',
            'view_any_vessel_movement', 'view_vessel_movement',
            'view_any_vessel_document', 'view_vessel_document',
            'download_vessel_document',
            'export_vessel_movement',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @return list<string>
     */
    public function permissions(): array
    {
        $permissions = [];

        foreach (self::ENTITIES as $entity) {
            foreach (self::CRUD_ACTIONS as $action) {
                $permissions[] = "{$action}_{$entity}";
            }
        }

        $permissions[] = 'approve_vessel_movement';
        $permissions[] = 'reject_vessel_movement';
        $permissions[] = 'export_vessel_movement';
        $permissions[] = 'download_vessel_document';

        return array_values(array_unique($permissions));
    }
}
