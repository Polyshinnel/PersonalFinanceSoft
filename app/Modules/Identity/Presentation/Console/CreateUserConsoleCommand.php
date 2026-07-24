<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Console;

use App\Modules\Identity\Application\Commands\CreateUser\CreateUserCommand;
use App\Modules\Identity\Application\Commands\CreateUser\CreateUserHandler;
use App\Modules\Identity\Domain\Exceptions\UserAlreadyExists;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(
    name: 'finance:user:create',
    description: 'Создать пользователя Finance Soft',
)]
final class CreateUserConsoleCommand extends Command
{
    public function __construct(private readonly CreateUserHandler $handler)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Команда доступна только в интерактивном режиме.');

            return self::FAILURE;
        }

        $name = (string) $this->ask('Имя');
        $email = (string) $this->ask('Email');
        // The password is deliberately visible until the user confirms creation.
        $password = (string) $this->ask('Пароль');

        $this->newLine();
        $this->line("Имя: {$name}");
        $this->line("Email: {$email}");
        $this->line("Пароль: {$password}");

        if (! $this->confirm('Создать пользователя?', false)) {
            unset($password);
            $this->info('Создание отменено.');

            return self::SUCCESS;
        }

        try {
            $user = $this->handler->handle(new CreateUserCommand($name, $email, $password));
        } catch (UserAlreadyExists|InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            unset($password);
        }

        $this->info("Пользователь #{$user->id} ({$user->email->value}) создан.");

        return self::SUCCESS;
    }
}
