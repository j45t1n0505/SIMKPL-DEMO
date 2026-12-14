<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            UserSeeder::class,
            PortSeeder::class,
            ShippingAgencySeeder::class,
            BerthSeeder::class,
            VesselSeeder::class,
            VesselMovementSeeder::class,
            VesselDocumentSeeder::class,
        ]);
    }
}
