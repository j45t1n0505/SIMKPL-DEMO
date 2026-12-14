<?php

namespace Tests\Feature\Api;

use App\Enums\MovementStatus;
use App\Models\Berth;
use App\Models\Port;
use App\Models\Vessel;
use App\Models\VesselMovement;

class VesselMovementApiTest extends ApiTestCase
{
    public function test_portal_user_can_browse_search_and_filter_movements(): void
    {
        $response = $this->actingAsApi($this->portalUser)
            ->getJson('/api/v1/vessel-movements?per_page=5&sort_by=created_at&sort_dir=desc');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'reference_number',
                        'spb_number',
                        'movement_type',
                        'status',
                        'route_label',
                        'vessel',
                        'port',
                        'timeline',
                    ],
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total', 'has_more_pages'],
            ]);

        $this->assertLessThanOrEqual(5, count($response->json('data')));

        $search = $this->actingAsApi($this->portalUser)
            ->getJson('/api/v1/vessel-movements?search=Samudera');

        $search->assertOk();
        $this->assertGreaterThan(0, count($search->json('data')));

        $filtered = $this->actingAsApi($this->portalUser)
            ->getJson('/api/v1/vessel-movements?status='.MovementStatus::Approved->value.'&per_page=100');

        $filtered->assertOk();

        foreach ($filtered->json('data') as $movement) {
            $this->assertSame(MovementStatus::Approved->value, $movement['status']);
        }
    }

    public function test_detail_contains_relations_timeline_and_capabilities(): void
    {
        $movement = VesselMovement::query()->with('vessel')->firstOrFail();

        $response = $this->actingAsApi($this->portalUser)
            ->getJson('/api/v1/vessel-movements/'.$movement->id);

        $response->assertOk()
            ->assertJsonPath('data.movement.id', $movement->id)
            ->assertJsonPath('data.movement.can.update', false)
            ->assertJsonPath('data.movement.can.delete', false)
            ->assertJsonCount(5, 'data.movement.timeline');

        $this->assertNotNull($response->json('data.movement.vessel.name'));
        $this->assertNotNull($response->json('data.movement.port.name'));
    }

    public function test_portal_user_is_forbidden_from_all_mutations(): void
    {
        $movement = VesselMovement::query()->where('status', MovementStatus::Draft->value)->firstOrFail();
        $payload = $this->validPayload();

        $this->actingAsApi($this->portalUser)
            ->postJson('/api/v1/vessel-movements', $payload)
            ->assertForbidden();

        $this->actingAsApi($this->portalUser)
            ->putJson('/api/v1/vessel-movements/'.$movement->id, ['voyage_number' => 'VOY-HACK'])
            ->assertForbidden();

        $this->actingAsApi($this->portalUser)
            ->deleteJson('/api/v1/vessel-movements/'.$movement->id)
            ->assertForbidden();

        $this->actingAsApi($this->portalUser)
            ->patchJson('/api/v1/vessel-movements/'.$movement->id.'/status', ['action' => 'approve'])
            ->assertForbidden();
    }

    public function test_officer_can_create_and_update_a_movement(): void
    {
        $create = $this->actingAsApi($this->officer)
            ->postJson('/api/v1/vessel-movements', $this->validPayload([
                'voyage_number' => 'voy-api-001',
                'purpose' => 'Uji integrasi API',
            ]));

        $create->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.movement.status', MovementStatus::Draft->value)
            ->assertJsonPath('data.movement.voyage_number', 'VOY-API-001')
            ->assertJsonPath('data.movement.can.update', true);

        $this->assertStringStartsWith('PKK/', (string) $create->json('data.movement.reference_number'));
        $this->assertStringStartsWith('SPB/', (string) $create->json('data.movement.spb_number'));

        $id = $create->json('data.movement.id');

        $this->actingAsApi($this->officer)
            ->putJson('/api/v1/vessel-movements/'.$id, [
                'purpose' => 'Uji update API',
                'crew_count' => 31,
            ])
            ->assertOk()
            ->assertJsonPath('data.movement.purpose', 'Uji update API')
            ->assertJsonPath('data.movement.crew_count', 31);
    }

    public function test_admin_can_delete_a_draft_movement_but_not_an_approved_one(): void
    {
        $draft = VesselMovement::query()->where('status', MovementStatus::Draft->value)->firstOrFail();

        $this->actingAsApi($this->admin)
            ->deleteJson('/api/v1/vessel-movements/'.$draft->id)
            ->assertOk();

        $this->assertSoftDeleted('vessel_movements', ['id' => $draft->id]);

        $approved = VesselMovement::query()->where('status', MovementStatus::Approved->value)->firstOrFail();

        $this->actingAsApi($this->admin)
            ->deleteJson('/api/v1/vessel-movements/'.$approved->id)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_spb_workflow_can_be_driven_from_the_mobile_api(): void
    {
        $create = $this->actingAsApi($this->officer)
            ->postJson('/api/v1/vessel-movements', $this->validPayload());

        $create->assertCreated();
        $id = $create->json('data.movement.id');

        $this->actingAsApi($this->officer)
            ->patchJson('/api/v1/vessel-movements/'.$id.'/status', ['action' => 'submit'])
            ->assertOk()
            ->assertJsonPath('data.movement.status', MovementStatus::Pending->value)
            ->assertJsonPath('data.movement.is_pending', true);

        $this->actingAsApi($this->admin)
            ->patchJson('/api/v1/vessel-movements/'.$id.'/status', ['action' => 'approve'])
            ->assertOk()
            ->assertJsonPath('data.movement.status', MovementStatus::Approved->value)
            ->assertJsonPath('data.movement.can.approve', false);

        $movement = VesselMovement::query()->findOrFail($id);
        $this->assertNotNull($movement->approved_at);
        $this->assertNotNull($movement->spb_date);
        $this->assertSame($this->admin->id, $movement->approved_by);
    }

    public function test_rejection_requires_a_reason(): void
    {
        $movement = VesselMovement::query()->where('status', MovementStatus::Pending->value)->firstOrFail();

        $this->actingAsApi($this->admin)
            ->patchJson('/api/v1/vessel-movements/'.$movement->id.'/status', ['action' => 'reject'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->actingAsApi($this->admin)
            ->patchJson('/api/v1/vessel-movements/'.$movement->id.'/status', [
                'action' => 'reject',
                'reason' => 'Dokumen manifest belum lengkap.',
            ])
            ->assertOk()
            ->assertJsonPath('data.movement.status', MovementStatus::Rejected->value)
            ->assertJsonPath('data.movement.rejection_reason', 'Dokumen manifest belum lengkap.');
    }

    public function test_berth_must_belong_to_the_selected_port(): void
    {
        $port = Port::query()->firstOrFail();
        $otherPort = Port::query()->where('id', '!=', $port->id)->firstOrFail();
        $foreignBerth = Berth::query()->where('port_id', $otherPort->id)->firstOrFail();

        $this->actingAsApi($this->officer)
            ->postJson('/api/v1/vessel-movements', $this->validPayload([
                'port_id' => $port->id,
                'berth_id' => $foreignBerth->id,
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('berth_id');
    }

    public function test_portal_user_can_export_the_filtered_excel_report(): void
    {
        $response = $this->actingAsApi($this->portalUser)
            ->get('/api/v1/vessel-movements/export/excel?status=approved', [
                'Accept' => 'application/json',
            ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/vessel-movements')->assertUnauthorized();
        $this->getJson('/api/v1/dashboard/stats')->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        $port = Port::query()->firstOrFail();
        $vessel = Vessel::query()->with('shippingAgency')->firstOrFail();
        $origin = Port::query()->where('id', '!=', $port->id)->firstOrFail();
        $berth = Berth::query()->where('port_id', $port->id)->firstOrFail();

        return array_merge([
            'vessel_id' => $vessel->id,
            'port_id' => $port->id,
            'movement_type' => 'arrival',
            'berth_id' => $berth->id,
            'shipping_agency_id' => $vessel->shipping_agency_id,
            'origin_port_id' => $origin->id,
            'destination_port_id' => $port->id,
            'spb_date' => now()->toDateString(),
            'voyage_number' => 'VOY-API-'.fake()->numerify('###'),
            'captain_name' => 'Capt. API Test',
            'arrival_at' => now()->addDay()->toIso8601String(),
            'departure_at' => now()->addDays(2)->toIso8601String(),
            'crew_count' => 24,
            'passenger_count' => 0,
            'cargo_description' => 'Petikemas uji integrasi',
            'cargo_tonnage' => 1250.50,
            'purpose' => 'Pengujian API',
            'notes' => 'Dibuat oleh PHPUnit.',
        ], $overrides);
    }
}
