<?php

namespace Database\Factories;

use App\Models\ShippingAgency;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ShippingAgency>
 */
class ShippingAgencyFactory extends Factory
{
    protected $model = ShippingAgency::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => Str::upper(fake()->unique()->bothify('AGN-###')),
            'name' => 'PT '.fake()->company(),
            'npwp' => fake()->numerify('##.###.###.#-###.###'),
            'address' => fake()->address(),
            'city' => fake()->randomElement(['Jakarta', 'Surabaya', 'Makassar', 'Batam', 'Semarang']),
            'province' => fake()->randomElement(['DKI Jakarta', 'Jawa Timur', 'Sulawesi Selatan', 'Kepulauan Riau', 'Jawa Tengah']),
            'phone' => fake()->numerify('021-#######'),
            'email' => fake()->unique()->companyEmail(),
            'contact_person' => fake()->name(),
            'is_active' => true,
            'notes' => 'Agen pelayaran terdaftar dan aktif melayani kapal niaga.',
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
