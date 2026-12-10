<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine\Type;

use App\Shared\Domain\UserId;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use InvalidArgumentException;

final class UserIdType extends Type
{
    /** Возвращает SQL-тип колонки: строка. */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL($column);
    }

    /** Превращает значение из БД в UserId. */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?UserId
    {
        return null === $value ? null : new UserId((string) $value);
    }

    /** Превращает UserId в строку для записи в БД. */
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }
        if (!$value instanceof UserId) {
            throw new InvalidArgumentException(\sprintf('Expected %s, got %s.', UserId::class, get_debug_type($value)));
        }

        return $value->value;
    }
}
