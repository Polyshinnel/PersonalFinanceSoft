# Шаг 4. Реализовать Accounting Domain и базу данных

## Цель

Создать бизнес-таблицы, предметные типы и application use cases для категорий
и операций. Все предметные правила должны работать без HTTP и React.

## Входные условия и принятый контракт

План ниже использует рекомендуемые решения MVP:

- все пользователи работают с общим семейным набором данных;
- `type` равен `income` или `expense`;
- `amount` всегда положителен и передается decimal-строкой;
- категория обязательна для расхода и необязательна для прихода;
- используемая категория не удаляется;
- удаление физическое;
- валюта — RUB, дата операции не содержит времени.

Если `Decisions.md` содержит другие значения, до реализации изменить миграции,
инварианты и DTO этого файла.

## Границы шага

Шаг реализует Domain, Application и Eloquent adapters. Контроллеры, Form
Requests и публичный Accounting API относятся к шагу 5.

## Схема БД и миграции

Создать две миграции в `database/migrations`.

### `expense_categories`

```php
Schema::create('expense_categories', function (Blueprint $table): void {
    $table->id();
    $table->string('name', 120);
    $table->string('normalized_name', 120)->unique();
    $table->timestamps();
});
```

### `operations`

```php
Schema::create('operations', function (Blueprint $table): void {
    $table->id();
    $table->date('operation_date')->index();
    $table->string('type', 16);
    $table->decimal('amount', 15, 2);
    $table->string('description', 255);
    $table->foreignId('expense_category_id')
        ->nullable()
        ->constrained('expense_categories')
        ->restrictOnDelete();
    $table->text('note')->nullable();
    $table->timestamps();

    $table->index(
        ['expense_category_id', 'operation_date'],
        'operations_category_date_index',
    );
});

DB::statement(
    "ALTER TABLE operations
     ADD CONSTRAINT operations_type_check
     CHECK (type IN ('income', 'expense'))"
);
DB::statement(
    'ALTER TABLE operations
     ADD CONSTRAINT operations_amount_check
     CHECK (amount > 0)'
);
DB::statement(
    "ALTER TABLE operations
     ADD CONSTRAINT operations_expense_category_check
     CHECK (type = 'income' OR expense_category_id IS NOT NULL)"
);
```

В `down()` сначала удалить `operations`, затем `expense_categories`. Если
CHECK constraints создаются отдельными миграциями, их rollback должен явно
удалять constraints. Миграции проверить на MySQL 8.4; SQLite не является
единственной проверкой.

## Структура кода

```text
app/Modules/Accounting/
├── Domain/
│   ├── Entities/Operation.php
│   ├── Entities/ExpenseCategory.php
│   ├── Enums/OperationType.php
│   ├── Exceptions/
│   ├── Repositories/OperationRepository.php
│   ├── Repositories/ExpenseCategoryRepository.php
│   └── ValueObjects/{Money,OperationDate,CategoryName}.php
├── Application/
│   ├── Commands/{Create,Update,Delete}Operation/
│   ├── Commands/{Create,Rename,Delete}ExpenseCategory/
│   ├── Queries/ListOperations/
│   ├── Queries/ListExpenseCategories/
│   └── DTO/
└── Infrastructure/Persistence/Eloquent/
    ├── Models/{OperationModel,ExpenseCategoryModel}.php
    └── Repositories/
```

## Код, который требуется реализовать

### Тип и деньги

```php
enum OperationType: string
{
    case Income = 'income';
    case Expense = 'expense';
}
```

`Money` не принимает `float`:

```php
final readonly class Money
{
    public string $value;

    public function __construct(string $value)
    {
        $value = trim($value);

        if (! preg_match('/^(?:0|[1-9]\d{0,12})(?:\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException('Сумма должна быть положительным числом с двумя знаками.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $normalized = $whole.'.'.str_pad($fraction, 2, '0');

        if ($normalized === '0.00') {
            throw new InvalidArgumentException('Сумма не может быть нулевой.');
        }

        $this->value = $normalized;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
```

Максимум 13 цифр до точки соответствует `decimal(15,2)`. Арифметику будущего
дашборда выполнять через integer minor units или decimal library, но не
`(float)`.

### Дата

```php
final readonly class OperationDate
{
    public string $value;

    public function __construct(string $value)
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            throw new InvalidArgumentException('Дата должна иметь формат YYYY-MM-DD.');
        }

        $this->value = $value;
    }
}
```

### Нормализация категории

`CategoryName`:

- применяет `trim`;
- схлопывает повторные Unicode-пробелы в один;
- проверяет длину 1–120;
- формирует `normalizedName` через `mb_strtolower`;
- хранит display name отдельно от normalized name.

```php
$display = preg_replace('/\s+/u', ' ', trim($value));
$normalized = mb_strtolower($display);
```

Уникальный индекс `normalized_name` остается последней защитой от гонки.

### Entity операции

```php
final readonly class Operation
{
    public function __construct(
        public ?int $id,
        public OperationDate $date,
        public OperationType $type,
        public Money $amount,
        public string $description,
        public ?int $categoryId,
        public ?string $note,
    ) {
        if (trim($description) === '' || mb_strlen(trim($description)) > 255) {
            throw new InvalidArgumentException('Описание обязательно и не длиннее 255 символов.');
        }

        if ($type === OperationType::Expense && $categoryId === null) {
            throw new InvalidArgumentException('Для расхода категория обязательна.');
        }
    }
}
```

Entity должна сохранять `trim($description)` и превращать пустое примечание в
`null`. Для передаваемого `categoryId` handler проверяет существование
категории через repository до сохранения.

### Репозитории

```php
interface ExpenseCategoryRepository
{
    public function exists(int $id): bool;
    public function existsByNormalizedName(string $name, ?int $exceptId = null): bool;
    public function save(ExpenseCategory $category): ExpenseCategory;
    public function delete(int $id): void;
    /** @return list<ExpenseCategoryData> */
    public function list(): array;
}
```

```php
interface OperationRepository
{
    public function get(int $id): Operation;
    public function save(Operation $operation): Operation;
    public function delete(int $id): void;
    public function categoryIsUsed(int $categoryId): bool;
    public function paginate(OperationFilter $filter): OperationPage;
}
```

`OperationFilter` содержит `dateFrom`, `dateTo`, `categoryId`, `page`,
`perPage`. Конструктор проверяет:

- `dateFrom <= dateTo`;
- `page >= 1`;
- `1 <= perPage <= 100`.

### Application handlers

Реализовать отдельные command/query + handler:

- `CreateOperation`;
- `UpdateOperation`;
- `DeleteOperation`;
- `CreateExpenseCategory`;
- `RenameExpenseCategory`;
- `DeleteExpenseCategory`;
- `ListOperations`;
- `ListExpenseCategories`.

Шаблон создания операции:

```php
public function handle(CreateOperationCommand $command): OperationData
{
    $type = OperationType::from($command->type);
    $categoryId = $command->categoryId;

    if ($categoryId !== null && ! $this->categories->exists($categoryId)) {
        throw new ExpenseCategoryNotFound($categoryId);
    }

    $operation = new Operation(
        id: null,
        date: new OperationDate($command->operationDate),
        type: $type,
        amount: new Money($command->amount),
        description: trim($command->description),
        categoryId: $categoryId,
        note: trim($command->note ?? '') ?: null,
    );

    return OperationData::fromDomain($this->operations->save($operation));
}
```

Удаление категории:

```php
public function handle(DeleteExpenseCategoryCommand $command): void
{
    if (! $this->categories->exists($command->id)) {
        throw new ExpenseCategoryNotFound($command->id);
    }

    if ($this->operations->categoryIsUsed($command->id)) {
        throw new ExpenseCategoryInUse($command->id);
    }

    $this->categories->delete($command->id);
}
```

Infrastructure дополнительно переводит FK/unique constraint violation в те же
предметные исключения, защищая от гонки между проверкой и записью.

### Eloquent adapters

Модели объявить с явными `$table`, `$fillable` и casts:

```php
protected $fillable = [
    'operation_date',
    'type',
    'amount',
    'description',
    'expense_category_id',
    'note',
];

protected function casts(): array
{
    return [
        'operation_date' => 'date:Y-m-d',
        'amount' => 'decimal:2',
    ];
}
```

Не возвращать Eloquent model из repository. На границе преобразовывать ее в
Domain entity или Application DTO. Для списков разрешен отдельный query adapter,
который сразу строит read DTO без гидратации агрегатов.

В `AccountingServiceProvider::register()` связать repository interfaces с
Eloquent implementations.

## Тесты

### Domain/Application unit

- `Money`: `0`, отрицательные, float и >2 знаков отклоняются; `1` становится
  `1.00`;
- строгая проверка даты, включая несуществующие даты;
- нормализация и уникальность category name;
- расход без категории запрещен;
- приход без категории разрешен;
- отсутствующая категория запрещена;
- description trim/required/max length;
- пустой note становится `null`;
- используемая категория не удаляется;
- `dateFrom > dateTo` отклоняется;
- handlers не зависят от Laravel и тестируются fake repositories.

### Repository/MySQL integration

- миграции проходят с чистой MySQL 8.4 и откатываются;
- CHECK запрещает неверный type, сумму `<= 0` и расход без категории;
- FK запрещает неизвестную категорию и `restrictOnDelete`;
- normalized name уникален;
- decimal возвращается строкой без потери копеек;
- фильтры выполняются SQL и сортируют `operation_date DESC, id DESC`;
- конфликт constraint переводится в предметное исключение.

## Проверки

```bash
php artisan migrate:fresh --env=testing
php artisan test --testsuite=Unit
php artisan test --filter=AccountingRepository
vendor/bin/pint --test
```

Дополнительно:

```bash
rg 'Illuminate\\\\|App\\\\Models' app/Modules/Accounting/{Domain,Application}
```

Совпадений быть не должно.

## Результат

Предметные правила категорий и операций работают независимо от HTTP, MySQL
гарантирует основные ограничения, Eloquent остается внутри Infrastructure.

## Критерии готовности

- миграции применяются и откатываются на MySQL 8.4;
- деньги нигде не преобразуются в binary float;
- Domain запрещает некорректные операции до обращения к repository;
- БД повторяет критичные ограничения;
- используемая категория защищена от удаления;
- handlers возвращают DTO/entity, но не Eloquent models;
- unit и repository integration tests проходят.
