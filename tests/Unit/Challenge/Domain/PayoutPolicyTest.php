<?php

declare(strict_types=1);

namespace App\Tests\Unit\Challenge\Domain;

use App\Challenge\Domain\PayoutPolicy;
use App\Shared\Domain\Points;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PayoutPolicyTest extends TestCase
{
    #[DataProvider('rewards')]
    public function testSplit(int $reward, int $expectedRake, int $expectedPayout, int $expectedDeposit): void
    {
        $policy = new PayoutPolicy(rakePercent: 10, depositPercent: 10);
        $points = new Points($reward);

        self::assertSame($expectedRake, $policy->rake($points)->amount);
        self::assertSame($expectedPayout, $policy->streamerPayout($points)->amount);
        self::assertSame($expectedDeposit, $policy->deposit($points)->amount);
    }

    #[DataProvider('rewardAmounts')]
    public function testPayoutPlusRakeEqualsReward(int $reward): void
    {
        $policy = new PayoutPolicy(rakePercent: 10, depositPercent: 10);
        $points = new Points($reward);

        $sum = $policy->streamerPayout($points)->add($policy->rake($points));

        self::assertTrue($sum->equals($points));
    }

    public function testZeroPercentMeansNoRake(): void
    {
        $policy = new PayoutPolicy(rakePercent: 0, depositPercent: 0);

        self::assertTrue($policy->rake(new Points(100))->isZero());
        self::assertSame(100, $policy->streamerPayout(new Points(100))->amount);
    }

    #[DataProvider('invalidPercents')]
    public function testRejectsInvalidPercent(int $rake, int $deposit): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PayoutPolicy($rake, $deposit);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function rewardAmounts(): iterable
    {
        foreach ([0, 1, 9, 15, 99, 100, 101, 9999, 10000] as $reward) {
            yield "reward $reward" => [$reward];
        }
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function invalidPercents(): iterable
    {
        yield 'negative rake' => [-1, 10];
        yield 'rake over 100' => [101, 10];
        yield 'negative deposit' => [10, -1];
        yield 'deposit over 100' => [10, 101];
    }

    /**
     * Cases: reward, expected rake, expected streamer payout, expected deposit.
     *
     * @return iterable<string, array{int, int, int, int}>
     */
    public static function rewards(): iterable
    {
        yield 'round amount' => [100, 10, 90, 10];
        yield 'not divisible by ten' => [99, 9, 90, 9];
        yield 'rounding goes to streamer' => [15, 1, 14, 1];
        yield 'tiny reward has no rake' => [1, 0, 1, 0];
        yield 'zero reward' => [0, 0, 0, 0];
    }
}
