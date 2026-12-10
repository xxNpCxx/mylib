<?php

declare(strict_types=1);

namespace App\Challenge\Domain\Exception;

final class DeadlineViolationException extends ChallengeException
{
    /** Создаёт ошибку нарушения срока (рано сработал таймер или время вышло). */
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
