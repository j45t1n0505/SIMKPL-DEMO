<?php

namespace Tests\Feature\Api;

use App\Enums\MovementStatus;
use App\Models\VesselMovement;

class ManifestExportApiTest extends ApiTestCase
{
    public function test_portal_user_can_export_a_single_movement_manifest(): void
    {
        $movement = VesselMovement::query()
            ->where('status', MovementStatus::Approved->value)
            ->firstOrFail();

        $response = $this->actingAsApi($this->portalUser)
            ->get('/api/v1/vessel-movements/'.$movement->id.'/export/excel', [
                'Accept' => 'application/json',
            ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('manifest-', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));
    }

    public function test_single_manifest_export_requires_authentication(): void
    {
        $movement = VesselMovement::query()->firstOrFail();

        $this->getJson('/api/v1/vessel-movements/'.$movement->id.'/export/excel')
            ->assertUnauthorized();
    }

    public function test_single_manifest_export_returns_404_for_unknown_movement(): void
    {
        $this->actingAsApi($this->admin)
            ->getJson('/api/v1/vessel-movements/999999/export/excel')
            ->assertNotFound();
    }
}
