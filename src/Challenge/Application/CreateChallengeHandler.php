<?php

declare(strict_types=1);

namespace App\Challenge\Application;

use App\Challenge\Domain\Challenge;
use App\Challenge\Domain\ChallengeId;
use App\Challenge\Domain\ChallengeRepository;
use App\Shared\Domain\Points;
use App\Shared\Domain\UserId;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

final readonly class CreateChallengeHandler
{
    public function __construct(
        private ChallengeRepository $challenges,
        private ClockInterface $clock,
    ) {
    }

    /** Создаёт испытание и возвращает его идентификатор. */
    public function __invoke(CreateChallengeCommand $command): ChallengeId
    {
        // TODO(Wallet): здесь же заморозить награду в эскроу одной транзакцией с сохранением.
        $challenge = Challenge::create(
            new ChallengeId(Uuid::v7()->toRfc4122()),
            new UserId($command->creatorId),
            $command->conditions,
            new Points($command->reward),
            $command->expiresAt,
            $command->executionMinutes,
            $this->clock->now(),
            null === $command->targetStreamerId ? null : new UserId($command->targetStreamerId),
        );

        $this->challenges->save($challenge);

        return $challenge->id();
    }
}
