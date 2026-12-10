<?php

declare(strict_types=1);

namespace App\Tests\Unit\Challenge\Domain;

use App\Challenge\Domain\ChallengeStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ChallengeStatusTest extends TestCase
{
    #[DataProvider('allowedTransitions')]
    public function testAllowedTransition(ChallengeStatus $from, ChallengeStatus $to): void
    {
        self::assertTrue($from->canTransitionTo($to));
    }

    #[DataProvider('forbiddenTransitions')]
    public function testForbiddenTransition(ChallengeStatus $from, ChallengeStatus $to): void
    {
        self::assertFalse($from->canTransitionTo($to));
    }

    #[DataProvider('finalStatuses')]
    public function testFinalStatusesHaveNoTransitions(ChallengeStatus $status): void
    {
        self::assertTrue($status->isFinal());
        self::assertSame([], $status->allowedTransitions());
    }

    public function testNonFinalStatusesHaveTransitions(): void
    {
        self::assertFalse(ChallengeStatus::Open->isFinal());
        self::assertFalse(ChallengeStatus::Disputed->isFinal());
    }

    /**
     * @return iterable<string, array{ChallengeStatus, ChallengeStatus}>
     */
    public static function allowedTransitions(): iterable
    {
        yield 'open to reserved' => [ChallengeStatus::Open, ChallengeStatus::Reserved];
        yield 'open to expired' => [ChallengeStatus::Open, ChallengeStatus::Expired];
        yield 'open to cancelled' => [ChallengeStatus::Open, ChallengeStatus::Cancelled];
        yield 'reserved to pending review' => [ChallengeStatus::Reserved, ChallengeStatus::PendingReview];
        yield 'reserved back to open' => [ChallengeStatus::Reserved, ChallengeStatus::Open];
        yield 'reserved to failed' => [ChallengeStatus::Reserved, ChallengeStatus::Failed];
        yield 'pending review to completed' => [ChallengeStatus::PendingReview, ChallengeStatus::Completed];
        yield 'pending review to rejected' => [ChallengeStatus::PendingReview, ChallengeStatus::Rejected];
        yield 'rejected to disputed' => [ChallengeStatus::Rejected, ChallengeStatus::Disputed];
        yield 'rejected to failed' => [ChallengeStatus::Rejected, ChallengeStatus::Failed];
        yield 'disputed to completed' => [ChallengeStatus::Disputed, ChallengeStatus::Completed];
        yield 'disputed to failed' => [ChallengeStatus::Disputed, ChallengeStatus::Failed];
    }

    /**
     * @return iterable<string, array{ChallengeStatus, ChallengeStatus}>
     */
    public static function forbiddenTransitions(): iterable
    {
        yield 'open cannot skip to completed' => [ChallengeStatus::Open, ChallengeStatus::Completed];
        yield 'reserved cannot be cancelled' => [ChallengeStatus::Reserved, ChallengeStatus::Cancelled];
        yield 'pending review cannot fail directly' => [ChallengeStatus::PendingReview, ChallengeStatus::Failed];
        yield 'completed cannot be reopened' => [ChallengeStatus::Completed, ChallengeStatus::Open];
        yield 'failed cannot be completed' => [ChallengeStatus::Failed, ChallengeStatus::Completed];
        yield 'status cannot transition to itself' => [ChallengeStatus::Open, ChallengeStatus::Open];
    }

    /**
     * @return iterable<string, array{ChallengeStatus}>
     */
    public static function finalStatuses(): iterable
    {
        yield 'completed' => [ChallengeStatus::Completed];
        yield 'failed' => [ChallengeStatus::Failed];
        yield 'expired' => [ChallengeStatus::Expired];
        yield 'cancelled' => [ChallengeStatus::Cancelled];
    }
}
