# Шаг 2. Реализовать пользователей и консольную команду

## Цель

Реализовать независимый сценарий создания пользователя через интерактивную
команду `php artisan finance:user:create`. Пароль вводится видимым, показывается
только перед подтверждением, затем хешируется и нигде не логируется.

## Входные условия и контракт

- архитектурный каркас шага 1 подключен;
- таблица `users` из стандартной миграции Laravel содержит `name`, уникальный
  `email`, `password`, `remember_token` и timestamps;
- создание пользователей из web-интерфейса не входит в MVP;
- `App\Models\User` допустима только внутри Infrastructure и Laravel auth;
- email хранится после `trim` и lowercase;
- имя обязательно, максимум 255 символов;
- пароль обязателен, минимум 8 символов.

## Границы шага

Вход, выход и HTTP-список пользователей реализуются позже. Этот шаг создает
доменную модель, application use case, инфраструктурный репозиторий и CLI.

## Файлы

```text
app/Modules/Identity/
├── Domain/
│   ├── Entities/User.php
│   ├── Exceptions/UserAlreadyExists.php
│   ├── Repositories/UserRepository.php
│   └── ValueObjects/Email.php
├── Application/
│   ├── Contracts/PasswordHasher.php
│   └── Commands/CreateUser/
│       ├── CreateUserCommand.php
│       └── CreateUserHandler.php
├── Infrastructure/
│   ├── Persistence/Eloquent/EloquentUserRepository.php
│   └── Security/LaravelPasswordHasher.php
└── Presentation/Console/CreateUserConsoleCommand.php
```

## Код, который требуется реализовать

### Email и пользователь

```php
<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class Email
{
    public string $value;

    public function __construct(string $value)
    {
        $normalized = mb_strtolower(trim($value));

        if (filter_var($normalized, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Некорректный email.');
        }

        $this->value = $normalized;
    }
}
```

```php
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
```

При создании передавать в entity уже обрезанное `trim($name)`.

### Контракты

```php
interface UserRepository
{
    public function existsByEmail(Email $email): bool;

    /** Возвращает пользователя с присвоенным ID. */
    public function save(User $user): User;
}
```

```php
interface PasswordHasher
{
    public function make(string $plainPassword): string;
}
```

Исключение `UserAlreadyExists` должно быть отдельным final-классом,
наследующим `DomainException`.

### Use case

```php
final readonly class CreateUserCommand
{
    public function __construct(
        public string $name,
        public string $email,
        public string $plainPassword,
    ) {}
}
```

```php
final readonly class CreateUserHandler
{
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

        if (mb_strlen($command->plainPassword) < 8) {
            throw new InvalidArgumentException('Пароль должен содержать минимум 8 символов.');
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
```

Минимальную длину лучше вынести в одну application-константу или value object,
чтобы CLI и будущие сценарии не дублировали число `8`.

### Адаптеры Laravel

`LaravelPasswordHasher` вызывает внедренный
`Illuminate\Contracts\Hashing\Hasher`, а не facade:

```php
final readonly class LaravelPasswordHasher implements PasswordHasher
{
    public function __construct(private Hasher $hasher) {}

    public function make(string $plainPassword): string
    {
        return $this->hasher->make($plainPassword);
    }
}
```

`EloquentUserRepository` использует только `App\Models\User` и преобразует ее
в доменную entity:

```php
public function existsByEmail(Email $email): bool
{
    return UserModel::query()->where('email', $email->value)->exists();
}

public function save(User $user): User
{
    try {
        $model = UserModel::query()->create([
            'name' => trim($user->name),
            'email' => $user->email->value,
            'password' => $user->passwordHash,
        ]);
    } catch (QueryException $exception) {
        if ($this->isUniqueEmailViolation($exception)) {
            throw new UserAlreadyExists($user->email->value, previous: $exception);
        }

        throw $exception;
    }

    return new User(
        id: $model->getKey(),
        name: $model->name,
        email: new Email($model->email),
        passwordHash: $model->password,
    );
}
```

`isUniqueEmailViolation()` проверяет SQLSTATE `23000` и имя уникального индекса,
а не превращает любую ошибку БД в дубликат.

В `IdentityServiceProvider::register()` добавить:

```php
$this->app->bind(UserRepository::class, EloquentUserRepository::class);
$this->app->bind(PasswordHasher::class, LaravelPasswordHasher::class);
```

### Интерактивная команда

```php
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
        // По требованию пароль виден: intentionally ask(), не secret().
        $password = (string) $this->ask('Пароль');

        $this->newLine();
        $this->line("Имя: {$name}");
        $this->line("Email: {$email}");
        $this->line("Пароль: {$password}");

        if (! $this->confirm('Создать пользователя?', false)) {
            $this->info('Создание отменено.');

            return self::SUCCESS;
        }

        try {
            $user = $this->handler->handle(
                new CreateUserCommand($name, $email, $password),
            );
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
```

Команду зарегистрировать через провайдер:

```php
if ($this->app->runningInConsole()) {
    $this->commands([CreateUserConsoleCommand::class]);
}
```

Не добавлять пароль как option/argument: он не должен попадать в shell history
или список процессов. После подтверждения пароль больше не выводить.

## Тесты

### Unit

- `Email` обрезает пробелы и приводит регистр;
- некорректный email отклоняется;
- handler отклоняет пустое/длинное имя и пароль короче 8;
- handler не вызывает hasher при существующем email;
- открытый пароль передается hasher, но в repository уходит только хеш;
- repository получает нормализованный email.

### Console feature

```php
$this->artisan('finance:user:create')
    ->expectsQuestion('Имя', 'Андрей')
    ->expectsQuestion('Email', ' USER@EXAMPLE.COM ')
    ->expectsQuestion('Пароль', 'visible-password')
    ->expectsConfirmation('Создать пользователя?', 'yes')
    ->assertSuccessful();

$user = UserModel::query()->where('email', 'user@example.com')->firstOrFail();

$this->assertTrue(Hash::check('visible-password', $user->password));
$this->assertNotSame('visible-password', $user->password);
```

Отдельно проверить отмену, дубликат email и неинтерактивный запуск. В тестовых
логах и exception messages не должно быть открытого пароля.

## Проверки

```bash
composer dump-autoload
php artisan list | rg 'finance:user:create'
php artisan test --filter=CreateUser
vendor/bin/pint --test
```

## Результат

Пользователь создается только после подтверждения, email нормализуется, пароль
хешируется Laravel Hasher, а гонка уникальности защищена и предварительной
проверкой, и constraint таблицы.

## Критерии готовности

- команда последовательно спрашивает имя, email и видимый пароль;
- отмена не создает запись;
- успешный результат содержит ID и email, но не пароль;
- `users.password` никогда не равен открытому паролю;
- повторный email дает понятную ошибку;
- Domain/Application не импортируют Laravel или Eloquent;
- unit и console feature tests проходят.
