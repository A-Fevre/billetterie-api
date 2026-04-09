<?php

namespace Tests\Unit\Pricing;

use App\Domain\Event\EventModel;
use App\Infrastructure\Pricing\EarlyBirdPricingStrategy;
use Carbon\Carbon;
use Tests\TestCase;

class EarlyBirdPricingStrategyTest extends TestCase
{
    private EarlyBirdPricingStrategy $strategy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->strategy = new EarlyBirdPricingStrategy;
    }

    public function test_should_apply_20_percent_discount_when_event_is_more_than_30_days_away(): void
    {
        // Arrange
        $event = new EventModel;
        $event->price_cents = 1000;
        $event->date = Carbon::now()->addDays(35);

        // Act
        $result = $this->strategy->calculate($event, quantity: 1);

        // Assert — 1000 * 0.80 = 800
        $this->assertSame(800, $result);
    }

    public function test_should_apply_discount_for_multiple_tickets(): void
    {
        // Arrange
        $event = new EventModel;
        $event->price_cents = 1000;
        $event->date = Carbon::now()->addDays(35);

        // Act
        $result = $this->strategy->calculate($event, quantity: 3);

        // Assert — 800 * 3 = 2400
        $this->assertSame(2400, $result);
    }

    public function test_should_return_full_price_when_event_is_less_than_30_days_away(): void
    {
        // Arrange
        $event = new EventModel;
        $event->price_cents = 1000;
        $event->date = Carbon::now()->addDays(10);

        // Act
        $result = $this->strategy->calculate($event, quantity: 1);

        // Assert — no discount
        $this->assertSame(1000, $result);
    }

    public function test_should_return_full_price_when_event_is_exactly_30_days_away(): void
    {
        // Arrange — exactly 30 days = not eligible (must be strictly MORE than 30)
        $event = new EventModel;
        $event->price_cents = 2000;
        $event->date = Carbon::now()->addDays(30);

        // Act
        $result = $this->strategy->calculate($event, quantity: 1);

        // Assert
        $this->assertSame(2000, $result);
    }
}
