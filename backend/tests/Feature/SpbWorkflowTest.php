<?php

namespace Tests\Feature;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\Port;
use App\Models\ShippingAgency;
use App\Models\User;
use App\Models\Vessel;
use App\Services\VesselMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SpbWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private VesselMovementService $service;

    private Port $port;

    private Vessel $vessel;

    private User $officer;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-06-15 09:00:00');

        $this->service = app(VesselMovementService::class);
        $this->port = Port::factory()->create(['code' => 'TJP']);
        $this->vessel = Vessel::factory()
            ->for(ShippingAgency::factory())
            ->create([
                'name' => 'KM Uji Coba',
                'master_name' => 'Capt. Uji',
            ]);
        $this->officer = User::factory()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_creating_a_movement_generates_an_spb_number_and_inherits_vessel_data(): void
    {
        $movement = $this->service->create($this->movementData());

        $this->assertSame(MovementStatus::Draft, $movement->status);
        $this->assertSame('SPB/TJP/2026/0001', $movement->spb_number);
        $this->assertSame('PKK/TJP/2026/0001', $movement->reference_number);
        $this->assertSame($this->port->id, $movement->destination_port_id);
        $this->assertNull($movement->origin_port_id);
        $this->assertSame($this->vessel->shipping_agency_id, $movement->shipping_agency_id);
        $this->assertSame('Capt. Uji', $movement->captain_name);
        $this->assertSame('VOY-001', $movement->voyage_number);
        $this->assertNull($movement->submitted_at);
    }

    public function test_creating_a_departure_movement_uses_the_current_port_as_origin(): void
    {
        $movement = $this->service->create($this->movementData([
            'movement_type' => MovementType::Departure,
            'arrival_at' => null,
            'departure_at' => now()->addHours(6),
        ]));

        $this->assertSame($this->port->id, $movement->origin_port_id);
        $this->assertNull($movement->destination_port_id);
        $this->assertMatchesRegularExpression('#^PKK/TJP/2026/\d{4}$#', (string) $movement->reference_number);
    }

    public function test_spb_numbers_are_sequential_per_port(): void
    {
        $first = $this->service->create($this->movementData());
        $second = $this->service->create($this->movementData(['voyage_number' => 'VOY-002']));

        $this->assertSame('SPB/TJP/2026/0001', $first->spb_number);
        $this->assertSame('SPB/TJP/2026/0002', $second->spb_number);
    }

    public function test_draft_movement_can_be_submitted_and_approved(): void
    {
        $movement = $this->service->create($this->movementData());

        $movement = $this->service->submit($movement);

        $this->assertSame(MovementStatus::Pending, $movement->status);
        $this->assertNotNull($movement->submitted_at);

        $movement = $this->service->approve($movement, $this->officer);

        $this->assertSame(MovementStatus::Approved, $movement->status);
        $this->assertSame($this->officer->id, $movement->approved_by);
        $this->assertNotNull($movement->approved_at);
        $this->assertSame('2026-06-15', $movement->spb_date?->toDateString());
    }

    public function test_rejected_movement_can_be_corrected_and_resubmitted(): void
    {
        $movement = $this->service->create($this->movementData());
        $movement = $this->service->submit($movement);
        $movement = $this->service->reject($movement, $this->officer, 'Dokumen manifest belum lengkap.');

        $this->assertSame(MovementStatus::Rejected, $movement->status);
        $this->assertSame('Dokumen manifest belum lengkap.', $movement->rejection_reason);
        $this->assertSame($this->officer->id, $movement->approved_by);

        $movement = $this->service->submit($movement);

        $this->assertSame(MovementStatus::Pending, $movement->status);
        $this->assertNull($movement->rejection_reason);
    }

    public function test_rejection_requires_a_reason(): void
    {
        $movement = $this->service->create($this->movementData());
        $movement = $this->service->submit($movement);

        $this->expectException(ValidationException::class);

        $this->service->reject($movement, $this->officer, '   ');
    }

    public function test_only_pending_movements_can_be_rejected(): void
    {
        $movement = $this->service->create($this->movementData());

        $this->expectException(ValidationException::class);

        $this->service->reject($movement, $this->officer, 'Tidak valid.');
    }

    public function test_approved_movement_can_be_completed(): void
    {
        $movement = $this->service->create($this->movementData());
        $movement = $this->service->submit($movement);
        $movement = $this->service->approve($movement, $this->officer);

        $movement = $this->service->complete($movement);

        $this->assertSame(MovementStatus::Completed, $movement->status);
    }

    public function test_movement_cannot_be_completed_before_approval(): void
    {
        $movement = $this->service->create($this->movementData());

        $this->expectException(ValidationException::class);

        $this->service->complete($movement);
    }

    public function test_pending_movement_can_be_cancelled(): void
    {
        $movement = $this->service->create($this->movementData());
        $movement = $this->service->submit($movement);

        $movement = $this->service->cancel($movement, 'Jadwal pelayaran berubah.');

        $this->assertSame(MovementStatus::Cancelled, $movement->status);
        $this->assertSame('Jadwal pelayaran berubah.', $movement->rejection_reason);
    }

    public function test_completed_movement_cannot_be_cancelled_again(): void
    {
        $movement = $this->service->create($this->movementData());
        $movement = $this->service->submit($movement);
        $movement = $this->service->approve($movement, $this->officer);
        $movement = $this->service->complete($movement);

        $this->expectException(ValidationException::class);

        $this->service->cancel($movement);
    }

    public function test_approved_movement_cannot_be_soft_deleted(): void
    {
        $movement = $this->service->create($this->movementData());
        $movement = $this->service->submit($movement);
        $movement = $this->service->approve($movement, $this->officer);

        $this->expectException(ValidationException::class);

        $this->service->delete($movement);
    }

    public function test_draft_movement_can_be_soft_deleted_and_restored(): void
    {
        $movement = $this->service->create($this->movementData());

        $this->service->delete($movement);

        $this->assertSoftDeleted('vessel_movements', ['id' => $movement->id]);

        $this->service->restore($movement);

        $this->assertNotSoftDeleted('vessel_movements', ['id' => $movement->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function movementData(array $overrides = []): array
    {
        return array_merge([
            'vessel_id' => $this->vessel->id,
            'port_id' => $this->port->id,
            'movement_type' => MovementType::Arrival,
            'voyage_number' => ' voy-001 ',
            'arrival_at' => now()->addHours(3),
            'crew_count' => 18,
            'passenger_count' => 0,
            'cargo_description' => 'Petikemas',
            'cargo_tonnage' => 1200.50,
            'purpose' => 'Bongkar muat',
        ], $overrides);
    }
}
