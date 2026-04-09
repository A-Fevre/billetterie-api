<?php

namespace App\Infrastructure\Pricing;

use App\Domain\Event\EventModel;
use App\Domain\Pricing\PricingStrategyInterface;

class VIPPricingStrategy implements PricingStrategyInterface
{
    private const MULTIPLIER = 2.5;

    public function calculate(EventModel $event, int $quantity): int
    {
        return (int) round($event->price_cents * self::MULTIPLIER) * $quantity;
    }
}
