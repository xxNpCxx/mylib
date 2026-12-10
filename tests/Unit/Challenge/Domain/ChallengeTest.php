<?php

declare(strict_types=1);

namespace App\Tests\Unit\Challenge\Domain;

use App\Challenge\Domain\Challenge;
use App\Challenge\Domain\ChallengeId;
use App\Challenge\Domain\ChallengeStatus;
use App\Challenge\Domain\Exception\ActionNotAllowedException;
use App\Challenge\Domain\Exception\DeadlineViolationException;
use App\Challenge\Domain\Exception\InvalidTransitionException;
use App\Shared\Domain\Points;
use App\Shared\Domain\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ChallengeTest extends TestCase
{
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-01-01 12:00:00');
    }

    /** Создаёт открытое испытание: срок 1 день, на выполнение 60 минут. */
    private function openChallenge(?UserId $target = null): Challenge
    {
        return Challenge::create(
            new ChallengeId('c1'),
            new UserId('creator'),
            'Win a game with a support hero',
            new Points(100),
            $this->now->modify('+1 day'),
            60,
            $this->now,
            $target,
        );
    }

    public function testNewChallengeIsOpen(): void
    {
        self::assertSame(ChallengeStatus::Open, $this->openChallenge()->status());
    }

    public function testStreamerCanReserve(): void
    {
        $challenge = $this->openChallenge();

        $challenge->reserve(new UserId('streamer'), $this->now);

        self::assertSame(ChallengeStatus::Reserved, $challenge->status());
        self::assertTrue($challenge->streamerId()?->equals(new UserId('streamer')));
    }

    public function testCannotReserveOwnChallenge(): void
    {
        $this->expectException(ActionNotAllowedException::class);

        $this->openChallenge()->reserve(new UserId('creator'), $this->now);
    }

    public function testCannotReserveTwice(): void
    {
        $challenge = $this->openChallenge();
        $challenge->reserve(new UserId('streamer'), $this->now);

        $this->expectException(InvalidTransitionException::class);

        $challenge->reserve(new UserId('other'), $this->now);
    }

    public function testDirectedChallengeCanBeReservedOnlyByTarget(): void
    {
        $challenge = $this->openChallenge(new UserId('chosen'));

        $this->expectException(ActionNotAllowedException::class);

        $challenge->reserve(new UserId('stranger'), $this->now);
    }

    public function testAutoApproveBeforeDeadlineIsRejected(): void
    {
        $challenge = $this->openChallenge();
        $challenge->reserve(new UserId('streamer'), $this->now);
        $challenge->submit(new UserId('streamer'), 'https://twitch.tv/v/1', $this->now);

        $this->expectException(DeadlineViolationException::class);

        $challenge->autoApprove($this->now->modify('+119 minutes'));
    }

    public function testAutoApproveAfterTwoHoursCompletes(): void
    {
        $challenge = $this->openChallenge();
        $challenge->reserve(new UserId('streamer'), $this->now);
        $challenge->submit(new UserId('streamer'), 'https://twitch.tv/v/1', $this->now);

        $challenge->autoApprove($this->now->modify('+2 hours'));

        self::assertSame(ChallengeStatus::Completed, $challenge->status());
    }

    public function testStrangerCantApprove(): void
    {
        $userWorker = new UserId('worker');
        $userStranger = new UserId('stranger');
        $challenge = $this->openChallenge();
        $challenge->reserve($userWorker, $this->now);
        $challenge->submit($userWorker, 'https://twitch.tv/v/1', $this->now);
        $this->expectException(ActionNotAllowedException::class);
        $challenge->approve($userWorker);
    }

    public function testAbandonReturnsChallengeToBoard(): void
    {
        $userWhoGetChallenge = new UserId('workerUser');
        $challenge = $this->openChallenge();
        $challenge->reserve($userWhoGetChallenge, $this->now);
        $challenge->abandon($userWhoGetChallenge);

        $this->assertSame(ChallengeStatus::Open, $challenge->status());
        $this->assertNull($challenge->streamerId());
    }

    public function testDisputeCantBeOpenedAfterDeadline(): void
    {
        $userStreamer = new UserId('streamerUser');
        $challenge = $this->openChallenge();
        $challenge->reserve($userStreamer, $this->now);
        $challenge->submit($userStreamer, 'https://twitch.tv/v/1', $this->now);
        $challenge->reject($challenge->creatorId(), $this->now);

        $this->expectException(DeadlineViolationException::class);
        $challenge->openDispute($userStreamer, $challenge->disputeDeadline());
    }

    public function testDisputeCanBeOpenedBeforeDeadline(): void
    {
        $userStreamer = new UserId('streamerUser');
        $challenge = $this->openChallenge();
        $challenge->reserve($userStreamer, $this->now);
        $challenge->submit($userStreamer, 'https://twitch.tv/v/1', $this->now);
        $challenge->reject($challenge->creatorId(), $this->now);
        $challenge->openDispute($userStreamer, $challenge->disputeDeadline()->modify('-1 minute'));

        $this->assertEquals(ChallengeStatus::Disputed, $challenge->status());
    }
}
