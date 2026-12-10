<?php

declare(strict_types=1);

namespace App\Challenge\Domain\Exception;

use App\Challenge\Domain\ChallengeStatus;

final class InvalidTransitionException extends ChallengeException
{
    /** Создаёт ошибку недопустимого перехода между статусами. */
    public static function between(ChallengeStatus $from, ChallengeStatus $to): self
    {
        return new self(\sprintf('Cannot move challenge from "%s" to "%s".', $from->value, $to->value));
    }
}
