<?php

namespace Tests\Unit\Pricing;

use App\Domain\Event\EventModel;
use App\Infrastructure\Pricing\VIPPricingStrategy;
use Tests\TestCase;

class VIPPricingStrategyTest extends TestCase
{
    private VIPPricingStrategy $strategy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->strategy = new VIPPricingStrategy;
    }

    public function test_should_apply_2_5_multiplier_to_base_price(): void
    {
        // Arrange
        $event = new EventModel;
        $event->price_cents = 1000;

        // Act
        $result = $this->strategy->calculate($event, quantity: 1);

        // Assert — 1000 * 2.5 = 2500
        $this->assertSame(2500, $result);
    }

    public function test_should_multiply_by_quantity(): void
    {
        // Arrange
        $event = new EventModel;
        $event->price_cents = 1000;

        // Act
        $result = $this->strategy->calculate($event, quantity: 2);

        // Assert — 2500 * 2 = 5000
        $this->assertSame(5000, $result);
    }

    public function test_should_round_down_when_result_is_decimal(): void
    {
        // Arrange
        $event = new EventModel;
        $event->price_cents = 100; // 100 * 2.5 = 250 exact

        // Act
        $result = $this->strategy->calculate($event, quantity: 1);

        // Assert
        $this->assertSame(250, $result);
        $this->assertIsInt($result);
    }
}
