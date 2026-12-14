<?php

namespace Database\Factories;

use App\Enums\BerthType;
use App\Models\Berth;
use App\Models\Port;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Berth>
 */
class BerthFactory extends Factory
{
    protected $model = Berth::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'port_id' => Port::factory(),
            'code' => Str::upper(fake()->unique()->bothify('BRT-###')),
            'name' => 'Dermaga '.fake()->numberBetween(1, 20).' '.fake()->randomElement(['Utara', 'Selatan', 'Timur', 'Barat']),
            'type' => BerthType::Pier->value,
            'length_m' => fake()->randomFloat(2, 80, 350),
            'depth_m' => fake()->randomFloat(2, 5, 16),
            'capacity_gt' => fake()->numberBetween(5000, 80000),
            'is_active' => true,
            'notes' => 'Kondisi dermaga baik dan dilengkapi fasilitas tambat.',
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
