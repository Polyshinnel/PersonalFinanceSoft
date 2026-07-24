<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Commands\DeleteUser;

use App\Modules\Identity\Domain\Exceptions\UserNotFound;
use App\Modules\Identity\Domain\Repositories\UserRepository;

final readonly class DeleteUserHandler
{
    public function __construct(private UserRepository $users) {}

    public function handle(DeleteUserCommand $command): void
    {
        if ($this->users->find($command->id) === null) {
            throw new UserNotFound($command->id);
        }

        $this->users->delete($command->id);
    }
}
