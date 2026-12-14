<?php

namespace Database\Factories;

use App\Enums\VesselType;
use App\Models\ShippingAgency;
use App\Models\Vessel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vessel>
 */
class VesselFactory extends Factory
{
    protected $model = Vessel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shipping_agency_id' => ShippingAgency::factory(),
            'name' => 'KM '.fake()->words(2, true),
            'registration_number' => Str::upper(fake()->unique()->bothify('REG-####-???')),
            'imo_number' => 'IMO '.fake()->unique()->numerify('#######'),
            'mmsi' => fake()->unique()->numerify('525#######'),
            'call_sign' => Str::upper(fake()->unique()->bothify('YD??')),
            'flag' => 'Indonesia',
            'type' => VesselType::Cargo->value,
            'gross_tonnage' => fake()->randomFloat(2, 500, 30000),
            'net_tonnage' => fake()->randomFloat(2, 200, 15000),
            'length_overall' => fake()->randomFloat(2, 30, 200),
            'breadth' => fake()->randomFloat(2, 8, 32),
            'depth' => fake()->randomFloat(2, 4, 14),
            'year_built' => fake()->numberBetween(1995, 2024),
            'owner_name' => 'PT '.fake()->company(),
            'master_name' => 'Capt. '.fake()->name(),
            'is_active' => true,
            'notes' => 'Kapal terdaftar dengan dokumen lengkap.',
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    public function ofType(VesselType $type): static
    {
        return $this->state(fn (): array => ['type' => $type->value]);
    }
}
