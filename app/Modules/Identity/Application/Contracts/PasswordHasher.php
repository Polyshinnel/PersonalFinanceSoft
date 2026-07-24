<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Contracts;

interface PasswordHasher
{
    public function make(string $plainPassword): string;
}
