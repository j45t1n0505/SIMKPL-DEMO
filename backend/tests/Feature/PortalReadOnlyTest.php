<?php

namespace Tests\Feature;

use App\Filament\Portal\Resources\Berths\BerthResource;
use App\Filament\Portal\Resources\Ports\PortResource;
use App\Filament\Portal\Resources\ShippingAgencies\ShippingAgencyResource;
use App\Filament\Portal\Resources\VesselDocuments\VesselDocumentResource;
use App\Filament\Portal\Resources\VesselMovements\VesselMovementResource;
use App\Filament\Portal\Resources\Vessels\VesselResource;
use App\Models\Berth;
use App\Models\Port;
use App\Models\ShippingAgency;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselDocument;
use App\Models\VesselMovement;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PortalReadOnlyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guests_are_redirected_to_the_portal_login_page(): void
    {
        $this->get('/portal')->assertRedirect(route('filament.portal.auth.login'));
        $this->get('/portal/vessel-movements')->assertRedirect(route('filament.portal.auth.login'));
    }

    public function test_portal_user_can_open_every_read_only_index_page(): void
    {
        $user = $this->userWithRole('user');

        $routes = [
            'filament.portal.resources.ports.index',
            'filament.portal.resources.berths.index',
            'filament.portal.resources.shipping-agencies.index',
            'filament.portal.resources.vessels.index',
            'filament.portal.resources.vessel-movements.index',
            'filament.portal.resources.vessel-documents.index',
        ];

        foreach ($routes as $route) {
            $this->actingAs($user)
                ->get(route($route))
                ->assertOk();
        }
    }

    public function test_portal_user_can_open_every_read_only_view_page(): void
    {
        $user = $this->userWithRole('user');
        $agency = ShippingAgency::factory()->create();
        $port = Port::factory()->create();
        $berth = Berth::factory()->for($port)->create();
        $vessel = Vessel::factory()->for($agency)->create();
        $movement = VesselMovement::factory()
            ->for($vessel)
            ->for($port)
            ->create(['berth_id' => $berth->id]);
        $document = VesselDocument::factory()
            ->for($vessel)
            ->create(['vessel_movement_id' => $movement->id]);

        $records = [
            'filament.portal.resources.ports.view' => $port,
            'filament.portal.resources.berths.view' => $berth,
            'filament.portal.resources.shipping-agencies.view' => $agency,
            'filament.portal.resources.vessels.view' => $vessel,
            'filament.portal.resources.vessel-movements.view' => $movement,
            'filament.portal.resources.vessel-documents.view' => $document,
        ];

        foreach ($records as $route => $record) {
            $this->actingAs($user)
                ->get(route($route, ['record' => $record]))
                ->assertOk();
        }
    }

    public function test_portal_resource_routes_do_not_expose_create_or_edit_pages(): void
    {
        $user = $this->userWithRole('user');
        $port = Port::factory()->create();

        $this->actingAs($user)->get('/portal/ports/create')->assertNotFound();
        $this->actingAs($user)->get("/portal/ports/{$port->id}/edit")->assertNotFound();
        $this->actingAs($user)->get('/portal/profile')->assertNotFound();
        $this->actingAs($user)->post('/portal/ports', [])->assertStatus(405);
    }

    public function test_portal_user_is_denied_every_mutating_policy_ability(): void
    {
        $user = $this->userWithRole('user');
        $agency = ShippingAgency::factory()->create();
        $port = Port::factory()->create();
        $berth = Berth::factory()->for($port)->create();
        $vessel = Vessel::factory()->for($agency)->create();
        $movement = VesselMovement::factory()->for($vessel)->for($port)->create();
        $document = VesselDocument::factory()->for($vessel)->create();

        $cases = [
            'create' => [Port::class, Berth::class, ShippingAgency::class, Vessel::class, VesselMovement::class, VesselDocument::class],
            'update' => [$port, $berth, $agency, $vessel, $movement, $document],
            'delete' => [$port, $berth, $agency, $vessel, $movement, $document],
            'restore' => [$port, $berth, $agency, $vessel, $movement, $document],
            'forceDelete' => [$port, $berth, $agency, $vessel, $movement, $document],
        ];

        foreach ($cases as $ability => $arguments) {
            foreach ($arguments as $argument) {
                $this->assertTrue(
                    Gate::forUser($user)->denies($ability, $argument),
                    "Portal user should not be allowed to {$ability} ".(
                        is_string($argument) ? $argument : $argument::class
                    ).'.',
                );
            }
        }

        $this->assertFalse(Gate::forUser($user)->allows('approve', $movement));
        $this->assertFalse(Gate::forUser($user)->allows('reject', $movement));
    }

    public function test_portal_resources_disable_every_mutating_action_at_the_ui_layer(): void
    {
        $agency = ShippingAgency::factory()->create();
        $port = Port::factory()->create();
        $berth = Berth::factory()->for($port)->create();
        $vessel = Vessel::factory()->for($agency)->create();
        $movement = VesselMovement::factory()->for($vessel)->for($port)->create();
        $document = VesselDocument::factory()->for($vessel)->create();

        $checks = [
            [PortResource::class, $port],
            [BerthResource::class, $berth],
            [ShippingAgencyResource::class, $agency],
            [VesselResource::class, $vessel],
            [VesselMovementResource::class, $movement],
            [VesselDocumentResource::class, $document],
        ];

        foreach ($checks as [$resource, $record]) {
            $this->assertFalse($resource::canCreate());
            $this->assertFalse($resource::canEdit($record));
            $this->assertFalse($resource::canDelete($record));
            $this->assertFalse($resource::canDeleteAny());
            $this->assertFalse($resource::canForceDelete($record));
            $this->assertFalse($resource::canForceDeleteAny());
            $this->assertFalse($resource::canRestore($record));
            $this->assertFalse($resource::canRestoreAny());
        }
    }

    public function test_portal_user_can_view_and_export_but_cannot_access_the_admin_panel(): void
    {
        $user = $this->userWithRole('user');

        $this->assertTrue(Gate::forUser($user)->allows('viewAny', Port::class));
        $this->assertTrue(Gate::forUser($user)->allows('viewAny', VesselMovement::class));
        $this->assertTrue(Gate::forUser($user)->allows('export', VesselMovement::class));

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->get('/admin/ports')->assertForbidden();
        $this->actingAs($user)->get('/admin/vessel-movements')->assertForbidden();
    }

    public function test_admin_and_officer_can_access_the_admin_panel(): void
    {
        foreach (['admin', 'officer'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get('/admin')->assertOk();
            $this->actingAs($user)->get('/admin/ports')->assertOk();
            $this->actingAs($user)->get('/admin/vessel-movements')->assertOk();
        }
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        return $user;
    }
}
