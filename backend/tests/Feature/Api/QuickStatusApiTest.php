<?php

namespace Tests\Feature\Api;

use App\Enums\MovementStatus;
use App\Models\VesselMovement;

class QuickStatusApiTest extends ApiTestCase
{
    public function test_officer_can_drive_the_full_quick_status_sequence(): void
    {
        $create = $this->actingAsApi($this->officer)
            ->postJson('/api/v1/vessel-movements', $this->validPayload([
                'voyage_number' => 'VOY-QUICK-001',
                'movement_type' => 'arrival',
            ]));

        $create->assertCreated();
        $id = (int) $create->json('data.movement.id');

        $approve = $this->actingAsApi($this->officer)
            ->patchJson('/api/v1/vessel-movements/'.$id.'/quick-status');

        $approve->assertOk()
            ->assertJsonPath('data.applied_action', 'approve')
            ->assertJsonPath('data.movement.status', MovementStatus::Approved->value)
            ->assertJsonPath('data.movement.voyage_phase', 'anchored')
            ->assertJsonPath('data.movement.voyage_progress', 30)
            ->assertJsonPath('data.movement.quick_action.action', 'mark_arrived')
            ->assertJsonPath('data.movement.can.quick_status', true);

        $this->assertNotNull($approve->json('data.movement.spb_number'));
        $this->assertNotNull($approve->json('data.movement.spb_date'));

        $arrived = $this->actingAsApi($this->officer)
            ->patchJson('/api/v1/vessel-movements/'.$id.'/quick-status', ['action' => 'mark_arrived']);

        $arrived->assertOk()
            ->assertJsonPath('data.applied_action', 'mark_arrived')
            ->assertJsonPath('data.movement.voyage_phase', 'berthed')
            ->assertJsonPath('data.movement.voyage_progress', 55)
            ->assertJsonPath('data.movement.quick_action.action', 'mark_berthed');

        $this->assertNotNull($arrived->json('data.movement.ata'));

        $berthed = $this->actingAsApi($this->officer)
            ->patchJson('/api/v1/vessel-movements/'.$id.'/quick-status', ['action' => 'mark_berthed']);

        $berthed->assertOk()
            ->assertJsonPath('data.applied_action', 'mark_berthed')
            ->assertJsonPath('data.movement.voyage_phase', 'cleared')
            ->assertJsonPath('data.movement.voyage_progress', 85)
            ->assertJsonPath('data.movement.quick_action.action', 'mark_departed');

        $this->assertNotNull($berthed->json('data.movement.atb'));

        $departed = $this->actingAsApi($this->officer)
            ->patchJson('/api/v1/vessel-movements/'.$id.'/quick-status', ['action' => 'mark_departed']);

        $departed->assertOk()
            ->assertJsonPath('data.applied_action', 'mark_departed')
            ->assertJsonPath('data.movement.status', MovementStatus::Completed->value)
            ->assertJsonPath('data.movement.voyage_phase', 'departed')
            ->assertJsonPath('data.movement.voyage_progress', 100)
            ->assertJsonPath('data.movement.quick_action', null)
            ->assertJsonPath('data.movement.can.quick_status', false);

        $movement = VesselMovement::query()->findOrFail($id);
        $this->assertNotNull($movement->actual_arrival_at);
        $this->assertNotNull($movement->berthed_at);
        $this->assertNotNull($movement->actual_departure_at);
        $this->assertSame($this->officer->id, $movement->approved_by);

        $this->actingAsApi($this->officer)
            ->patchJson('/api/v1/vessel-movements/'.$id.'/quick-status')
            ->assertStatus(422);
    }

    public function test_portal_user_cannot_use_quick_status_and_never_receives_the_action(): void
    {
        $movement = VesselMovement::query()
            ->where('status', MovementStatus::Pending->value)
            ->firstOrFail();

        $detail = $this->actingAsApi($this->portalUser)
            ->getJson('/api/v1/vessel-movements/'.$movement->id);

        $detail->assertOk()
            ->assertJsonPath('data.movement.quick_action', null)
            ->assertJsonPath('data.movement.can.quick_status', false);

        $this->actingAsApi($this->portalUser)
            ->patchJson('/api/v1/vessel-movements/'.$movement->id.'/quick-status')
            ->assertForbidden();
    }

    public function test_quick_status_rejects_an_action_that_skips_the_current_phase(): void
    {
        $movement = VesselMovement::query()
            ->where('status', MovementStatus::Approved->value)
            ->whereNull('actual_arrival_at')
            ->firstOrFail();

        $this->actingAsApi($this->officer)
            ->patchJson('/api/v1/vessel-movements/'.$movement->id.'/quick-status', ['action' => 'mark_departed'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('action');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        $port = \App\Models\Port::query()->firstOrFail();
        $vessel = \App\Models\Vessel::query()->with('shippingAgency')->firstOrFail();
        $origin = \App\Models\Port::query()->where('id', '!=', $port->id)->firstOrFail();
        $berth = \App\Models\Berth::query()->where('port_id', $port->id)->firstOrFail();

        return array_merge([
            'vessel_id' => $vessel->id,
            'port_id' => $port->id,
            'movement_type' => 'arrival',
            'berth_id' => $berth->id,
            'shipping_agency_id' => $vessel->shipping_agency_id,
            'origin_port_id' => $origin->id,
            'destination_port_id' => $port->id,
            'spb_date' => now()->toDateString(),
            'voyage_number' => 'VOY-QUICK-'.fake()->numerify('###'),
            'captain_name' => 'Capt. Quick Test',
            'arrival_at' => now()->addDay()->toIso8601String(),
            'departure_at' => now()->addDays(2)->toIso8601String(),
            'crew_count' => 24,
            'passenger_count' => 0,
            'cargo_description' => 'Petikemas uji quick-status',
            'cargo_tonnage' => 1250.50,
            'purpose' => 'Pengujian quick-status',
            'notes' => 'Dibuat oleh PHPUnit.',
        ], $overrides);
    }
}
