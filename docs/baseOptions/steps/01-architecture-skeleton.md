# Шаг 1. Создать архитектурный каркас

## Цель

Подключить пустые модули `Identity` и `Accounting`, определить направление
зависимостей, регистрацию провайдеров, маршрутов и общий HTTP-контракт. После
шага новые use cases можно добавлять, не меняя способ загрузки модулей.

## Входные условия

- используется Laravel 13 и текущая минимальная структура приложения;
- решения из шага 0 зафиксированы;
- namespace проекта — `App\`;
- API same-origin использует middleware-группу `web`, чтобы работали session
  guard и CSRF.

На момент составления плана в проекте уже есть `app/Modules/README.md`,
`bootstrap/app.php` и `bootstrap/providers.php`, но модульных провайдеров и
`routes/api.php` нет.

## Границы шага

В этом шаге нет бизнес-логики, миграций и рабочих endpoints. Создаются только
директории, загрузка модулей и общие правила ответа.

## Структура, которую нужно создать

```text
app/Modules/
├── Identity/
│   ├── Domain/
│   ├── Application/
│   ├── Infrastructure/Providers/IdentityServiceProvider.php
│   └── Presentation/Http/routes.php
└── Accounting/
    ├── Domain/
    ├── Application/
    ├── Infrastructure/Providers/AccountingServiceProvider.php
    └── Presentation/Http/routes.php
```

Пустые директории PHP не хранит Git, поэтому в каждую до появления классов
добавить `.gitkeep` либо сразу создать первый контракт.

## Код, который требуется реализовать

### Провайдер Identity

`app/Modules/Identity/Infrastructure/Providers/IdentityServiceProvider.php`:

```php
<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bindings добавляются вместе с контрактами на шаге 2.
    }

    public function boot(): void
    {
        Route::middleware('web')
            ->prefix('api')
            ->group(__DIR__.'/../../Presentation/Http/routes.php');
    }
}
```

### Провайдер Accounting

`app/Modules/Accounting/Infrastructure/Providers/AccountingServiceProvider.php`:

```php
<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Infrastructure\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class AccountingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bindings добавляются на шаге 4.
    }

    public function boot(): void
    {
        Route::middleware('web')
            ->prefix('api')
            ->group(__DIR__.'/../../Presentation/Http/routes.php');
    }
}
```

### Регистрация провайдеров

Обновить `bootstrap/providers.php`:

```php
<?php

use App\Modules\Accounting\Infrastructure\Providers\AccountingServiceProvider;
use App\Modules\Identity\Infrastructure\Providers\IdentityServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    IdentityServiceProvider::class,
    AccountingServiceProvider::class,
];
```

Оба модульных `routes.php` на этом шаге содержат только строгий PHP-заголовок:

```php
<?php

declare(strict_types=1);
```

### Общий JSON-контракт

Зафиксировать следующие формы в
`docs/baseOptions/ApiContract.md`:

```json
{
  "data": {}
}
```

```json
{
  "data": [],
  "meta": {
    "currentPage": 1,
    "perPage": 25,
    "lastPage": 1,
    "total": 0
  }
}
```

```json
{
  "message": "Данные не прошли проверку.",
  "errors": {
    "field": ["Текст ошибки."]
  }
}
```

Названия полей внешнего API — `camelCase`, даты — `YYYY-MM-DD`, деньги —
decimal-строки. В PHP DTO разрешено использовать `camelCase`; названия колонок
БД остаются `snake_case`.

`bootstrap/app.php` уже принудительно включает JSON для `api/*`. Сохранить
этот обработчик:

```php
$exceptions->shouldRenderJsonWhen(
    fn (Request $request) => $request->is('api/*'),
);
```

Доменные исключения не должны напрямую знать HTTP status. Их отображение в
`404`, `409` или `422` настраивается в Presentation либо в
`bootstrap/app.php`, когда исключения появятся.

## Правило зависимостей

- `Domain` использует только PHP и собственные классы.
- `Application` зависит только от `Domain` и собственных DTO.
- `Infrastructure` реализует контракты `Domain`/`Application`.
- `Presentation` принимает HTTP/CLI-ввод и вызывает `Application`.
- Eloquent-модель и `Illuminate\*` не появляются в Domain/Application.
- Контроллер не строит SQL и не содержит предметных правил.

Проверять правило простым поиском:

```bash
rg 'Illuminate\\\\|App\\\\Models' app/Modules/*/{Domain,Application}
```

Команда должна завершиться без совпадений.

## Проверки

```bash
composer dump-autoload
php artisan about
php artisan route:list --path=api
php artisan test
```

Добавить небольшой architecture test, который рекурсивно просматривает PHP-файлы
Domain/Application и падает при импорте `Illuminate\` или `App\Models`.

## Результат

Laravel загружает два модульных провайдера, route-файлы подключены, а формат
API и границы слоев документированы.

## Критерии готовности

- приложение загружается без ошибок;
- оба провайдера видны Laravel;
- route-файлы модулей подключаются ровно один раз;
- Domain/Application не зависят от Laravel;
- общие JSON-формы, даты, деньги и naming закреплены документом;
- существующие тесты проходят.
