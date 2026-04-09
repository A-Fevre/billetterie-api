<?php

namespace Tests\Feature\Api;

use App\Domain\Event\EventModel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_can_list_published_upcoming_events(): void
    {
        EventModel::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'is_published' => true,
            'date' => Carbon::now()->addDays(10),
        ]);

        // Unpublished — should not appear
        EventModel::factory()->create([
            'user_id' => $this->user->id,
            'is_published' => false,
            'date' => Carbon::now()->addDays(10),
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/events');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_can_get_a_single_event(): void
    {
        $event = EventModel::factory()->create([
            'user_id' => $this->user->id,
            'is_published' => true,
            'date' => Carbon::now()->addDays(10),
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/events/{$event->id}");

        $response->assertStatus(200)
            ->assertJsonFragment(['id' => $event->id]);
    }

    public function test_returns_404_for_nonexistent_event(): void
    {
        $this->actingAs($this->user)
            ->getJson('/api/events/999')
            ->assertStatus(404);
    }

    public function test_can_create_event_with_valid_data(): void
    {
        $payload = [
            'name' => 'Laravel Conference',
            'description' => 'A great event',
            'location' => 'Paris',
            'date' => Carbon::now()->addDays(30)->toDateTimeString(),
            'capacity' => 100,
            'price_cents' => 2000,
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/events', $payload);

        $response->assertStatus(201)
            ->assertJsonFragment(['name' => 'Laravel Conference']);

        $this->assertDatabaseHas('events', ['name' => 'Laravel Conference']);
    }

    public function test_cannot_create_event_with_past_date(): void
    {
        $payload = [
            'name' => 'Past Event',
            'location' => 'Paris',
            'date' => Carbon::now()->subDay()->toDateTimeString(),
            'capacity' => 10,
            'price_cents' => 1000,
        ];

        $this->actingAs($this->user)
            ->postJson('/api/events', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    }

    public function test_can_delete_event(): void
    {
        $event = EventModel::factory()->create(['user_id' => $this->user->id]);

        $this->actingAs($this->user)
            ->deleteJson("/api/events/{$event->id}")
            ->assertStatus(204);

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }
}
