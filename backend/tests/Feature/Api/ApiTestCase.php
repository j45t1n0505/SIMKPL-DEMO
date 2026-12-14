<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Database\Seeders\BerthSeeder;
use Database\Seeders\PortSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShippingAgencySeeder;
use Database\Seeders\UserSeeder;
use Database\Seeders\VesselMovementSeeder;
use Database\Seeders\VesselSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $officer;

    protected User $portalUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            UserSeeder::class,
            PortSeeder::class,
            ShippingAgencySeeder::class,
            BerthSeeder::class,
            VesselSeeder::class,
            VesselMovementSeeder::class,
        ]);

        $this->admin = User::query()->where('email', 'admin@simkpl.test')->firstOrFail();
        $this->officer = User::query()->where('email', 'officer@simkpl.test')->firstOrFail();
        $this->portalUser = User::query()->where('email', 'user@simkpl.test')->firstOrFail();
    }

    protected function actingAsApi(User $user): static
    {
        Sanctum::actingAs($user);

        return $this->withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);
    }
}
