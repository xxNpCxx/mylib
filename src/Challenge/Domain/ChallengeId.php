<?php

declare(strict_types=1);

namespace App\Challenge\Domain;

use InvalidArgumentException;

final readonly class ChallengeId
{
    public function __construct(public string $value)
    {
        if ('' === trim($value)) {
            throw new InvalidArgumentException('ChallengeId cannot be empty.');
        }
    }

    /** Сравнивает идентификаторы по значению. */
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
