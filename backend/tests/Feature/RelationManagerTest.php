<?php

namespace Tests\Feature;

use App\Filament\Portal\Resources\Ports\Pages\ViewPort as PortalViewPort;
use App\Filament\Portal\Resources\Ports\RelationManagers\BerthsRelationManager as PortalBerthsRelationManager;
use App\Filament\Portal\Resources\VesselDocuments\RelationManagers\DocumentsRelationManager as PortalDocumentsRelationManager;
use App\Filament\Portal\Resources\VesselMovements\Pages\ViewVesselMovement as PortalViewVesselMovement;
use App\Filament\Portal\Resources\Vessels\Pages\ViewVessel as PortalViewVessel;
use App\Filament\Resources\Ports\Pages\ViewPort;
use App\Filament\Resources\Ports\RelationManagers\BerthsRelationManager;
use App\Filament\Resources\VesselDocuments\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\VesselMovements\Pages\ViewVesselMovement;
use App\Filament\Resources\Vessels\Pages\ViewVessel;
use App\Models\Port;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselDocument;
use App\Models\VesselMovement;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RelationManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_browse_port_berths_and_vessel_documents_relation_managers(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = $this->userWithRole('admin');
        $port = Port::factory()->create();
        $berth = $port->berths()->create([
            'code' => 'RM-01',
            'name' => 'Dermaga Relation Manager',
            'type' => 'dermaga',
            'is_active' => true,
        ]);
        $vessel = Vessel::factory()->create();
        $document = VesselDocument::factory()->for($vessel)->create();
        $movement = VesselMovement::factory()->for($vessel)->for($port)->create();
        $movementDocument = VesselDocument::factory()->for($vessel)->create([
            'vessel_movement_id' => $movement->id,
        ]);

        $this->actingAs($admin);

        Livewire::test(BerthsRelationManager::class, [
            'ownerRecord' => $port,
            'pageClass' => ViewPort::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$berth]);

        Livewire::test(DocumentsRelationManager::class, [
            'ownerRecord' => $vessel,
            'pageClass' => ViewVessel::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$document]);

        Livewire::test(DocumentsRelationManager::class, [
            'ownerRecord' => $movement,
            'pageClass' => ViewVesselMovement::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$movementDocument]);
    }

    public function test_portal_relation_managers_render_related_records_without_mutations(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('portal'));

        $user = $this->userWithRole('user');
        $port = Port::factory()->create();
        $berth = $port->berths()->create([
            'code' => 'PRM-01',
            'name' => 'Dermaga Portal',
            'type' => 'dermaga',
            'is_active' => true,
        ]);
        $vessel = Vessel::factory()->create();
        $document = VesselDocument::factory()->for($vessel)->create();
        $movement = VesselMovement::factory()->for($vessel)->for($port)->create();
        $movementDocument = VesselDocument::factory()->for($vessel)->create([
            'vessel_movement_id' => $movement->id,
        ]);

        $this->actingAs($user);

        Livewire::test(PortalBerthsRelationManager::class, [
            'ownerRecord' => $port,
            'pageClass' => PortalViewPort::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$berth])
            ->assertActionDoesNotExist('create')
            ->assertTableActionDoesNotExist(['edit', 'delete']);

        Livewire::test(PortalDocumentsRelationManager::class, [
            'ownerRecord' => $vessel,
            'pageClass' => PortalViewVessel::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$document])
            ->assertActionDoesNotExist('create')
            ->assertTableActionDoesNotExist(['edit', 'delete']);

        Livewire::test(PortalDocumentsRelationManager::class, [
            'ownerRecord' => $movement,
            'pageClass' => PortalViewVesselMovement::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$movementDocument])
            ->assertActionDoesNotExist('create')
            ->assertTableActionDoesNotExist(['edit', 'delete']);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        return $user;
    }
}
