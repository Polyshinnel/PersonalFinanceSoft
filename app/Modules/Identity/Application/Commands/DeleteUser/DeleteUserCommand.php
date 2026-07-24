<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Commands\DeleteUser;

final readonly class DeleteUserCommand
{
    public function __construct(public int $id) {}
}
