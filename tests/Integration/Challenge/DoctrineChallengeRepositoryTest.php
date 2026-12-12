<?php

declare(strict_types=1);

namespace App\Tests\Integration\Challenge;

use App\Challenge\Domain\Challenge;
use App\Challenge\Domain\ChallengeId;
use App\Challenge\Domain\ChallengeRepository;
use App\Challenge\Domain\ChallengeStatus;
use App\Challenge\Domain\Exception\ChallengeNotFoundException;
use App\Shared\Domain\Points;
use App\Shared\Domain\UserId;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DoctrineChallengeRepositoryTest extends KernelTestCase
{
    private ChallengeRepository $repository;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $this->repository = $container->get(ChallengeRepository::class);
        $this->em = $container->get(EntityManagerInterface::class);
        $this->em->getConnection()->executeStatement('TRUNCATE TABLE challenges');
    }

    public function testSavedChallengeIsLoadedBack(): void
    {
        $now = new DateTimeImmutable('2026-01-01 12:00:00');
        $challenge = Challenge::create(
            new ChallengeId('c1'),
            new UserId('creator'),
            'Win a game',
            new Points(100),
            $now->modify('+1 day'),
            60,
            $now,
        );
        $challenge->reserve(new UserId('streamer'), $now);

        $this->repository->save($challenge);
        $this->em->clear();   // сбрасываем кэш Doctrine, чтобы читать именно из БД

        $loaded = $this->repository->get(new ChallengeId('c1'));

        self::assertSame(ChallengeStatus::Reserved, $loaded->status());
        self::assertSame(100, $loaded->reward()->amount);
        self::assertTrue($loaded->streamerId()?->equals(new UserId('streamer')));
    }

    public function testMissingChallengeThrows(): void
    {
        $this->expectException(ChallengeNotFoundException::class);

        $this->repository->get(new ChallengeId('missing'));
    }
}
