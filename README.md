# Finance Soft

Laravel 13 монолит с модульной DDD-структурой, React, Mantine UI, MySQL и Redis.
PHP работает в Docker на версии 8.5, фронтенд собирается Vite.

## Требования

- Docker с Docker Compose;
- Node.js 24+ и npm, если Vite будет запускаться на хосте.

Проверить установленные версии:

```bash
docker --version
docker compose version
node --version
npm --version
```

## Первый запуск

Создать локальный `.env`, если его ещё нет:

```bash
cp .env.example .env
```

Собрать образ PHP 8.5 и запустить Laravel, Nginx, MySQL и Redis:

```bash
docker compose up -d --build
```

Подготовить Laravel и базу данных:

```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

Установить frontend-зависимости и запустить Vite на хосте:

```bash
npm ci
npm run dev
```

Пока выполняется `npm run dev`, терминал нужно оставить открытым. Остановить Vite
можно сочетанием `Ctrl+C`.

После запуска доступны:

- приложение: <http://localhost:8088>
- Vite HMR: <http://localhost:5178>
- MySQL с хоста: `127.0.0.1:33068`
- Redis с хоста: `127.0.0.1:63798`

Внутри Docker используются адреса `mysql:3306` и `redis:6379`. Внешние порты
привязаны только к `127.0.0.1`, поэтому сервисы не публикуются в локальную сеть.

## Ежедневный запуск

Запустить backend-сервисы:

```bash
docker compose up -d
```

Запустить Vite с HMR:

```bash
npm run dev
```

Открыть приложение:

```text
http://localhost:8088
```

Посмотреть состояние контейнеров:

```bash
docker compose ps
```

## Vite полностью в Docker

Если Node.js и npm на хосте использовать не хочется, Vite можно запускать в
отдельном Compose-сервисе:

```bash
docker compose --profile frontend up -d vite
docker compose logs -f vite
```

Остановить Docker-сервис Vite:

```bash
docker compose --profile frontend stop vite
```

Не запускайте одновременно Docker-сервис `vite` и локальный `npm run dev`: оба
используют порт `5178`.

Если Docker не замечает изменения файлов, добавьте в `.env`:

```dotenv
VITE_USE_POLLING=true
```

После изменения `.env` пересоздайте сервис:

```bash
docker compose --profile frontend up -d --force-recreate vite
```

## Управление Docker

Запустить все основные сервисы:

```bash
docker compose up -d
```

Пересобрать образ после изменения `Dockerfile`:

```bash
docker compose up -d --build
```

Пересобрать только PHP-образ:

```bash
docker compose build app
docker compose up -d app nginx
```

Перезапустить сервисы:

```bash
docker compose restart
```

Перезапустить один сервис:

```bash
docker compose restart app
```

Остановить контейнеры без удаления:

```bash
docker compose stop
```

Запустить ранее остановленные контейнеры:

```bash
docker compose start
```

Остановить и удалить контейнеры и сеть, сохранив данные MySQL и Redis:

```bash
docker compose down
```

Полностью удалить окружение вместе с данными MySQL, Redis и `node_modules` из
именованных Docker volumes:

```bash
docker compose down -v
```

Команда `down -v` удаляет локальную базу данных без возможности восстановления.

## Логи

Логи всех основных сервисов:

```bash
docker compose logs -f
```

Логи конкретных сервисов:

```bash
docker compose logs -f app
docker compose logs -f nginx
docker compose logs -f mysql
docker compose logs -f redis
```

Последние 100 строк без постоянного ожидания:

```bash
docker compose logs --tail=100 app nginx
```

## Laravel и Artisan

Общий формат выполнения Artisan-команд:

```bash
docker compose exec app php artisan <command>
```

Часто используемые команды:

```bash
docker compose exec app php artisan about
docker compose exec app php artisan route:list
docker compose exec app php artisan migrate
docker compose exec app php artisan migrate:status
docker compose exec app php artisan db:seed
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan tinker
```

Создание основных классов:

```bash
docker compose exec app php artisan make:model Transaction
docker compose exec app php artisan make:migration create_transactions_table
docker compose exec app php artisan make:controller TransactionController
docker compose exec app php artisan make:request StoreTransactionRequest
```

Пересоздание базы с выполнением seeders:

```bash
docker compose exec app php artisan migrate:fresh --seed --force
```

`migrate:fresh` удаляет все таблицы и предназначен только для локальной разработки.
Вне тестовой базы защита требует явного флага `--force`, подтверждающего это действие.

## База данных

Структура базы создаётся миграциями:

```bash
docker compose exec app php artisan migrate
```

| Таблица | Назначение и поля |
| --- | --- |
| `users` | Пользователи: `id`, `name`, уникальный `email`, `email_verified_at`, хеш `password`, `remember_token`, `created_at`, `updated_at`. |
| `password_reset_tokens` | Токены сброса пароля: `email` (первичный ключ), `token`, `created_at`. |
| `sessions` | Сессии: `id`, необязательный `user_id`, IP-адрес, user agent, payload и время последней активности. Индексы: `user_id`, `last_activity`. |
| `cache` | Значения файлового кэша: `key`, `value`, `expiration`. |
| `cache_locks` | Блокировки кэша: `key`, `owner`, `expiration`. |
| `jobs` | Задания очереди: `id`, `queue`, `payload`, число попыток и временные метки выполнения. |
| `job_batches` | Пакеты заданий очереди. |
| `failed_jobs` | Неуспешные задания: `id`, уникальный `uuid`, соединение, очередь, payload, ошибка и `failed_at`. |
| `expense_categories` | Категории расходов: `id`, `name`, уникальное нормализованное имя `normalized_name`, временные метки. |
| `operations` | Финансовые операции: `id`, `operation_date`, `type`, `amount`, `description`, необязательный `expense_category_id`, `note`, временные метки. |

Связи и ограничения:

- `operations.expense_category_id` ссылается на `expense_categories.id`; удаление категории, у которой есть операции, запрещено.
- Для `operations` индексированы `operation_date` и пара `expense_category_id` + `operation_date`.
- В MySQL операция может иметь только тип `income` или `expense`, сумма должна быть больше нуля, а для расхода обязательна категория.

## Создание пользователя

После выполнения миграций создайте пользователя интерактивной командой:

```bash
docker compose exec app php artisan finance:user:create
```

Команда запросит имя, email и пароль, покажет введённые данные и потребует
подтверждение. Пароль отображается в терминале до подтверждения, поэтому не
запускайте её в общем или записываемом терминале.

Запустить обработчик очереди вручную:

```bash
docker compose exec app php artisan queue:work
```

## Composer

Установить PHP-зависимости из `composer.lock`:

```bash
docker compose exec app composer install
```

Добавить пакет:

```bash
docker compose exec app composer require vendor/package
```

Добавить dev-пакет:

```bash
docker compose exec app composer require --dev vendor/package
```

Обновить autoload после ручного добавления классов:

```bash
docker compose exec app composer dump-autoload
```

## React, Mantine и npm

Установить точные версии из `package-lock.json`:

```bash
npm ci
```

Добавить frontend-пакет:

```bash
npm install package-name
```

Запустить Vite с HMR:

```bash
npm run dev
```

Создать production-сборку:

```bash
npm run build
```

## Тесты

Запустить все Laravel-тесты:

```bash
docker compose exec app php artisan test
```

Запустить один файл:

```bash
docker compose exec app php artisan test tests/Feature/ExampleTest.php
```

Запустить тесты по имени:

```bash
docker compose exec app php artisan test --filter=test_the_application_returns_a_successful_response
```

Проверить production-сборку фронтенда:

```bash
npm run build
```

## Доступ к контейнерам и сервисам

Открыть shell в PHP-контейнере:

```bash
docker compose exec app sh
```

Открыть MySQL CLI:

```bash
docker compose exec mysql mysql -ufinance -pfinance finance_soft
```

Проверить Redis:

```bash
docker compose exec redis redis-cli ping
```

Проверить версию PHP и установленные расширения:

```bash
docker compose exec app php -v
docker compose exec app php -m
```

## Настройка портов

Порты можно переопределить в `.env`:

```dotenv
APP_PORT=8088
VITE_PORT=5178
FORWARD_DB_PORT=33068
FORWARD_REDIS_PORT=63798
```

После изменения портов пересоздайте контейнеры:

```bash
docker compose up -d --force-recreate
```

## Почему файл называется `compose.yaml`

`compose.yaml` — современное рекомендуемое Docker имя Compose-файла.
Дополнительно поддерживаются:

- `compose.yml`;
- `docker-compose.yaml`;
- `docker-compose.yml`.

Поэтому переименовывать файл в `docker-compose.yml` не требуется. Если в каталоге
одновременно находятся `compose.yaml` и `docker-compose.yaml`, Compose использует
`compose.yaml`.

Также существуют два варианта команды:

```bash
docker compose up -d
docker-compose up -d
```

`docker compose` — актуальный синтаксис Compose-плагина. `docker-compose` оставлен
для обратной совместимости со старым standalone-вариантом. В текущем окружении
обе команды запускают Compose `5.3.1`, но в документации проекта используется
рекомендуемый вариант `docker compose`.

При нестандартном имени файл можно указать явно:

```bash
docker compose -f compose.yaml up -d
```

## DDD-структура

Соглашение по модулям описано в `app/Modules/README.md`.
