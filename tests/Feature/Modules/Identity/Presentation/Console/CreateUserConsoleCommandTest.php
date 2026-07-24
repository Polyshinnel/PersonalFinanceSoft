<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Identity\Presentation\Console;

use App\Models\User as UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class CreateUserConsoleCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_user_after_confirmation(): void
    {
        $this->artisan('finance:user:create')
            ->expectsQuestion('Имя', 'Андрей')
            ->expectsQuestion('Email', ' USER@EXAMPLE.COM ')
            ->expectsQuestion('Пароль', 'visible-password')
            ->expectsConfirmation('Создать пользователя?', 'yes')
            ->assertSuccessful();

        $user = UserModel::query()->where('email', 'user@example.com')->firstOrFail();

        self::assertSame('Андрей', $user->name);
        self::assertTrue(Hash::check('visible-password', $user->password));
        self::assertNotSame('visible-password', $user->password);
    }

    public function test_it_does_not_create_a_user_when_cancelled(): void
    {
        $this->artisan('finance:user:create')
            ->expectsQuestion('Имя', 'Андрей')
            ->expectsQuestion('Email', 'user@example.com')
            ->expectsQuestion('Пароль', 'visible-password')
            ->expectsConfirmation('Создать пользователя?', 'no')
            ->expectsOutput('Создание отменено.')
            ->assertSuccessful();

        self::assertDatabaseMissing('users', ['email' => 'user@example.com']);
    }

    public function test_it_reports_a_duplicate_email_without_exposing_the_password(): void
    {
        UserModel::factory()->create(['email' => 'user@example.com']);

        $this->artisan('finance:user:create')
            ->expectsQuestion('Имя', 'Андрей')
            ->expectsQuestion('Email', 'USER@example.com')
            ->expectsQuestion('Пароль', 'visible-password')
            ->expectsConfirmation('Создать пользователя?', 'yes')
            ->expectsOutput('Пользователь с email user@example.com уже существует.')
            ->assertFailed();
    }

    public function test_it_rejects_non_interactive_execution(): void
    {
        $this->artisan('finance:user:create', ['--no-interaction' => true])
            ->expectsOutput('Команда доступна только в интерактивном режиме.')
            ->assertFailed();
    }
}
