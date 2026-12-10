<?php

declare(strict_types=1);

namespace App\Challenge\Domain;

use App\Shared\Domain\Points;
use InvalidArgumentException;

final readonly class PayoutPolicy
{
    public function __construct(
        private int $rakePercent,
        private int $depositPercent,
    ) {
        foreach ([$rakePercent, $depositPercent] as $percent) {
            if ($percent < 0 || $percent > 100) {
                throw new InvalidArgumentException('Percent must be between 0 and 100.');
            }
        }
    }

    /** Platform commission, rounded down. */
    public function rake(Points $reward): Points
    {
        return $reward->percent($this->rakePercent);
    }

    /** Streamer gets everything except rake, so rounding remainder goes to the streamer. */
    public function streamerPayout(Points $reward): Points
    {
        return $reward->subtract($this->rake($reward));
    }

    /** Deposit the streamer must put up when reserving. */
    public function deposit(Points $reward): Points
    {
        return $reward->percent($this->depositPercent);
    }
}
