<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_event' => strtoupper(fake()->unique()->bothify('EVT-###??')),
            'nama_event' => fake()->sentence(3),
            'penyelenggara' => fake()->company(),
            'lokasi' => fake()->city(),
            'harga_tiket' => fake()->numberBetween(0, 500000),
            'user_id' => User::factory(),
        ];
    }
}
