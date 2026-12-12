<?php

declare(strict_types=1);

namespace App\Challenge\Infrastructure\Doctrine;

use App\Challenge\Domain\Challenge;
use App\Challenge\Domain\ChallengeId;
use App\Challenge\Domain\ChallengeRepository;
use App\Challenge\Domain\Exception\ChallengeNotFoundException;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineChallengeRepository implements ChallengeRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /** Загружает испытание по идентификатору. */
    public function get(ChallengeId $id): Challenge
    {
        $challenge = $this->em->find(Challenge::class, $id);

        return $challenge ?? throw ChallengeNotFoundException::forId($id);
    }

    /** Помечает испытание к сохранению и записывает изменения в БД. */
    public function save(Challenge $challenge): void
    {
        $this->em->persist($challenge);
        $this->em->flush();
    }
}
