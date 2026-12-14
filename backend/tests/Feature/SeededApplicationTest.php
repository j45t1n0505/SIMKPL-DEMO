<?php

namespace Tests\Feature;

use App\Enums\MovementType;
use App\Models\Berth;
use App\Models\Port;
use App\Models\ShippingAgency;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselMovement;
use Database\Seeders\BerthSeeder;
use Database\Seeders\PortSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShippingAgencySeeder;
use Database\Seeders\UserSeeder;
use Database\Seeders\VesselMovementSeeder;
use Database\Seeders\VesselSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeededApplicationTest extends TestCase
{
    use RefreshDatabase;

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
    }

    public function test_reference_data_is_seeded_with_the_expected_volume(): void
    {
        $this->assertSame(6, Port::count());
        $this->assertSame(12, Berth::count());
        $this->assertSame(5, ShippingAgency::count());
        $this->assertSame(15, Vessel::count());
        $this->assertSame(33, VesselMovement::count());
        $this->assertSame(5, User::count());

        $this->assertSame(33, VesselMovement::query()->distinct()->count('spb_number'));
        $this->assertSame(33, VesselMovement::query()->distinct()->count('reference_number'));

        VesselMovement::query()->each(function (VesselMovement $movement): void {
            $this->assertMatchesRegularExpression('#^SPB/[A-Z]{3}/\d{4}/\d{4}$#', (string) $movement->spb_number);
            $this->assertMatchesRegularExpression('#^PKK/[A-Z]{3}/\d{4}/\d{4}$#', (string) $movement->reference_number);
            $this->assertNotNull($movement->vessel);
            $this->assertNotNull($movement->port);
            $this->assertNotNull($movement->origin_port_id);
            $this->assertNotNull($movement->destination_port_id);
            $this->assertNotSame($movement->origin_port_id, $movement->destination_port_id);

            if ($movement->movement_type === MovementType::Arrival) {
                $this->assertSame($movement->port_id, $movement->destination_port_id);
            } else {
                $this->assertSame($movement->port_id, $movement->origin_port_id);
            }

            $this->assertNotNull($movement->shipping_agency_id);
            $this->assertNotNull($movement->captain_name);
        });
    }

    public function test_portal_dashboard_lists_and_view_pages_render_with_seeded_data(): void
    {
        $user = User::query()->where('email', 'user@simkpl.test')->firstOrFail();
        $movement = VesselMovement::query()->firstOrFail();
        $port = Port::query()->firstOrFail();
        $vessel = Vessel::query()->firstOrFail();

        $this->actingAs($user);

        $this->get('/portal')->assertOk();
        $this->get(route('filament.portal.resources.ports.index'))->assertOk();
        $this->get(route('filament.portal.resources.berths.index'))->assertOk();
        $this->get(route('filament.portal.resources.shipping-agencies.index'))->assertOk();
        $this->get(route('filament.portal.resources.vessels.index'))->assertOk();
        $this->get(route('filament.portal.resources.vessel-movements.index'))->assertOk();
        $this->get(route('filament.portal.resources.vessel-documents.index'))->assertOk();

        $this->get(route('filament.portal.resources.ports.view', ['record' => $port]))->assertOk();
        $this->get(route('filament.portal.resources.vessels.view', ['record' => $vessel]))->assertOk();
        $this->get(route('filament.portal.resources.vessel-movements.view', ['record' => $movement]))->assertOk();
    }

    public function test_admin_dashboard_and_operational_pages_render_with_seeded_data(): void
    {
        $admin = User::query()->where('email', 'admin@simkpl.test')->firstOrFail();
        $movement = VesselMovement::query()->firstOrFail();
        $port = Port::query()->firstOrFail();

        $this->actingAs($admin);

        $this->get('/admin')->assertOk();
        $this->get('/admin/ports')->assertOk();
        $this->get('/admin/vessel-movements')->assertOk();
        $this->get('/admin/vessel-documents')->assertOk();
        $this->get('/admin/users')->assertOk();

        $this->get(route('filament.admin.resources.ports.view', ['record' => $port]))->assertOk();
        $this->get(route('filament.admin.resources.vessel-movements.view', ['record' => $movement]))->assertOk();
        $this->get(route('filament.admin.resources.vessel-movements.edit', ['record' => $movement]))->assertOk();
    }
}
