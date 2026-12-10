<?php

declare(strict_types=1);

namespace App\Challenge\Domain\Exception;

final class ActionNotAllowedException extends ChallengeException
{
    /** Создаёт ошибку нарушения правила (чужое действие, свой челлендж и т. п.). */
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
