<?php

namespace Database\Factories;

use App\Domain\Event\EventModel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventModel>
 */
class EventModelFactory extends Factory
{
    protected $model = EventModel::class;

    public function definition(): array
    {
        $capacity = $this->faker->numberBetween(10, 500);

        return [
            'user_id' => User::factory(),
            'name' => $this->faker->sentence(3),
            'description' => $this->faker->paragraph(),
            'location' => $this->faker->city(),
            'date' => Carbon::now()->addDays($this->faker->numberBetween(5, 90)),
            'capacity' => $capacity,
            'capacity_remaining' => $capacity,
            'price_cents' => $this->faker->numberBetween(500, 10000),
            'currency' => 'eur',
            'is_published' => true,
        ];
    }
}
