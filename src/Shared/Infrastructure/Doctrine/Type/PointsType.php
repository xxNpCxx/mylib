<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine\Type;

use App\Shared\Domain\Points;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use InvalidArgumentException;

final class PointsType extends Type
{
    /** Возвращает SQL-тип колонки: обычное целое число. */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getIntegerTypeDeclarationSQL($column);
    }

    /** Превращает значение из БД в Points. */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?Points
    {
        return null === $value ? null : new Points((int) $value);
    }

    /** Превращает Points в int для записи в БД. */
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?int
    {
        if (null === $value) {
            return null;
        }
        if (!$value instanceof Points) {
            throw new InvalidArgumentException(\sprintf('Expected %s, got %s.', Points::class, get_debug_type($value)));
        }

        return $value->amount;
    }
}
