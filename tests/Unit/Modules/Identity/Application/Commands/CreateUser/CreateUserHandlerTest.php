<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Identity\Application\Commands\CreateUser;

use App\Modules\Identity\Application\Commands\CreateUser\CreateUserCommand;
use App\Modules\Identity\Application\Commands\CreateUser\CreateUserHandler;
use App\Modules\Identity\Application\Contracts\PasswordHasher;
use App\Modules\Identity\Domain\Entities\User;
use App\Modules\Identity\Domain\Exceptions\UserAlreadyExists;
use App\Modules\Identity\Domain\Repositories\UserRepository;
use App\Modules\Identity\Domain\ValueObjects\Email;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CreateUserHandlerTest extends TestCase
{
    public function test_it_normalizes_email_and_sends_only_a_hash_to_repository(): void
    {
        $repository = new InMemoryUserRepository;
        $hasher = new RecordingPasswordHasher;
        $handler = new CreateUserHandler($repository, $hasher);

        $user = $handler->handle(new CreateUserCommand(
            name: '  Андрей  ',
            email: ' USER@EXAMPLE.COM ',
            plainPassword: 'visible-password',
        ));

        self::assertSame(1, $user->id);
        self::assertSame('Андрей', $user->name);
        self::assertSame('user@example.com', $user->email->value);
        self::assertSame(['visible-password'], $hasher->plainPasswords);
        self::assertSame('hashed:visible-password', $repository->savedUser->passwordHash);
        self::assertNotSame('visible-password', $repository->savedUser->passwordHash);
    }

    public function test_it_rejects_invalid_name_and_short_password(): void
    {
        $handler = new CreateUserHandler(new InMemoryUserRepository, new RecordingPasswordHasher);

        $this->expectException(InvalidArgumentException::class);
        $handler->handle(new CreateUserCommand(' ', 'user@example.com', 'long-enough'));
    }

    public function test_it_rejects_a_short_password(): void
    {
        $handler = new CreateUserHandler(new InMemoryUserRepository, new RecordingPasswordHasher);

        $this->expectException(InvalidArgumentException::class);
        $handler->handle(new CreateUserCommand('Андрей', 'user@example.com', 'short'));
    }

    public function test_it_does_not_hash_when_email_already_exists(): void
    {
        $repository = new InMemoryUserRepository(exists: true);
        $hasher = new RecordingPasswordHasher;
        $handler = new CreateUserHandler($repository, $hasher);

        $this->expectException(UserAlreadyExists::class);

        try {
            $handler->handle(new CreateUserCommand('Андрей', 'USER@example.com', 'visible-password'));
        } finally {
            self::assertSame([], $hasher->plainPasswords);
            self::assertSame('user@example.com', $repository->checkedEmail?->value);
        }
    }
}

final class InMemoryUserRepository implements UserRepository
{
    public ?Email $checkedEmail = null;

    public ?User $savedUser = null;

    public function __construct(private readonly bool $exists = false) {}

    public function existsByEmail(Email $email, ?int $exceptId = null): bool
    {
        $this->checkedEmail = $email;

        return $this->exists;
    }

    public function save(User $user): User
    {
        $this->savedUser = $user;

        return new User(1, $user->name, $user->email, $user->passwordHash);
    }

    public function find(int $id): ?User
    {
        return null;
    }

    public function update(User $user): User
    {
        return $user;
    }

    public function delete(int $id): void {}

    public function list(): array
    {
        return [];
    }
}

final class RecordingPasswordHasher implements PasswordHasher
{
    /** @var list<string> */
    public array $plainPasswords = [];

    public function make(string $plainPassword): string
    {
        $this->plainPasswords[] = $plainPassword;

        return 'hashed:'.$plainPassword;
    }
}
