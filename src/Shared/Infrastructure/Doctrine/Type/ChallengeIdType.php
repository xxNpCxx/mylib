<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine\Type;

use App\Shared\Domain\ChallengeId;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\StringType;

final class ChallengeIdType extends StringType
{
    /** Превращает значение из БД в UserId. */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?ChallengeId
    {
        return null === $value ? null : new ChallengeId((string) $value);
    }

    /** Превращает UserId в строку для записи в БД. */
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return $value instanceof ChallengeId ? $value->value : null;
    }
}
