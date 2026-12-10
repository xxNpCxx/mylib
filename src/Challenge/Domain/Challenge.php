<?php

declare(strict_types=1);

namespace App\Challenge\Domain;

use App\Challenge\Domain\Exception\ActionNotAllowedException;
use App\Challenge\Domain\Exception\DeadlineViolationException;
use App\Challenge\Domain\Exception\InvalidTransitionException;
use App\Shared\Domain\ChallengeId;
use App\Shared\Domain\Points;
use App\Shared\Domain\UserId;
use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;

final class Challenge
{
    private const REVIEW_WINDOW = 'PT2H';
    private const DISPUTE_WINDOW = 'PT6H';

    private ChallengeStatus $status = ChallengeStatus::Open;
    private ?UserId $streamerId = null;
    private ?string $streamUrl = null;
    private ?DateTimeImmutable $executionDeadline = null;
    private ?DateTimeImmutable $reviewDeadline = null;
    private ?DateTimeImmutable $disputeDeadline = null;

    private function __construct(
        private readonly ChallengeId $id,
        private readonly UserId $creatorId,
        private readonly string $conditions,
        private readonly Points $reward,
        private readonly DateTimeImmutable $expiresAt,
        private readonly int $executionMinutes,
        private readonly ?UserId $targetStreamerId,
    ) {
    }

    /** Создаёт открытое испытание; targetStreamerId задаёт направленное. */
    public static function create(
        ChallengeId $id,
        UserId $creatorId,
        string $conditions,
        Points $reward,
        DateTimeImmutable $expiresAt,
        int $executionMinutes,
        DateTimeImmutable $now,
        ?UserId $targetStreamerId = null,
    ): self {
        if ('' === trim($conditions)) {
            throw new InvalidArgumentException('Conditions cannot be empty.');
        }
        if ($reward->isZero()) {
            throw new InvalidArgumentException('Reward must be positive.');
        }
        if ($expiresAt <= $now) {
            throw new InvalidArgumentException('Expiration must be in the future.');
        }
        if ($executionMinutes <= 0) {
            throw new InvalidArgumentException('Execution time must be positive.');
        }

        return new self($id, $creatorId, $conditions, $reward, $expiresAt, $executionMinutes, $targetStreamerId);
    }

    /** Стример бронирует испытание и получает время на выполнение. */
    public function reserve(UserId $streamerId, DateTimeImmutable $now): void
    {
        $this->assertCanMoveTo(ChallengeStatus::Reserved);

        if ($now >= $this->expiresAt) {
            throw ActionNotAllowedException::because('Challenge has expired.');
        }
        if ($streamerId->equals($this->creatorId)) {
            throw ActionNotAllowedException::because('Cannot reserve your own challenge.');
        }
        if (null !== $this->targetStreamerId && !$streamerId->equals($this->targetStreamerId)) {
            throw ActionNotAllowedException::because('Challenge is reserved for another streamer.');
        }

        $this->status = ChallengeStatus::Reserved;
        $this->streamerId = $streamerId;
        $this->executionDeadline = $now->modify(\sprintf('+%d minutes', $this->executionMinutes));
    }

    /** Исполнитель отказывается от брони, испытание возвращается на доску. */
    public function abandon(UserId $by): void
    {
        $this->assertCanMoveTo(ChallengeStatus::Open);
        $this->assertIsStreamer($by);

        $this->status = ChallengeStatus::Open;
        $this->streamerId = null;
        $this->executionDeadline = null;
    }

    /** Исполнитель подаёт «выполнено» со ссылкой на стрим. */
    public function submit(UserId $by, string $streamUrl, DateTimeImmutable $now): void
    {
        $this->assertCanMoveTo(ChallengeStatus::PendingReview);
        $this->assertIsStreamer($by);

        if (null !== $this->executionDeadline && $now >= $this->executionDeadline) {
            throw DeadlineViolationException::because('Execution time is over.');
        }
        if (!self::isValidUrl($streamUrl)) {
            throw new InvalidArgumentException('Stream URL must be a valid http(s) link.');
        }

        $this->status = ChallengeStatus::PendingReview;
        $this->streamUrl = $streamUrl;
        $this->reviewDeadline = $now->add(new DateInterval(self::REVIEW_WINDOW));
    }

    /** Создатель подтверждает выполнение. */
    public function approve(UserId $by): void
    {
        $this->assertCanMoveTo(ChallengeStatus::Completed);
        $this->assertIsCreator($by);

        $this->status = ChallengeStatus::Completed;
    }

    /** Таймер: молчание создателя считается подтверждением. */
    public function autoApprove(DateTimeImmutable $now): void
    {
        $this->assertCanMoveTo(ChallengeStatus::Completed);

        if (null === $this->reviewDeadline || $now < $this->reviewDeadline) {
            throw DeadlineViolationException::because('Review window is still open.');
        }

        $this->status = ChallengeStatus::Completed;
    }

    /** Создатель отклоняет выполнение, у исполнителя открывается окно на спор. */
    public function reject(UserId $by, DateTimeImmutable $now): void
    {
        $this->assertCanMoveTo(ChallengeStatus::Rejected);
        $this->assertIsCreator($by);

        if (null !== $this->reviewDeadline && $now >= $this->reviewDeadline) {
            throw DeadlineViolationException::because('Review window is closed.');
        }

        $this->status = ChallengeStatus::Rejected;
        $this->disputeDeadline = $now->add(new DateInterval(self::DISPUTE_WINDOW));
    }

    /** Исполнитель открывает спор в пределах окна. */
    public function openDispute(UserId $by, DateTimeImmutable $now): void
    {
        $this->assertCanMoveTo(ChallengeStatus::Disputed);
        $this->assertIsStreamer($by);

        if (null !== $this->disputeDeadline && $now >= $this->disputeDeadline) {
            throw DeadlineViolationException::because('Dispute window is closed.');
        }

        $this->status = ChallengeStatus::Disputed;
        // TODO нужно уведомлять об этом событии участников спора
        // TODO еще нужны условия по времени диспута
    }

    /** Таймер: окно спора истекло без спора, испытание считается проваленным. */
    public function closeDisputeWindow(DateTimeImmutable $now): void
    {
        $this->assertCanMoveTo(ChallengeStatus::Failed);

        if (null === $this->disputeDeadline || $now < $this->disputeDeadline) {
            throw DeadlineViolationException::because('Dispute window is still open.');
        }

        $this->status = ChallengeStatus::Failed;
    }

    /** Модератор решил спор в пользу исполнителя. */
    public function resolveDisputeForStreamer(): void
    {
        $this->assertCanMoveTo(ChallengeStatus::Completed);

        $this->status = ChallengeStatus::Completed;
    }

    /** Модератор решил спор в пользу создателя. */
    public function resolveDisputeForCreator(): void
    {
        $this->assertCanMoveTo(ChallengeStatus::Failed);

        $this->status = ChallengeStatus::Failed;
    }

    /** Таймер: время на выполнение истекло. */
    public function failByTimeout(DateTimeImmutable $now): void
    {
        $this->assertCanMoveTo(ChallengeStatus::Failed);

        if (ChallengeStatus::Reserved !== $this->status) {
            throw InvalidTransitionException::between($this->status, ChallengeStatus::Failed);
        }
        if (null === $this->executionDeadline || $now < $this->executionDeadline) {
            throw DeadlineViolationException::because('Execution time is not over yet.');
        }

        $this->status = ChallengeStatus::Failed;
    }

    /** Таймер: срок действия истёк, испытание никто не взял. */
    public function expire(DateTimeImmutable $now): void
    {
        $this->assertCanMoveTo(ChallengeStatus::Expired);

        if ($now < $this->expiresAt) {
            throw DeadlineViolationException::because('Challenge has not expired yet.');
        }

        $this->status = ChallengeStatus::Expired;
    }

    /** Создатель отменяет испытание, пока его никто не взял. */
    public function cancel(UserId $by): void
    {
        $this->assertCanMoveTo(ChallengeStatus::Cancelled);
        $this->assertIsCreator($by);

        $this->status = ChallengeStatus::Cancelled;
    }

    /** Возвращает идентификатор испытания. */
    public function id(): ChallengeId
    {
        return $this->id;
    }

    /** Возвращает текущий статус. */
    public function status(): ChallengeStatus
    {
        return $this->status;
    }

    /** Возвращает награду. */
    public function reward(): Points
    {
        return $this->reward;
    }

    /** Возвращает исполнителя или null, если испытание никто не взял. */
    public function streamerId(): ?UserId
    {
        return $this->streamerId;
    }

    /** Возвращает текст условий испытания. */
    public function conditions(): string
    {
        return $this->conditions;
    }

    /** Возвращает ссылку на стрим или null, если исполнитель ещё не сдал работу. */
    public function streamUrl(): ?string
    {
        return $this->streamUrl;
    }

    /** Возвращает создателя */
    public function creatorId(): UserId
    {
        return $this->creatorId;
    }

    /** Возвращает дедлайн по диспуту */
    public function disputeDeadline(): DateTimeImmutable
    {
        return $this->disputeDeadline;
    }

    /** Проверяет допустимость перехода по таблице статусов. */
    private function assertCanMoveTo(ChallengeStatus $next): void
    {
        if (!$this->status->canTransitionTo($next)) {
            throw InvalidTransitionException::between($this->status, $next);
        }
    }

    /** Разрешает действие только создателю. */
    private function assertIsCreator(UserId $by): void
    {
        if (!$by->equals($this->creatorId)) {
            throw ActionNotAllowedException::because('Only the creator can do this.');
        }
    }

    /** Разрешает действие только текущему исполнителю. */
    private function assertIsStreamer(UserId $by): void
    {
        if (null === $this->streamerId || !$by->equals($this->streamerId)) {
            throw ActionNotAllowedException::because('Only the assigned streamer can do this.');
        }
    }

    /** Проверяет, что строка является http(s)-ссылкой. */
    private static function isValidUrl(string $url): bool
    {
        // TODO Валидация URL на конкретныз платформах а не просто URL HTTP
        return false !== filter_var($url, \FILTER_VALIDATE_URL)
            && 1 === preg_match('#^https?://#i', $url);
    }
}
