<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Entities;

use App\Modules\Identity\Domain\ValueObjects\Email;
use InvalidArgumentException;

final readonly class User
{
    public function __construct(
        public ?int $id,
        public string $name,
        public Email $email,
        public string $passwordHash,
    ) {
        if (trim($name) === '' || mb_strlen(trim($name)) > 255) {
            throw new InvalidArgumentException('Имя обязательно и не длиннее 255 символов.');
        }
    }
}
