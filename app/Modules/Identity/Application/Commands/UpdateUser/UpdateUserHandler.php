<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Commands\UpdateUser;

use App\Modules\Identity\Application\Commands\CreateUser\CreateUserHandler;
use App\Modules\Identity\Application\Contracts\PasswordHasher;
use App\Modules\Identity\Domain\Entities\User;
use App\Modules\Identity\Domain\Exceptions\UserAlreadyExists;
use App\Modules\Identity\Domain\Exceptions\UserNotFound;
use App\Modules\Identity\Domain\Repositories\UserRepository;
use App\Modules\Identity\Domain\ValueObjects\Email;
use InvalidArgumentException;

final readonly class UpdateUserHandler
{
    public function __construct(private UserRepository $users, private PasswordHasher $hasher) {}

    public function handle(UpdateUserCommand $command): User
    {
        $existing = $this->users->find($command->id) ?? throw new UserNotFound($command->id);
        $name = trim($command->name);

        if ($name === '' || mb_strlen($name) > 255) {
            throw new InvalidArgumentException('Имя обязательно и не длиннее 255 символов.');
        }

        $email = new Email($command->email);
        if ($this->users->existsByEmail($email, $command->id)) {
            throw new UserAlreadyExists($email->value);
        }

        if ($command->plainPassword !== null && mb_strlen($command->plainPassword) < CreateUserHandler::MIN_PASSWORD_LENGTH) {
            throw new InvalidArgumentException(sprintf('Пароль должен содержать минимум %d символов.', CreateUserHandler::MIN_PASSWORD_LENGTH));
        }

        return $this->users->update(new User(
            id: $command->id,
            name: $name,
            email: $email,
            passwordHash: $command->plainPassword === null ? $existing->passwordHash : $this->hasher->make($command->plainPassword),
        ));
    }
}
