<?php

namespace App\Domain\Pricing;

use App\Domain\Event\EventModel;

interface PricingStrategyInterface
{
    public function calculate(EventModel $event, int $quantity): int;
}
