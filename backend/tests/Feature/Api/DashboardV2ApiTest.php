<?php

namespace Tests\Feature\Api;

class DashboardV2ApiTest extends ApiTestCase
{
    public function test_portal_user_can_load_the_vts_overview_radar_and_capabilities(): void
    {
        $response = $this->actingAsApi($this->portalUser)
            ->getJson('/api/v1/dashboard/v2-overview');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.capabilities.is_read_only', true)
            ->assertJsonPath('data.capabilities.can_create_movements', false)
            ->assertJsonPath('data.capabilities.can_export', true)
            ->assertJsonStructure([
                'data' => [
                    'stats' => [
                        'total_ships_berthed',
                        'occupancy_rate',
                        'occupied_berths',
                        'available_berths',
                        'maintenance_berths',
                        'total_berths',
                        'active_berths',
                        'eta_today',
                        'etd_today',
                        'pending_spb',
                        'ready_departure',
                        'total_tonnage_month',
                        'tonnage_unit',
                        'total_vessels',
                        'documents_expiring_30_days',
                        'generated_at',
                        'timezone',
                    ],
                    'berths' => [
                        '*' => [
                            'id',
                            'code',
                            'name',
                            'length_m',
                            'availability_status',
                            'occupancy_percent',
                            'is_over_capacity',
                            'vessel',
                            'movement',
                        ],
                    ],
                    'traffic_chart',
                    'active_vessels',
                    'recent_movements',
                    'capabilities',
                ],
            ]);

        $this->assertCount(12, $response->json('data.berths'));
        $this->assertCount(7, $response->json('data.traffic_chart'));
        $this->assertSame('Asia/Jakarta', $response->json('data.stats.timezone'));

        $occupied = collect($response->json('data.berths'))
            ->where('availability_status', 'occupied')
            ->values();

        $this->assertGreaterThan(0, $occupied->count());
        $this->assertGreaterThan(0, $response->json('data.stats.total_ships_berthed'));

        foreach ($response->json('data.berths') as $berth) {
            $this->assertContains($berth['availability_status'], ['available', 'occupied', 'maintenance']);
            $this->assertIsNumeric($berth['occupancy_percent']);

            if ($berth['availability_status'] === 'occupied') {
                $this->assertNotNull($berth['vessel']);
                $this->assertNotNull($berth['movement']['voyage_phase']);
            }
        }
    }

    public function test_overview_can_be_scoped_to_a_single_port(): void
    {
        $all = $this->actingAsApi($this->admin)
            ->getJson('/api/v1/dashboard/v2-overview');

        $portId = $all->json('data.berths.0.port_id');

        $filtered = $this->actingAsApi($this->admin)
            ->getJson('/api/v1/dashboard/v2-overview?port_id='.$portId);

        $filtered->assertOk()
            ->assertJsonPath('data.port.id', $portId);

        foreach ($filtered->json('data.berths') as $berth) {
            $this->assertSame($portId, $berth['port_id']);
        }
    }

    public function test_overview_requires_authentication(): void
    {
        $this->getJson('/api/v1/dashboard/v2-overview')->assertUnauthorized();
    }
}
