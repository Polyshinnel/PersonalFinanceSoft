# Шаг 3. Реализовать авторизацию и защиту приложения

## Цель

Добавить вход, выход, восстановление входа в течение 183 дней, получение
текущего пользователя и безопасный список пользователей. Закрыть все
прикладные API и SPA-маршруты от гостя.

## Входные условия и контракт

- пользователь создается сценарием шага 2;
- используется Laravel session guard `web`;
- приложение и API работают на одном origin;
- обычная сессия короткая и хранится в Redis;
- remember cookie живет 183 дня;
- все авторизованные пользователи имеют одинаковые права;
- API возвращает JSON, SPA routes перенаправляют гостя на `/login`.

Срок remember cookie не равен `SESSION_LIFETIME`: первая настройка относится к
долгому восстановлению входа, вторая — к активной server-side сессии.

## HTTP-контракт

| Метод | URL | Доступ | Результат |
| --- | --- | --- | --- |
| `POST` | `/api/auth/login` | гость | безопасный профиль |
| `GET` | `/api/auth/me` | `auth:web` | безопасный профиль |
| `POST` | `/api/auth/logout` | `auth:web` | `204` |
| `GET` | `/api/users` | `auth:web` | список безопасных профилей |

Поля пользователя: `id`, `name`, `email`, `createdAt`. Никогда не возвращать
`password`, `remember_token`, cookie, session ID или session payload.

## Код, который требуется реализовать

### Конфигурация

Добавить в `config/auth.php`:

```php
'remember_duration' => (int) env('AUTH_REMEMBER_DURATION', 263520),
```

`263520 = 183 * 24 * 60` минут.

В `.env.example`:

```dotenv
SESSION_DRIVER=redis
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=false
SESSION_SAME_SITE=lax
AUTH_REMEMBER_DURATION=263520
```

В production `SESSION_SECURE_COOKIE=true`, приложение работает только по HTTPS.

В `AppServiceProvider::boot()`:

```php
use Illuminate\Auth\SessionGuard;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

RateLimiter::for('login', function (Request $request): Limit {
    $email = Str::lower(trim((string) $request->input('email')));

    return Limit::perMinute(5)->by($email.'|'.$request->ip());
});

$guard = Auth::guard('web');

if ($guard instanceof SessionGuard) {
    $guard->setRememberDuration((int) config('auth.remember_duration'));
}
```

### Request и resource

`LoginRequest`:

```php
final class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }
}
```

`UserResource` сериализует только allowlist:

```php
public function toArray(Request $request): array
{
    return [
        'id' => $this->resource->getKey(),
        'name' => $this->resource->name,
        'email' => $this->resource->email,
        'createdAt' => $this->resource->created_at?->toIso8601String(),
    ];
}
```

Resource допустимо строить из безопасного application DTO. Если на переходном
этапе он получает `App\Models\User`, класс остается в Presentation и не
передается в Domain/Application.

### AuthController

```php
final class AuthController
{
    public function login(LoginRequest $request): UserResource
    {
        $credentials = [
            'email' => mb_strtolower(trim($request->string('email')->toString())),
            'password' => $request->string('password')->toString(),
        ];

        if (! Auth::guard('web')->attempt($credentials, remember: true)) {
            throw ValidationException::withMessages([
                'email' => ['Неверный email или пароль.'],
            ]);
        }

        $request->session()->regenerate();

        return new UserResource($request->user());
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
```

Сообщение ошибки едино для отсутствующего email и неверного пароля. Открытый
пароль нельзя добавлять в context логов или exception message.

### Список пользователей

Добавить `UserData`, `ListUsersQuery`, `ListUsersHandler` и метод
`UserRepository::list(): array`. `UserData` содержит только:

```php
final readonly class UserData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $createdAt,
    ) {}
}
```

Репозиторий выбирает явные колонки:

```php
UserModel::query()
    ->select(['id', 'name', 'email', 'created_at'])
    ->orderBy('name')
    ->orderBy('id')
    ->get();
```

`UserController::__invoke()` вызывает handler и возвращает
`['data' => $users]`. Не использовать `$model->toArray()` для этого endpoint.

### Модульные API routes

`app/Modules/Identity/Presentation/Http/routes.php`:

```php
<?php

declare(strict_types=1);

use App\Modules\Identity\Presentation\Http\Controllers\AuthController;
use App\Modules\Identity\Presentation\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

Route::middleware('auth:web')->group(function (): void {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/users', UserController::class);
});
```

Поскольку модуль подключен через группу `web`, CSRF защищает изменяющие
запросы. Клиент берет token из meta-тега Blade.

### Защита SPA routes

`routes/web.php`:

```php
<?php

use Illuminate\Support\Facades\Route;

Route::view('/login', 'welcome')->name('login');

Route::view('/{path?}', 'welcome')
    ->where('path', '^(?!api(?:/|$)|up$).*$')
    ->middleware('auth:web');
```

API не должен попадать в SPA fallback. Существующий обработчик
`shouldRenderJsonWhen($request->is('api/*'))` в `bootstrap/app.php` обеспечивает
JSON `401` вместо HTML redirect.

Статические Vite-файлы и `/up` остаются публичными. Уже авторизованного
пользователя с `/login` перенаправит frontend после запроса `/api/auth/me`.

## Тесты

Feature tests обязаны проверять:

- успешный login и регенерацию ID сессии;
- неверные credentials и одинаковое сообщение для обоих случаев;
- шестая попытка получает `429`;
- login всегда вызывает режим remember;
- remember cookie имеет срок около 183 дней;
- `me` возвращает только allowlist;
- logout инвалидирует сессию и отзывает remember cookie;
- гость получает JSON `401` на каждом закрытом API;
- гость перенаправляется с `/`, `/dashboard`, `/operations`,
  `/settings/users`, `/settings/expense-categories`;
- авторизованный пользователь открывает SPA routes;
- `/api/users` не содержит секретных колонок.

Проверка срока cookie должна читать `Expires`/`Max-Age` фактически выданного
`remember_web_*` cookie и допускать небольшую погрешность времени:

```php
$response = $this->postJson('/api/auth/login', [
    'email' => $user->email,
    'password' => 'password',
]);

$remember = collect($response->headers->getCookies())
    ->first(fn (Cookie $cookie) => str_starts_with($cookie->getName(), 'remember_web_'));

$this->assertNotNull($remember);
$expected = now()->addDays(183)->getTimestamp();
$this->assertEqualsWithDelta($expected, $remember->getExpiresTime(), 10);
```

Если тестовый JSON-запрос блокируется CSRF, не отключать CSRF глобально:
получить token либо использовать штатное отключение middleware только внутри
конкретного backend feature test.

## Проверки

```bash
php artisan route:list --path=api
php artisan test --filter=Auth
php artisan test --filter=User
vendor/bin/pint --test
```

Вручную проверить в browser devtools атрибуты cookies: `HttpOnly`, `SameSite=Lax`,
а в production также `Secure`.

## Результат

Гость видит только login, валидный пользователь получает короткую Redis-сессию
и долгий remember cookie на 183 дня, logout отзывает оба способа доступа.

## Критерии готовности

- закрытые API стабильно отвечают JSON `401`;
- закрытые SPA routes перенаправляют на `/login`;
- ID сессии меняется после login;
- срок remember cookie подтвержден интеграционным тестом;
- logout закрывает текущий и восстановленный доступ;
- throttle работает по паре нормализованный email/IP;
- API пользователей содержит только безопасные поля;
- auth feature tests проходят.
