<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Http\Controllers;

use App\Modules\Identity\Application\Queries\ListUsers\ListUsersHandler;
use App\Modules\Identity\Application\Queries\ListUsers\ListUsersQuery;
use App\Modules\Identity\Domain\ReadModels\UserData;

final readonly class UserController
{
    public function __construct(private ListUsersHandler $handler) {}

    public function __invoke(): array
    {
        $users = array_map(
            static fn (UserData $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'createdAt' => $user->createdAt,
            ],
            $this->handler->handle(new ListUsersQuery),
        );

        return ['data' => $users];
    }
}
