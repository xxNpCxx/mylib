<?php

declare(strict_types=1);

namespace App\Challenge\Domain;

enum ChallengeStatus: string
{
    case Open = 'open';
    case Reserved = 'reserved';
    case PendingReview = 'pending_review';
    case Rejected = 'rejected';
    case Disputed = 'disputed';
    case Completed = 'completed';
    case Failed = 'failed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::Reserved, self::Expired, self::Cancelled],
            self::Reserved => [self::PendingReview, self::Open, self::Failed],
            self::PendingReview => [self::Completed, self::Rejected],
            self::Rejected => [self::Disputed, self::Failed],
            self::Disputed => [self::Completed, self::Failed],
            self::Completed, self::Failed, self::Expired, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return \in_array($next, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return [] === $this->allowedTransitions();
    }
}
