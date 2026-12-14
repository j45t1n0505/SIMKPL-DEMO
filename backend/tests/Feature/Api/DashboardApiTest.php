<?php

namespace Tests\Feature\Api;

class DashboardApiTest extends ApiTestCase
{
    public function test_dashboard_returns_stats_chart_and_live_traffic(): void
    {
        $response = $this->actingAsApi($this->portalUser)
            ->getJson('/api/v1/dashboard/stats');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'stats' => [
                        'total_ships_berthed',
                        'eta_today',
                        'etd_today',
                        'total_tonnage_month',
                        'pending_spb',
                        'total_vessels',
                        'active_berths',
                        'generated_at',
                        'timezone',
                    ],
                    'traffic_chart',
                    'live_traffic',
                ],
            ]);

        $this->assertCount(7, $response->json('data.traffic_chart'));
        $this->assertSame('Asia/Jakarta', $response->json('data.stats.timezone'));
        $this->assertIsNumeric($response->json('data.stats.total_tonnage_month'));
    }

    public function test_master_data_returns_dropdowns_and_berth_availability(): void
    {
        $response = $this->actingAsApi($this->admin)
            ->getJson('/api/v1/master-data');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'ports',
                    'berths',
                    'shipping_agencies',
                    'vessels',
                    'options' => [
                        'vessel_types',
                        'berth_types',
                        'movement_types',
                        'movement_statuses',
                        'document_types',
                    ],
                    'counts',
                ],
            ]);

        $this->assertCount(6, $response->json('data.ports'));
        $this->assertCount(12, $response->json('data.berths'));
        $this->assertCount(15, $response->json('data.vessels'));

        $statuses = collect($response->json('data.berths'))->pluck('availability_status')->unique()->values();
        $this->assertTrue($statuses->every(fn (string $status): bool => in_array($status, ['available', 'occupied', 'maintenance'], true)));
    }
}
