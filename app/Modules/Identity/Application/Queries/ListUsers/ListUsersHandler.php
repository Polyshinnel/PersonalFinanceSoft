<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Queries\ListUsers;

use App\Modules\Identity\Domain\ReadModels\UserData;
use App\Modules\Identity\Domain\Repositories\UserRepository;

final readonly class ListUsersHandler
{
    public function __construct(private UserRepository $users) {}

    /** @return list<UserData> */
    public function handle(ListUsersQuery $query): array
    {
        return $this->users->list();
    }
}
