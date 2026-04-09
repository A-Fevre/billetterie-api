<?php

namespace App\Infrastructure\Pricing;

use App\Domain\Event\EventModel;
use App\Domain\Pricing\PricingStrategyInterface;

class EarlyBirdPricingStrategy implements PricingStrategyInterface
{
    private const DISCOUNT_RATE      = 0.80;
    private const DAYS_BEFORE_EVENT  = 30;

    public function calculate(EventModel $event, int $quantity): int
    {
        if (! $this->isEligible($event)) {
            return $event->price_cents * $quantity;
        }

        return (int) round($event->price_cents * self::DISCOUNT_RATE) * $quantity;
    }

    private function isEligible(EventModel $event): bool
    {
        return $event->date->diffInDays(now()) >= self::DAYS_BEFORE_EVENT;
    }
}
