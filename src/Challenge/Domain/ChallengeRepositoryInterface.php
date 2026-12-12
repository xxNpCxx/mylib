<?php

declare(strict_types=1);

namespace App\Challenge\Domain;

interface ChallengeRepositoryInterface
{
    /** Возвращает испытание или бросает ChallengeNotFoundException. */
    public function get(ChallengeId $id): Challenge;

    /** Сохраняет новое или изменённое испытание. */
    public function save(Challenge $challenge): void;
}
