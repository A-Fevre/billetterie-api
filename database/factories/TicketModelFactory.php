<?php

namespace Database\Factories;

use App\Domain\Event\EventModel;
use App\Domain\Ticket\TicketModel;
use App\Domain\Ticket\TicketStatus;
use App\Domain\Ticket\TicketType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TicketModel>
 */
class TicketModelFactory extends Factory
{
    protected $model = TicketModel::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'event_id' => EventModel::factory(),
            'type' => TicketType::STANDARD->value,
            'status' => TicketStatus::PENDING->value,
            'price_cents' => $this->faker->numberBetween(500, 10000),
            'currency' => 'eur',
            'payment_intent_id' => 'pi_test_'.Str::random(10),
            'qr_token' => null,
            'expires_at' => now()->addMinutes(15),
        ];
    }
}
