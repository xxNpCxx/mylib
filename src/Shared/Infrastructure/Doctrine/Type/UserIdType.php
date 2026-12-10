<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine\Type;

use App\Shared\Domain\UserId;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\StringType;

final class UserIdType extends StringType
{
    /** Превращает значение из БД в UserId. */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?UserId
    {
        return null === $value ? null : new UserId((string) $value);
    }

    /** Превращает UserId в строку для записи в БД. */
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return $value instanceof UserId ? $value->value : null;
    }
}
