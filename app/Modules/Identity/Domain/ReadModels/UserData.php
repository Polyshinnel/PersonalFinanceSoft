<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\ReadModels;

final readonly class UserData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $createdAt,
    ) {}
}
