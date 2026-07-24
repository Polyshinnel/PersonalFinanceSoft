# Шаг 5. Реализовать Accounting API

## Цель

Открыть закрытый JSON API над use cases Accounting: CRUD категорий, CRUD
операций, SQL-фильтрацию, серверную пагинацию и единый формат ошибок.

## Входные условия и контракт

- миграции, Domain, handlers и repositories шага 4 готовы;
- API same-origin подключается через middleware `web`;
- каждый endpoint этого шага защищен `auth:web`;
- внешние поля используют `camelCase`;
- деньги передаются только decimal-строкой;
- даты передаются как `YYYY-MM-DD`;
- список операций сортируется `operation_date DESC, id DESC`;
- `perPage` по умолчанию 25, максимум 100.

## Endpoints

| Метод | URL | Успех |
| --- | --- | --- |
| `GET` | `/api/expense-categories` | `200` |
| `POST` | `/api/expense-categories` | `201` |
| `PUT` | `/api/expense-categories/{id}` | `200` |
| `DELETE` | `/api/expense-categories/{id}` | `204` |
| `GET` | `/api/operations` | `200` |
| `POST` | `/api/operations` | `201` |
| `GET` | `/api/operations/{id}` | `200` |
| `PUT` | `/api/operations/{id}` | `200` |
| `DELETE` | `/api/operations/{id}` | `204` |

## Структура

```text
app/Modules/Accounting/Presentation/Http/
├── Controllers/
│   ├── ExpenseCategoryController.php
│   └── OperationController.php
├── Requests/
│   ├── StoreExpenseCategoryRequest.php
│   ├── UpdateExpenseCategoryRequest.php
│   ├── StoreOperationRequest.php
│   ├── UpdateOperationRequest.php
│   └── ListOperationsRequest.php
├── Resources/
│   ├── ExpenseCategoryResource.php
│   └── OperationResource.php
└── routes.php
```

## Код, который требуется реализовать

### Валидация операции

`StoreOperationRequest`:

```php
final class StoreOperationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'operationDate' => ['required', 'date_format:Y-m-d'],
            'type' => ['required', Rule::enum(OperationType::class)],
            'amount' => [
                'required',
                'string',
                'regex:/^(?:0|[1-9]\d{0,12})(?:\.\d{1,2})?$/',
                'not_in:0,0.0,0.00',
            ],
            'description' => ['required', 'string', 'max:255'],
            'categoryId' => [
                Rule::requiredIf(fn () => $this->input('type') === 'expense'),
                'nullable',
                'integer',
                'min:1',
            ],
            'note' => ['nullable', 'string'],
        ];
    }
}
```

Не использовать `numeric` как единственную проверку суммы: transport должен
явно требовать строку. Наличие category ID повторно проверяет application
handler, а не Form Request через прямую связь с Eloquent.

`UpdateOperationRequest` использует тот же контракт полной замены для `PUT`.
Чтобы не дублировать rules, вынести их в trait или базовый request без
бизнес-логики.

### Валидация фильтров

```php
final class ListOperationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dateFrom' => ['nullable', 'date_format:Y-m-d'],
            'dateTo' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dateFrom'],
            'categoryId' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'between:1,100'],
        ];
    }
}
```

Application `OperationFilter` повторяет проверку периода и лимитов. Если
передан неизвестный `categoryId`, вернуть `422` с ошибкой поля `categoryId`.
Границы периода включительны.

### Resources

```php
final class OperationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'operationDate' => $this->resource->operationDate,
            'type' => $this->resource->type,
            'amount' => $this->resource->amount,
            'description' => $this->resource->description,
            'category' => $this->resource->category === null
                ? null
                : [
                    'id' => $this->resource->category->id,
                    'name' => $this->resource->category->name,
                ],
            'note' => $this->resource->note,
        ];
    }
}
```

`ExpenseCategoryResource` возвращает только `id` и `name`.
`normalized_name` — внутренняя деталь и в API не передается.

Для списка операций явно собрать pagination meta:

```php
return response()->json([
    'data' => OperationResource::collection($page->items)->resolve(),
    'meta' => [
        'currentPage' => $page->currentPage,
        'perPage' => $page->perPage,
        'lastPage' => $page->lastPage,
        'total' => $page->total,
    ],
]);
```

Не оборачивать resource collection второй раз в `data`.

### Контроллер операций

Контроллер только преобразует transport input в command/query:

```php
public function store(StoreOperationRequest $request): JsonResponse
{
    $data = $request->validated();

    $operation = $this->create->handle(new CreateOperationCommand(
        operationDate: $data['operationDate'],
        type: $data['type'],
        amount: $data['amount'],
        description: $data['description'],
        categoryId: $data['categoryId'] ?? null,
        note: $data['note'] ?? null,
    ));

    return (new OperationResource($operation))
        ->response()
        ->setStatusCode(201);
}
```

Остальные методы:

- `index(ListOperationsRequest)` вызывает `ListOperations`;
- `show(int $id)` вызывает query `GetOperation`;
- `update(UpdateOperationRequest, int $id)` вызывает `UpdateOperation`;
- `destroy(int $id)` вызывает `DeleteOperation` и возвращает `204`.

Для `show` добавить application query `GetOperation`, если она не была создана
на шаге 4. Контроллер категорий строится тем же образом.

### SQL-фильтрация

В query adapter:

```php
$query = OperationModel::query()
    ->with('expenseCategory:id,name');

$query->when(
    $filter->dateFrom !== null,
    fn (Builder $query) => $query->whereDate('operation_date', '>=', $filter->dateFrom),
);
$query->when(
    $filter->dateTo !== null,
    fn (Builder $query) => $query->whereDate('operation_date', '<=', $filter->dateTo),
);
$query->when(
    $filter->categoryId !== null,
    fn (Builder $query) => $query->where('expense_category_id', $filter->categoryId),
);

$paginator = $query
    ->orderByDesc('operation_date')
    ->orderByDesc('id')
    ->paginate(perPage: $filter->perPage, page: $filter->page);
```

Фильтровать collection после `get()` запрещено. Relation загружать одним
запросом через eager loading, чтобы избежать N+1.

### Routes

`app/Modules/Accounting/Presentation/Http/routes.php`:

```php
<?php

declare(strict_types=1);

use App\Modules\Accounting\Presentation\Http\Controllers\ExpenseCategoryController;
use App\Modules\Accounting\Presentation\Http\Controllers\OperationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:web')->group(function (): void {
    Route::apiResource('expense-categories', ExpenseCategoryController::class)
        ->except('show')
        ->parameters(['expense-categories' => 'id']);

    Route::apiResource('operations', OperationController::class)
        ->parameters(['operations' => 'id']);
});
```

Ограничить ID числом через `whereNumber('id')` либо глобальный pattern.

### Отображение исключений

Domain/Application не знают HTTP. В `bootstrap/app.php` зарегистрировать
отображение:

```php
$exceptions->render(function (ExpenseCategoryInUse $exception, Request $request) {
    if (! $request->is('api/*')) {
        return null;
    }

    return response()->json([
        'message' => 'Категория используется операциями и не может быть удалена.',
    ], 409);
});
```

Аналогично:

- отсутствующая операция/категория → `404`;
- дубликат normalized category name → `422`, поле `name`;
- неизвестная категория в фильтре/операции → `422`, поле `categoryId`;
- неверный диапазон → `422`;
- неожиданные исключения → `500` без stack trace в production.

## Тесты

Feature tests должны покрыть:

- `401` для гостя на каждом route;
- полный CRUD категорий;
- trim/normalization и дубликат category name;
- `409` при удалении используемой категории;
- полный CRUD операций;
- расход без категории и неизвестная категория;
- приход без категории;
- сумма всегда возвращается строкой с двумя знаками;
- каждый фильтр отдельно и все фильтры вместе;
- включительные границы;
- `dateFrom > dateTo`;
- `perPage` по умолчанию и максимум;
- переход между страницами;
- стабильная сортировка при одинаковой дате;
- `404`, `409`, `422` в едином JSON-формате;
- отсутствие N+1 для списка.

Проверка ожидаемого ответа:

```php
$response->assertOk()->assertJsonStructure([
    'data' => [[
        'id',
        'operationDate',
        'type',
        'amount',
        'description',
        'category',
        'note',
    ]],
    'meta' => ['currentPage', 'perPage', 'lastPage', 'total'],
]);
```

## Проверки

```bash
php artisan route:list --path=api
php artisan test --filter=ExpenseCategoryApi
php artisan test --filter=OperationApi
vendor/bin/pint --test
```

## Результат

SPA получает закрытый и предсказуемый API с точными денежными строками,
комбинируемыми SQL-фильтрами, пагинацией и стабильными ошибками.

## Критерии готовности

- все endpoints защищены `auth:web` и CSRF;
- CRUD работает только через application handlers;
- список фильтруется и пагинируется в MySQL;
- API не раскрывает внутренние колонки;
- деньги возвращаются строками;
- используемая категория возвращает `409`;
- feature tests всех endpoints и ошибок проходят.
