<?php

declare(strict_types=1);

namespace App\Challenge\Application;

use DateTimeImmutable;

final readonly class CreateChallengeCommand
{
    public function __construct(
        public string $creatorId,
        public string $conditions,
        public int $reward,
        public DateTimeImmutable $expiresAt,
        public int $executionMinutes,
        public ?string $targetStreamerId,
    ) {
    }
}
