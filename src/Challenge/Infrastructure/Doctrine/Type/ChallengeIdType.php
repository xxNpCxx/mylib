<?php

declare(strict_types=1);

namespace App\Challenge\Infrastructure\Doctrine\Type;

use App\Challenge\Domain\ChallengeId;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use InvalidArgumentException;

final class ChallengeIdType extends Type
{
    /** Возвращает SQL-тип колонки: строка. */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL($column);
    }

    /** Превращает значение из БД в ChallengeId. */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?ChallengeId
    {
        return null === $value ? null : new ChallengeId((string) $value);
    }

    /** Превращает ChallengeId в строку для записи в БД. */
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }
        if (!$value instanceof ChallengeId) {
            throw new InvalidArgumentException(\sprintf('Expected %s, got %s.', ChallengeId::class, get_debug_type($value)));
        }

        return $value->value;
    }
}
