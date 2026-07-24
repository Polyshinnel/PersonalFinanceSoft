<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Repositories;

use App\Modules\Identity\Domain\Entities\User;
use App\Modules\Identity\Domain\ReadModels\UserData;
use App\Modules\Identity\Domain\ValueObjects\Email;

interface UserRepository
{
    public function existsByEmail(Email $email, ?int $exceptId = null): bool;

    /** Returns a user with an assigned ID. */
    public function save(User $user): User;

    public function find(int $id): ?User;

    public function update(User $user): User;

    public function delete(int $id): void;

    /** @return list<UserData> */
    public function list(): array;
}
