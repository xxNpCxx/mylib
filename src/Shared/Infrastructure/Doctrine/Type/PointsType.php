<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine\Type;

use App\Shared\Domain\Points;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\IntegerType;

final class PointsType extends IntegerType
{
    /** Превращает значение из БД в Points. */
    public function convertToPHPValue(mixed $amount, AbstractPlatform $platform): ?Points
    {
        return null === $amount ? null : new Points((int) $amount);
    }

    /** Превращает Points в int для записи в БД. */
    public function convertToDatabaseValue(mixed $amount, AbstractPlatform $platform): ?int
    {
        return $amount instanceof Points ? $amount->amount : null;
    }
}
