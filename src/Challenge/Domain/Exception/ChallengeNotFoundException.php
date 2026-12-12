<?php

declare(strict_types=1);

namespace App\Challenge\Domain\Exception;

use App\Challenge\Domain\ChallengeId;

class ChallengeNotFoundException extends ChallengeException
{
    /** Создаёт ошибку «испытание с таким идентификатором не найдено». */
    public static function forId(ChallengeId $id): self
    {
        return new self(\sprintf('Challenge "%s" not found.', $id->value));
    }
}
