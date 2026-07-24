<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Exceptions;

use DomainException;

final class UserNotFound extends DomainException
{
    public function __construct(int $id)
    {
        parent::__construct("Пользователь #{$id} не найден.");
    }
}
