<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Commands\CreateUser;

use App\Modules\Identity\Application\Contracts\PasswordHasher;
use App\Modules\Identity\Domain\Entities\User;
use App\Modules\Identity\Domain\Exceptions\UserAlreadyExists;
use App\Modules\Identity\Domain\Repositories\UserRepository;
use App\Modules\Identity\Domain\ValueObjects\Email;
use InvalidArgumentException;

final readonly class CreateUserHandler
{
    public const int MIN_PASSWORD_LENGTH = 8;

    public function __construct(
        private UserRepository $users,
        private PasswordHasher $hasher,
    ) {}

    public function handle(CreateUserCommand $command): User
    {
        $email = new Email($command->email);
        $name = trim($command->name);

        if ($name === '' || mb_strlen($name) > 255) {
            throw new InvalidArgumentException('Имя обязательно и не длиннее 255 символов.');
        }

        if (mb_strlen($command->plainPassword) < self::MIN_PASSWORD_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'Пароль должен содержать минимум %d символов.',
                self::MIN_PASSWORD_LENGTH,
            ));
        }

        if ($this->users->existsByEmail($email)) {
            throw new UserAlreadyExists($email->value);
        }

        return $this->users->save(new User(
            id: null,
            name: $name,
            email: $email,
            passwordHash: $this->hasher->make($command->plainPassword),
        ));
    }
}
