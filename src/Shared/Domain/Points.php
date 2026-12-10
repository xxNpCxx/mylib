<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use InvalidArgumentException;

final readonly class Points
{
    public function __construct(public int $amount)
    {
        if ($amount < 0) {
            throw new InvalidArgumentException('Points cannot be negative.');
        }
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function add(self $other): self
    {
        return new self($this->amount + $other->amount);
    }

    public function subtract(self $other): self
    {
        return new self($this->amount - $other->amount);
    }

    /** Percent of the amount, rounded down. */
    public function percent(int $percent): self
    {
        return new self(intdiv($this->amount * $percent, 100));
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount;
    }

    public function isZero(): bool
    {
        return 0 === $this->amount;
    }
}
