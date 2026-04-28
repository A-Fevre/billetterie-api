<?php

namespace Tests\Feature\Api;

use App\Application\Events\TicketPurchased;
use App\Domain\Event\EventModel;
use App\Domain\Ticket\TicketModel;
use App\Domain\Ticket\TicketStatus;
use App\Domain\Ticket\TicketType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private EventModel $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->event = EventModel::factory()->create([
            'user_id' => $this->user->id,
            'is_published' => true,
            'date' => Carbon::now()->addDays(10),
            'price_cents' => 1000,
            'capacity' => 50,
            'capacity_remaining' => 50,
            'currency' => 'eur',
        ]);
    }

    public function test_can_list_own_tickets(): void
    {
        TicketModel::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
        ]);

        $otherUser = User::factory()->create();
        TicketModel::factory()->create([
            'user_id' => $otherUser->id,
            'event_id' => $this->event->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/tickets')
            ->assertStatus(200);

        $this->assertCount(3, $response->json());
    }

    public function test_list_tickets_returns_empty_when_no_tickets(): void
    {
        $this->actingAs($this->user)
            ->getJson('/api/tickets')
            ->assertStatus(200)
            ->assertExactJson([]);
    }

    public function test_list_tickets_requires_authentication(): void
    {
        $this->getJson('/api/tickets')
            ->assertStatus(401);
    }

    public function test_can_purchase_a_standard_ticket(): void
    {
        Event::fake();

        $response = $this->actingAs($this->user)
            ->postJson("/api/events/{$this->event->id}/tickets/purchase", [
                'type' => TicketType::STANDARD->value,
                'quantity' => 1,
                'payment_intent_id' => 'pi_test_123',
            ]);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'status' => TicketStatus::PENDING->value,
                'payment_intent_id' => 'pi_test_123',
            ]);

        $this->assertDatabaseHas('tickets', [
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'price_cents' => 1000,
            'status' => 'pending',
        ]);

        Event::assertDispatched(TicketPurchased::class);
    }

    public function test_purchase_returns_422_when_event_not_available(): void
    {
        $this->actingAs($this->user)
            ->postJson('/api/events/999/tickets/purchase', [
                'type' => TicketType::STANDARD->value,
                'quantity' => 1,
                'payment_intent_id' => 'pi_test',
            ])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Event not found or not available.']);
    }

    public function test_purchase_returns_422_when_capacity_exceeded(): void
    {
        $this->event->capacity_remaining = 1;
        $this->event->save();

        $this->actingAs($this->user)
            ->postJson("/api/events/{$this->event->id}/tickets/purchase", [
                'type' => TicketType::STANDARD->value,
                'quantity' => 5,
                'payment_intent_id' => 'pi_test',
            ])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Not enough capacity remaining.']);
    }

    public function test_purchase_validates_ticket_type(): void
    {
        $this->actingAs($this->user)
            ->postJson("/api/events/{$this->event->id}/tickets/purchase", [
                'type' => 'invalid_type',
                'quantity' => 1,
                'payment_intent_id' => 'pi_test',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['type']);
    }

    public function test_can_view_own_ticket(): void
    {
        $ticket = TicketModel::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
        ]);

        $this->actingAs($this->user)
            ->getJson("/api/tickets/{$ticket->id}")
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $ticket->id]);
    }

    public function test_cannot_view_another_users_ticket(): void
    {
        $otherUser = User::factory()->create();
        $ticket = TicketModel::factory()->create([
            'user_id' => $otherUser->id,
            'event_id' => $this->event->id,
        ]);

        $this->actingAs($this->user)
            ->getJson("/api/tickets/{$ticket->id}")
            ->assertStatus(404);
    }

    public function test_can_cancel_own_pending_ticket(): void
    {
        $ticket = TicketModel::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'status' => TicketStatus::CONFIRMED->value,
        ]);

        $this->actingAs($this->user)
            ->postJson("/api/tickets/{$ticket->id}/cancel")
            ->assertStatus(200)
            ->assertJsonFragment(['message' => 'Ticket cancelled successfully.']);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_cannot_cancel_already_cancelled_ticket(): void
    {
        $ticket = TicketModel::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'status' => TicketStatus::CANCELLED->value,
        ]);

        $this->actingAs($this->user)
            ->postJson("/api/tickets/{$ticket->id}/cancel")
            ->assertStatus(422);
    }
}
