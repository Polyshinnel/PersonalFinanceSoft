<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Exceptions;

use DomainException;
use Throwable;

final class UserAlreadyExists extends DomainException
{
    public function __construct(string $email, ?Throwable $previous = null)
    {
        parent::__construct("Пользователь с email {$email} уже существует.", previous: $previous);
    }
}
