<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Repositories;

use App\Modules\Identity\Domain\Entities\User;
use App\Modules\Identity\Domain\ReadModels\UserData;
use App\Modules\Identity\Domain\ValueObjects\Email;

interface UserRepository
{
    public function existsByEmail(Email $email): bool;

    /** Returns a user with an assigned ID. */
    public function save(User $user): User;

    /** @return list<UserData> */
    public function list(): array;
}
