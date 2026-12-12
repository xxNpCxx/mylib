<?php

declare(strict_types=1);

namespace App\Challenge\Domain;

use InvalidArgumentException;
use Stringable;

final readonly class ChallengeId implements Stringable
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

    /** Возвращает строковое представление (нужно Doctrine для identity map). */
    public function __toString(): string
    {
        return $this->value;
    }
}
