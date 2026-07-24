# Шаг 8. Настроить изолированную базу для тестов

## Цель

Запускать backend и E2E-тесты в существующих контейнерах приложения, MySQL и
Redis, но на отдельной базе `finance_soft_testing`. Команды вроде
`migrate:fresh` могут свободно очищать тестовую базу и не затрагивают рабочую
`finance_soft`.

Второй контейнер MySQL и отдельный Compose-контур не требуются.

## Контекст

Текущий `compose.yaml` уже содержит MySQL 8.4, Redis и PHP service `app`.
Однако service `app` передает `DB_DATABASE=finance_soft` и другие настройки
Laravel через Docker environment. Такие значения имеют приоритет над
`.env.testing`.

Чтобы Laravel штатно выбирал файл окружения, настройки приложения должны
читаться из смонтированных файлов:

- обычный запуск — `.env`;
- тесты и тестовые миграции — `.env.testing`.

## Границы шага

Шаг добавляет отдельную MySQL schema, test environment и защиту от случайной
очистки основной базы. Продуктовая схема и бизнес-логика не меняются.

## Файлы

```text
.env.testing.example
.gitignore
compose.yaml
phpunit.xml
config/testing.php
app/Providers/DatabaseSafetyServiceProvider.php
docker/mysql/init/20-create-testing-database.sql
```

## Код и конфигурация, которые требуется реализовать

### 1. Создать тестовую базу в существующем MySQL

Добавить `docker/mysql/init/20-create-testing-database.sql`:

```sql
CREATE DATABASE IF NOT EXISTS finance_soft_testing
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

GRANT ALL PRIVILEGES ON finance_soft_testing.*
    TO 'finance'@'%';
```

Подключить init directory в service `mysql`:

```yaml
services:
  mysql:
    volumes:
      - mysql-data:/var/lib/mysql
      - ./docker/mysql/init:/docker-entrypoint-initdb.d:ro
```

Init-файлы выполняются только при создании нового MySQL volume. Для уже
существующего `mysql-data` один раз открыть клиент:

```bash
docker compose exec mysql mysql -uroot -p
```

И выполнить:

```sql
CREATE DATABASE IF NOT EXISTS finance_soft_testing
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

GRANT ALL PRIVILEGES ON finance_soft_testing.*
    TO 'finance'@'%';

SHOW DATABASES LIKE 'finance_soft_testing';
```

Root-пароль вводится интерактивно и не попадает в shell history. Если
`DB_USERNAME` отличается от `finance`, изменить имя пользователя и в SQL, и в
`.env.testing.example`.

### 2. Добавить `.env.testing`

В `.gitignore`:

```gitignore
.env.testing
```

Создать коммитируемый `.env.testing.example`:

```dotenv
APP_NAME="Finance Soft Testing"
APP_ENV=testing
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:18089
TEST_CONTOUR_ID=finance-soft-testing

LOG_CHANNEL=single
LOG_LEVEL=warning
BCRYPT_ROUNDS=4

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=finance_soft_testing
DB_USERNAME=finance
DB_PASSWORD=finance

SESSION_DRIVER=redis
SESSION_CONNECTION=default
SESSION_COOKIE=finance-soft-testing-session
SESSION_LIFETIME=120

CACHE_STORE=redis
QUEUE_CONNECTION=sync

REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PORT=6379
REDIS_DB=14
REDIS_CACHE_DB=15
REDIS_PREFIX=finance-soft-testing-

MAIL_MAILER=array
```

Создать локальный файл:

```bash
cp .env.testing.example .env.testing
docker compose exec app php artisan key:generate --env=testing
```

Redis остается тем же контейнером, но тесты используют отдельные logical
databases, prefix и session cookie.

### 3. Позволить Laravel выбирать env-файл

В service `app` удалить `env_file: .env` и Laravel-переменные, которые
дублируют `.env`:

```yaml
services:
  app:
    environment:
      HOME: /tmp
    ports:
      - "127.0.0.1:${TEST_APP_PORT:-18089}:8000"
```

В частности, в Docker environment не должны оставаться:

```text
APP_URL
DB_CONNECTION
DB_HOST
DB_PORT
DB_DATABASE
DB_USERNAME
DB_PASSWORD
REDIS_CLIENT
REDIS_HOST
REDIS_PORT
CACHE_STORE
SESSION_DRIVER
QUEUE_CONNECTION
```

Основной PHP-FPM продолжит читать `/var/www/html/.env`. Команда с
`--env=testing` прочитает `/var/www/html/.env.testing`. Дополнительный port
нужен только для запуска E2E-сервера; в обычном режиме на `8000` внутри
контейнера никто не слушает.

После изменения пересоздать app container:

```bash
docker compose up -d --force-recreate app
```

### 4. Перевести PHPUnit с SQLite на тестовую MySQL

В `phpunit.xml` оставить:

```xml
<env name="APP_ENV" value="testing" force="true"/>
```

Удалить overrides:

```xml
<env name="CACHE_STORE" value="array"/>
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
<env name="DB_URL" value=""/>
<env name="SESSION_DRIVER" value="array"/>
```

Настройки MySQL, Redis, cache и session теперь берутся из `.env.testing`.
Domain unit-тесты по-прежнему не обращаются к БД, а feature/repository tests
работают с настоящей MySQL 8.4.

### 5. Защитить основную базу от destructive-команд

Добавить `config/testing.php`:

```php
<?php

return [
    'contour_id' => env('TEST_CONTOUR_ID'),
    'database' => env('TEST_DB_DATABASE', 'finance_soft_testing'),
];
```

Добавить `app/Providers/DatabaseSafetyServiceProvider.php`:

```php
<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

final class DatabaseSafetyServiceProvider extends ServiceProvider
{
    private const DESTRUCTIVE_COMMANDS = [
        'db:wipe',
        'migrate:fresh',
        'migrate:refresh',
        'migrate:reset',
    ];

    public function boot(): void
    {
        if ($this->app->environment('testing')) {
            $this->assertTestingDatabase();
        }

        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            if (in_array($event->command, self::DESTRUCTIVE_COMMANDS, true)) {
                $this->assertTestingDatabase();
            }
        });
    }

    private function assertTestingDatabase(): void
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        $safe = $this->app->environment('testing')
            && config('testing.contour_id') === 'finance-soft-testing'
            && config('testing.database') === 'finance_soft_testing'
            && $database === 'finance_soft_testing';

        if (! $safe) {
            throw new RuntimeException(
                'Destructive command is allowed only for finance_soft_testing.',
            );
        }
    }
}
```

Зарегистрировать provider в `bootstrap/providers.php`.

Проверяются одновременно `APP_ENV`, специальный contour ID и точное имя базы.
Ошибочно настроенный `.env.testing` с `DB_DATABASE=finance_soft` завершит
команду до очистки таблиц.

## Стратегия тестовых данных

- Feature/repository tests используют Laravel `RefreshDatabase`.
- Fixtures создаются factories/builders внутри теста.
- Тесты не зависят от данных предыдущего запуска.
- `migrate:fresh` выполняется только с `--env=testing`.
- Параллельный запуск не включается, пока для workers не настроены отдельные
  suffixed databases.
- E2E использует уникальный marker либо начинает с чистой тестовой базы.

`RefreshDatabase` работает только с `finance_soft_testing`; рабочая база не
очищается между тестами.

## Команды запуска

Проверить выбранную базу:

```bash
docker compose exec app php artisan tinker --env=testing
```

В Tinker:

```php
DB::connection()->getDatabaseName();
```

Ожидается `finance_soft_testing`.

Backend tests:

```bash
docker compose exec app php artisan test
```

Полная проверка миграций:

```bash
docker compose exec app php artisan migrate:fresh --env=testing
docker compose exec app php artisan migrate:rollback --env=testing
docker compose exec app php artisan migrate --env=testing
```

Frontend component tests не обращаются к MySQL и запускаются отдельно:

```bash
npm test
```

## E2E

Подготовить только тестовую базу и fixture-пользователя:

```bash
docker compose exec app php artisan migrate:fresh --env=testing
docker compose exec app php artisan finance:test:seed --env=testing
```

Запустить второй PHP-процесс в том же app container:

```bash
docker compose exec app \
  php artisan serve --host=0.0.0.0 --port=8000 --env=testing
```

Playwright использует `E2E_BASE_URL=http://127.0.0.1:18089`.

Команда `finance:test:seed` доступна только при `APP_ENV=testing`, создает
fixture-пользователя и получает пароль из test-only environment variable. Она
не выводит пароль в лог.

## Негативная проверка защиты

1. Временно указать в `.env.testing` `DB_DATABASE=finance_soft`.
2. Запустить:

   ```bash
   docker compose exec app php artisan migrate:fresh --env=testing
   ```

3. Убедиться, что provider остановил команду до SQL.
4. Вернуть `DB_DATABASE=finance_soft_testing`.
5. Выполнить команду повторно и убедиться, что очищена только тестовая база.

Не запускать для тестов:

```bash
docker compose exec app php artisan migrate:fresh
```

Без `--env=testing` guard заблокирует destructive-команду.

## Результат

```text
mysql container
├── finance_soft          # рабочие данные
└── finance_soft_testing  # disposable test data

app container
├── .env                  # обычный запуск
└── .env.testing          # тесты и E2E
```

## Критерии готовности

- отдельная schema `finance_soft_testing` создана в существующем MySQL;
- `.env.testing` не коммитится, `.env.testing.example` актуален;
- основной app читает `.env`, тестовые команды — `.env.testing`;
- PHPUnit больше не использует SQLite `:memory:`;
- Redis test keys отделены database/prefix;
- guard блокирует очистку `finance_soft`;
- негативная проверка с неверным DB name проходит;
- backend tests работают на MySQL 8.4;
- повторный `migrate:fresh --env=testing` не изменяет рабочие данные.
