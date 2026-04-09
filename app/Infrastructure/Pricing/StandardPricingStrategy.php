<?php

namespace App\Infrastructure\Pricing;

use App\Domain\Event\EventModel;
use App\Domain\Pricing\PricingStrategyInterface;

class StandardPricingStrategy implements PricingStrategyInterface
{
    public function calculate(EventModel $event, int $quantity): int
    {
        return $event->price_cents * $quantity;
    }
}
