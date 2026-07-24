# Шаг 9. Выполнить финальную проверку и подготовить релиз

## Цель

Доказать воспроизводимость MVP на чистой базе, прогнать все уровни тестов,
проверить production build и документировать запуск. Этот шаг не добавляет
новые продуктовые функции.

## Входные условия

- шаги 0–8 завершены, тесты запускаются только в изолированном контуре шага 8;
- решения MVP имеют зафиксированную версию;
- доступны тестовые MySQL 8.4 и Redis;
- production-подобная конфигурация использует HTTPS и secure cookies;
- нет известных незавершенных миграций.

## Границы шага

Исправления найденных дефектов входят в шаг. Новые роли, показатели dashboard,
счета, бюджеты, валюты и soft delete не входят и оформляются отдельным планом.

## Код и конфигурация, которые требуется добавить

### Команды frontend quality gate

Если еще не сделано, добавить в `package.json`:

```json
{
  "scripts": {
    "test": "vitest run",
    "test:watch": "vitest",
    "build": "vite build",
    "e2e": "playwright test"
  }
}
```

Установить Playwright как dev dependency и браузер для CI:

```bash
npm install --save-dev @playwright/test
npx playwright install --with-deps chromium
```

### Playwright config

`playwright.config.js`:

```js
import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: false,
    retries: process.env.CI ? 2 : 0,
    use: {
        baseURL: process.env.E2E_BASE_URL ?? 'http://127.0.0.1:18089',
        trace: 'on-first-retry',
    },
    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
        },
    ],
});
```

Не запускать несколько workers на одной общей БД без изоляции fixture data.

### E2E smoke test

`tests/e2e/finance-flow.spec.js`:

```js
import { expect, test } from '@playwright/test';

test('основной сценарий учета и logout', async ({ page }) => {
    const unique = Date.now().toString();
    const category = `E2E Категория ${unique}`;
    const description = `E2E Операция ${unique}`;

    await page.goto('/login');
    await page.getByLabel('Email').fill(process.env.E2E_USER_EMAIL);
    await page.getByLabel('Пароль').fill(process.env.E2E_USER_PASSWORD);
    await page.getByRole('button', { name: 'Войти' }).click();

    await expect(page).toHaveURL(/\/dashboard$/);

    await page.goto('/settings/expense-categories');
    await page.getByRole('button', { name: 'Добавить категорию' }).click();
    await page.getByLabel('Название').fill(category);
    await page.getByRole('button', { name: 'Сохранить' }).click();
    await expect(page.getByText(category)).toBeVisible();

    await page.goto('/operations');
    await page.getByRole('button', { name: 'Добавить операцию' }).click();
    await page.getByLabel('Тип').click();
    await page.getByRole('option', { name: 'Расход' }).click();
    await page.getByLabel('Сумма').fill('1250.00');
    await page.getByLabel('Описание').fill(description);
    await page.getByLabel('Категория').click();
    await page.getByRole('option', { name: category }).click();
    await page.getByRole('button', { name: 'Сохранить' }).click();

    await expect(page.getByText(description)).toBeVisible();

    // Применить фильтр категории и убедиться, что операция остается в выдаче.
    await page.getByLabel('Категория фильтра').click();
    await page.getByRole('option', { name: category }).click();
    await page.getByRole('button', { name: 'Применить' }).click();
    await expect(page.getByText(description)).toBeVisible();

    await page.getByRole('button', { name: 'Выйти' }).click();
    await page.goto('/operations');
    await expect(page).toHaveURL(/\/login/);
});
```

Точные accessible names синхронизировать с фактическим UI. Fixture-пользователя
создавать отдельной test setup командой без вывода пароля в CI log. После теста
удалять только записи с уникальным E2E marker либо пересоздавать отдельную
тестовую БД.

### README

Добавить в `README.md`:

- требования PHP/Node/MySQL/Redis;
- настройку `.env`;
- команды install/build;
- применение миграций;
- интерактивное создание первого пользователя;
- запуск backend и Vite;
- команды backend/frontend/E2E tests;
- production requirements для HTTPS/cookies;
- принятые ограничения MVP.

Минимальный блок команд:

```bash
composer install
npm install
php artisan migrate
php artisan finance:user:create
composer run dev

docker compose exec app php artisan test
npm test
npm run build
npm run e2e
```

Не публиковать реальные credentials или содержимое `.env`.

## Порядок проверки

### 1. Статическое качество

```bash
vendor/bin/pint --test
git diff --check
```

Запустить PHPStan/Psalm только если один из них уже подключен и настроен. Не
добавлять статический анализатор в финальном шаге без отдельного согласования.

### 2. Backend tests

```bash
docker compose exec app php artisan test
```

Отдельно убедиться, что выполнены:

- Domain/Application unit;
- console feature;
- auth feature;
- Accounting API feature;
- repository integration на MySQL.

### 3. Чистая MySQL

В изолированном тестовом контуре шага 8:

```bash
docker compose exec app \
    php artisan migrate:fresh --env=testing
docker compose exec app \
    php artisan migrate:rollback --env=testing
docker compose exec app \
    php artisan migrate --env=testing
```

Не выполнять `migrate:fresh` без `--env=testing`. Laravel загружает
`.env.testing`, а guard проверяет `APP_ENV=testing`,
`TEST_CONTOUR_ID=finance-soft-testing` и точное имя БД
`finance_soft_testing`.

### 4. Frontend

```bash
npm test
npm run build
```

Production bundle не должен содержать секретов, `.env` server values или
source maps, если они запрещены политикой deploy.

### 5. E2E

Запустить приложение с отдельными test credentials и БД:

```bash
npm run e2e
```

Smoke test должен создать категорию, создать операцию, найти ее фильтром,
выйти и подтвердить блокировку `/operations`.

### 6. Ручная security/browser проверка

- прямые закрытые SPA URL для гостя ведут на login;
- закрытые API дают JSON `401`;
- session ID меняется после login;
- remember cookie истекает примерно через 183 дня;
- cookie имеет `HttpOnly`, `SameSite=Lax`, а в production `Secure`;
- logout удаляет remember cookie;
- password, cookie и CSRF token отсутствуют в логах;
- `429` появляется после превышения login limit.

### 7. Ручная UX проверка

- desktop и mobile sidebar;
- keyboard/focus в modal и drawer;
- длинные тексты в таблице;
- пустая БД и фильтр без результатов;
- удаление последней записи страницы;
- обновление страницы с query filters;
- ошибка `409` используемой категории;
- даты не сдвигаются из-за timezone;
- суммы с копейками отображаются без округления.

## Матрица приемки

| Область | Обязательное доказательство |
| --- | --- |
| CLI | console feature test создания, отмены и хеширования |
| Auth | feature tests `401`, regeneration, 183-day cookie, logout |
| Domain | unit tests инвариантов денег, типа, категории и периода |
| Database | миграции и constraints на MySQL 8.4 |
| API | CRUD, filters, pagination, `404/409/422` |
| Frontend | Vitest/RTL tests состояний и форм |
| User flow | Playwright smoke |
| Deployability | успешный `npm run build` и обновленный README |

## Результат

Релиз можно развернуть на чистой БД по README, все автоматические gates
проходят, а основной пользовательский сценарий подтвержден в браузере.

## Критерии готовности

- все backend, frontend и E2E tests зеленые;
- Pint и `git diff --check` не находят проблем;
- миграции проверены на чистой MySQL 8.4;
- production frontend build успешен;
- ручные security и responsive проверки завершены;
- README позволяет новому разработчику запустить проект;
- все 14 критериев приемки исходного `BasePlan.md` подтверждены тестом либо
  зафиксированной ручной проверкой;
- известные ограничения вынесены в отдельный backlog, а не скрыты.
