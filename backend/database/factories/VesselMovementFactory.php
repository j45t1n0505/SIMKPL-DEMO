<?php

namespace Database\Factories;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\Port;
use App\Models\Vessel;
use App\Models\VesselMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VesselMovement>
 */
class VesselMovementFactory extends Factory
{
    protected $model = VesselMovement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vessel_id' => Vessel::factory(),
            'port_id' => Port::factory(),
            'berth_id' => null,
            'shipping_agency_id' => null,
            'approved_by' => null,
            'spb_date' => null,
            'movement_type' => MovementType::Arrival->value,
            'status' => MovementStatus::Draft->value,
            'voyage_number' => fake()->bothify('VOY-####-???'),
            'captain_name' => 'Capt. '.fake()->name(),
            'arrival_at' => now()->addDay()->setTime(8, 0),
            'departure_at' => null,
            'actual_arrival_at' => null,
            'actual_departure_at' => null,
            'crew_count' => fake()->numberBetween(8, 30),
            'passenger_count' => 0,
            'cargo_description' => fake()->randomElement(['Petikemas 20 feet', 'Batu bara', 'CPO dalam tangki', 'Semen curah']),
            'cargo_tonnage' => fake()->randomFloat(2, 100, 5000),
            'purpose' => fake()->randomElement(['Bongkar muat', 'Pengisian bahan bakar', 'Reparasi', 'Persinggahan']),
            'notes' => null,
            'submitted_at' => null,
            'approved_at' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'status' => MovementStatus::Pending->value,
            'submitted_at' => now(),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => MovementStatus::Approved->value,
            'submitted_at' => now()->subDay(),
            'approved_at' => now(),
            'spb_date' => now()->toDateString(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => MovementStatus::Completed->value,
            'submitted_at' => now()->subDays(3),
            'approved_at' => now()->subDays(2),
            'spb_date' => now()->subDays(2)->toDateString(),
            'actual_arrival_at' => now()->subDay(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => MovementStatus::Rejected->value,
            'submitted_at' => now()->subDay(),
            'rejection_reason' => 'Dokumen kelaiklautan belum lengkap.',
        ]);
    }

    public function departure(): static
    {
        return $this->state(fn (): array => [
            'movement_type' => MovementType::Departure->value,
            'arrival_at' => null,
            'departure_at' => now()->addDay()->setTime(17, 0),
        ]);
    }
}
