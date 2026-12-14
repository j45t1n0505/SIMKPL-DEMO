<?php

namespace Database\Factories;

use App\Enums\PortType;
use App\Models\Port;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Port>
 */
class PortFactory extends Factory
{
    protected $model = Port::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $city = fake()->randomElement(['Jakarta Utara', 'Surabaya', 'Semarang', 'Makassar', 'Batam', 'Balikpapan']);

        return [
            'code' => Str::upper(fake()->unique()->bothify('???')),
            'name' => 'Pelabuhan '.$city,
            'city' => $city,
            'province' => fake()->randomElement(['DKI Jakarta', 'Jawa Timur', 'Jawa Tengah', 'Sulawesi Selatan', 'Kepulauan Riau', 'Kalimantan Timur']),
            'type' => PortType::PublicPort->value,
            'latitude' => fake()->latitude(-11, 6),
            'longitude' => fake()->longitude(95, 141),
            'address' => fake()->address(),
            'phone' => fake()->numerify('021-#######'),
            'email' => fake()->unique()->companyEmail(),
            'description' => 'Pelabuhan umum dengan fasilitas terminal dan dermaga komersial.',
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
