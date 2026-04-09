<?php

namespace Tests\Unit\Pricing;

use App\Domain\Event\EventModel;
use App\Infrastructure\Pricing\StandardPricingStrategy;
use Tests\TestCase;

class StandardPricingStrategyTest extends TestCase
{
    private StandardPricingStrategy $strategy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->strategy = new StandardPricingStrategy;
    }

    public function test_should_return_base_price_times_quantity(): void
    {
        // Arrange
        $event = new EventModel;
        $event->price_cents = 1000;

        // Act
        $result = $this->strategy->calculate($event, quantity: 2);

        // Assert
        $this->assertSame(2000, $result);
    }

    public function test_should_return_base_price_for_single_ticket(): void
    {
        // Arrange
        $event = new EventModel;
        $event->price_cents = 5000;

        // Act
        $result = $this->strategy->calculate($event, quantity: 1);

        // Assert
        $this->assertSame(5000, $result);
    }

    public function test_should_handle_free_event(): void
    {
        // Arrange
        $event = new EventModel;
        $event->price_cents = 0;

        // Act
        $result = $this->strategy->calculate($event, quantity: 3);

        // Assert
        $this->assertSame(0, $result);
    }
}
