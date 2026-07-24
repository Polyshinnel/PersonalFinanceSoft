# Шаг 7. Реализовать прикладные страницы

## Цель

Завершить пользовательский сценарий MVP: dashboard-заготовка, список и CRUD
операций, управление категориями и read-only список пользователей.

## Входные условия и контракт

- frontend router, AuthContext и AppLayout шага 6 готовы;
- Accounting API шага 5 и Users API шага 3 готовы;
- деньги приходят и уходят decimal-строками;
- дата API имеет формат `YYYY-MM-DD`;
- фильтры списка хранятся в query string;
- приложение не выполняет финансовые расчеты через JS `number`.

## Структура

```text
resources/js/
├── pages/
│   ├── DashboardPage/DashboardPage.jsx
│   ├── OperationsPage/OperationsPage.jsx
│   ├── UsersPage/UsersPage.jsx
│   └── ExpenseCategoriesPage/ExpenseCategoriesPage.jsx
├── features/
│   ├── operation-filters/OperationFilters.jsx
│   ├── operation-form/OperationForm.jsx
│   └── category-form/CategoryForm.jsx
├── entities/
│   ├── operation/api.js
│   ├── expense-category/{api,CategoriesContext}.jsx
│   └── user/api.js
└── shared/
    ├── components/{ConfirmDelete,ErrorState,EmptyState}.jsx
    └── formatters/{date,money}.js
```

## Код, который требуется реализовать

### API modules

Transport-вызовы вынести из компонентов:

```js
export function getOperations(params, signal) {
    const query = new URLSearchParams();

    Object.entries(params).forEach(([key, value]) => {
        if (value !== '' && value !== null && value !== undefined) {
            query.set(key, String(value));
        }
    });

    return apiRequest(`/api/operations?${query.toString()}`, { signal });
}

export function createOperation(data) {
    return apiRequest('/api/operations', {
        method: 'POST',
        body: JSON.stringify(data),
    });
}

export function updateOperation(id, data) {
    return apiRequest(`/api/operations/${id}`, {
        method: 'PUT',
        body: JSON.stringify(data),
    });
}

export function deleteOperation(id) {
    return apiRequest(`/api/operations/${id}`, { method: 'DELETE' });
}
```

Аналогичные маленькие modules создать для категорий и пользователей. Компонент
не должен знать заголовки, CSRF и разбор ошибок fetch.

### Точное форматирование денег и даты

Не передавать decimal-строку в `Number()` или `parseFloat()`:

```js
export function formatRub(amount, type) {
    const [whole, fraction = '00'] = amount.split('.');
    const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, '\u00a0');
    const sign = type === 'income' ? '+' : '−';

    return `${sign}${grouped},${fraction.padEnd(2, '0')}\u00a0₽`;
}

export function formatOperationDate(value) {
    const [year, month, day] = value.split('-');

    return `${day}.${month}.${year}`;
}
```

Так календарная дата не сдвигается часовым поясом, а копейки не проходят через
binary float.

### DashboardPage

```jsx
const cards = [
    'Свободный остаток средств',
    'Базовые расходы семьи за месяц',
    'Приход денег за месяц',
    'Сколько заложить на обязательные траты',
    'Сколько отложить на отпуск',
    'Сколько отложить на вклад',
];

export function DashboardPage() {
    return (
        <Stack>
            <Title order={1}>Дашборд</Title>
            <SimpleGrid cols={{ base: 1, sm: 2, lg: 3 }}>
                {cards.map((title) => (
                    <Card key={title} withBorder>
                        <Text fw={600}>{title}</Text>
                        <Text c="dimmed" size="sm" mt="sm">
                            Расчет будет добавлен позже
                        </Text>
                    </Card>
                ))}
            </SimpleGrid>
        </Stack>
    );
}
```

Не создавать dashboard endpoint и не показывать фиктивные суммы.

### Состояние фильтров OperationsPage

Разделить:

- `draftFilters` — значения в полях;
- applied filters — значения из `useSearchParams`;
- `page` — также в URL.

При «Применить» записать непустые `dateFrom`, `dateTo`, `categoryId` и сбросить
`page=1`. При «Сбросить» удалить эти параметры и страницу. Не отправлять запрос
на каждый ввод символа.

```js
function applyFilters(values, setSearchParams) {
    const next = new URLSearchParams();

    ['dateFrom', 'dateTo', 'categoryId'].forEach((key) => {
        if (values[key]) next.set(key, values[key]);
    });

    setSearchParams(next);
}
```

При изменении URL эффект загружает данные. Каждый effect создает
`AbortController` и отменяет предыдущий запрос:

```jsx
useEffect(() => {
    const controller = new AbortController();
    setState((current) => ({ ...current, loading: true, error: null }));

    getOperations(appliedParams, controller.signal)
        .then((result) => setState({
            data: result.data,
            meta: result.meta,
            loading: false,
            error: null,
        }))
        .catch((error) => {
            if (error.name !== 'AbortError') {
                setState((current) => ({ ...current, loading: false, error }));
            }
        });

    return () => controller.abort();
}, [searchParams.toString()]);
```

На практике вычислить стабильную строку query до dependency array, чтобы не
создавать лишних запросов.

### Таблица операций

Колонки:

- дата;
- сумма с цветом income/expense и знаком;
- описание с ellipsis/tooltip;
- категория или «Без категории»;
- примечание с ellipsis/tooltip;
- кнопки изменить/удалить.

Обязательные состояния:

- skeleton во время первой загрузки;
- отдельный empty state для пустой базы;
- отдельный empty state «По фильтрам ничего не найдено»;
- retry при ошибке;
- горизонтальный scroll на узком экране;
- server pagination из `meta`.

После update/create перезапросить текущую выборку. После удаления:

```js
if (state.data.length === 1 && currentPage > 1) {
    setPage(currentPage - 1);
} else {
    reload();
}
```

Удаление всегда требует подтверждения с описанием конкретной операции.

### Форма операции

Открывать в modal на desktop и drawer на малом экране. Поля:

- `operationDate`;
- `type`;
- `amount`;
- `description`;
- `categoryId`;
- `note`.

Для суммы использовать строковый input:

```jsx
<TextInput
    label="Сумма"
    inputMode="decimal"
    placeholder="0.00"
    {...form.getInputProps('amount')}
/>
```

Не использовать состояние типа `number`. Перед submit допустимо заменить
запятую на точку и проверить строковый regexp, но финальная валидация остается
на backend.

При `type=expense` категория обязательна. При `income` доступно значение «Без
категории». Ошибки `422` связываются с соответствующими полями через
`form.setErrors`. Submit блокируется на время запроса.

При edit загружать имеющуюся DTO либо использовать данные текущей строки, если
они содержат все поля. Не преобразовывать дату через UTC.

### Общий список категорий

Создать `CategoriesProvider`/`useCategories`, который:

- загружает категории один раз для фильтра и формы;
- предоставляет `loading`, `error`, `categories`, `refresh`;
- после create/rename/delete вызывает `refresh`;
- не хранит устаревшие копии отдельно в каждой странице.

### ExpenseCategoriesPage

Реализовать:

- таблицу/список `name`;
- кнопку добавления;
- компактную modal-форму создания и переименования;
- trim перед submit;
- inline duplicate error;
- confirm delete;
- понятное уведомление при `409`;
- disabled actions во время запроса.

Обработка конфликта:

```js
if (error instanceof ApiError && error.status === 409) {
    notifications.show({
        color: 'red',
        title: 'Категория не удалена',
        message: 'Категория используется операциями. Сначала перенесите операции.',
    });
}
```

Если используются Mantine notifications, добавить `@mantine/notifications`,
его styles и `<Notifications />`. Если новую зависимость добавлять не нужно,
показать `Alert` внутри страницы.

### UsersPage

Загрузить `/api/users` и показать:

- имя;
- email;
- дату создания в локали `ru-RU`;
- текст `Новые пользователи создаются командой php artisan finance:user:create`.

Никаких edit/delete/reset-password controls в MVP. Компонент отображает
loading, error, empty и data states.

## Component tests

MSW handlers должны проверять:

- dashboard содержит все шесть карточек и не содержит выдуманных сумм;
- фильтры читаются из URL;
- «Применить» меняет URL и делает один запрос;
- «Сбросить» очищает URL;
- фильтры сохраняются после remount;
- таблица различает loading, base empty, filtered empty, error и data;
- пагинация меняет `page`;
- удаление последней строки переводит на предыдущую страницу;
- create/update operation отправляет amount строкой;
- `422` формы привязывается к полям;
- CRUD категорий обновляет общий category cache;
- `409` показывает понятный текст;
- users page не рендерит секретные поля.

## Проверки

```bash
npm test
npm run build
php artisan test --filter=OperationApi
php artisan test --filter=ExpenseCategoryApi
```

Вручную проверить desktop и mobile:

- горизонтальный scroll таблицы;
- modal/drawer;
- длинные description/note;
- keyboard navigation и focus после закрытия dialog;
- прямую ссылку с комбинированными фильтрами.

## Результат

Пользователь может войти, управлять категориями и операциями, фильтровать
операции, просматривать пользователей и dashboard-заготовку.

## Критерии готовности

- все четыре страницы доступны из sidebar;
- dashboard содержит ровно шесть согласованных placeholders;
- фильтры периода и категории комбинируются и сохраняются в URL;
- CRUD операций сразу отражается в таблице;
- category mutations обновляют select в фильтре и форме;
- `409` и `422` имеют понятное отображение;
- денежные строки не преобразуются в JS float;
- loading/error/empty states и адаптивность реализованы;
- component tests и build проходят.
