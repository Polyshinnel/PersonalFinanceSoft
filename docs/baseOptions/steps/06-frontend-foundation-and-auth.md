# Шаг 6. Создать основу frontend и авторизацию SPA

## Цель

Разделить React SPA на публичную и закрытую зоны, реализовать API client,
инициализацию сессии, login, protected routes, адаптивный AppShell и logout.

## Входные условия и контракт

- auth endpoints шага 3 готовы;
- Blade содержит `<meta name="csrf-token" content="{{ csrf_token() }}">`;
- frontend остается на JSX, потому что текущий entry point —
  `resources/js/app.jsx`;
- same-origin API использует cookies и Laravel CSRF;
- после `401` закрытая часть очищает auth state и сохраняет исходный URL.

Перевод проекта на TypeScript, если он нужен, следует выполнить отдельным
предварительным изменением. Не смешивать массовую миграцию JS→TS с этим шагом.

## Зависимости

Добавить runtime packages:

```bash
npm install react-router-dom @mantine/form @mantine/dates dayjs @tabler/icons-react
```

Добавить тестовые packages:

```bash
npm install --save-dev vitest jsdom @testing-library/react @testing-library/jest-dom @testing-library/user-event msw
```

В `package.json` добавить:

```json
{
  "scripts": {
    "test": "vitest run",
    "test:watch": "vitest",
    "build": "vite build",
    "dev": "vite"
  }
}
```

## Структура

```text
resources/js/
├── app.jsx
├── router/{AppRouter,ProtectedRoute}.jsx
├── layouts/{AuthLayout,AppLayout}.jsx
├── pages/{LoginPage,DashboardPage,OperationsPage,UsersPage,ExpenseCategoriesPage}/
├── features/auth/
│   ├── AuthContext.jsx
│   └── authApi.js
└── shared/
    ├── api/{client,ApiError}.js
    └── components/FullScreenLoader.jsx
```

## Код, который требуется реализовать

### API client

`resources/js/shared/api/client.js`:

```js
import { ApiError } from './ApiError';

const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

export async function apiRequest(path, options = {}) {
    const method = (options.method ?? 'GET').toUpperCase();
    const hasBody = options.body !== undefined;
    const headers = new Headers(options.headers);

    headers.set('Accept', 'application/json');

    if (hasBody && !headers.has('Content-Type')) {
        headers.set('Content-Type', 'application/json');
    }

    if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
        headers.set('X-CSRF-TOKEN', csrfToken());
    }

    const response = await fetch(path, {
        ...options,
        method,
        headers,
        credentials: 'same-origin',
    });

    if (response.status === 204) {
        return null;
    }

    const payload = await response.json().catch(() => null);

    if (!response.ok) {
        throw new ApiError(response.status, payload);
    }

    return payload;
}
```

`ApiError` хранит `status`, `message`, `errors`, но не показывает пользователю
сырое тело ответа или stack trace.

### AuthContext

Состояния: `loading`, `authenticated`, `guest`.

```jsx
export function AuthProvider({ children }) {
    const [status, setStatus] = useState('loading');
    const [user, setUser] = useState(null);

    const refresh = useCallback(async () => {
        try {
            const response = await apiRequest('/api/auth/me');
            setUser(response.data);
            setStatus('authenticated');
        } catch (error) {
            if (error instanceof ApiError && error.status === 401) {
                setUser(null);
                setStatus('guest');
                return;
            }

            throw error;
        }
    }, []);

    useEffect(() => {
        refresh().catch(() => {
            setUser(null);
            setStatus('guest');
        });
    }, [refresh]);

    const login = async (email, password) => {
        const response = await apiRequest('/api/auth/login', {
            method: 'POST',
            body: JSON.stringify({ email, password }),
        });
        setUser(response.data);
        setStatus('authenticated');
    };

    const logout = async () => {
        await apiRequest('/api/auth/logout', { method: 'POST' });
        setUser(null);
        setStatus('guest');
    };

    return (
        <AuthContext.Provider value={{ status, user, login, logout, refresh }}>
            {children}
        </AuthContext.Provider>
    );
}
```

Не хранить профиль или auth token в `localStorage`. Источник истины — защищенная
server-side session/remember cookie.

Для последующих `401` API client должен вызывать зарегистрированный auth
callback или общий event. Callback очищает пользователя и переводит на
`/login?returnTo=<current path>`. Не запускать redirect при исходном
`GET /api/auth/me` во время bootstrap: этим управляет router.

### ProtectedRoute

```jsx
export function ProtectedRoute() {
    const { status } = useAuth();
    const location = useLocation();

    if (status === 'loading') {
        return <FullScreenLoader />;
    }

    if (status === 'guest') {
        const returnTo = `${location.pathname}${location.search}`;

        return (
            <Navigate
                to={`/login?returnTo=${encodeURIComponent(returnTo)}`}
                replace
            />
        );
    }

    return <Outlet />;
}
```

Параметр `returnTo` разрешает только внутренний путь, начинающийся с `/` и не
начинающийся с `//`, чтобы исключить open redirect.

### Router

```jsx
const router = createBrowserRouter([
    {
        path: '/login',
        element: <AuthLayout />,
        children: [{ index: true, element: <LoginPage /> }],
    },
    {
        element: <ProtectedRoute />,
        children: [{
            element: <AppLayout />,
            children: [
                { index: true, element: <Navigate to="/dashboard" replace /> },
                { path: '/dashboard', element: <DashboardPage /> },
                { path: '/operations', element: <OperationsPage /> },
                { path: '/settings/users', element: <UsersPage /> },
                {
                    path: '/settings/expense-categories',
                    element: <ExpenseCategoriesPage />,
                },
                { path: '*', element: <NotFoundPage /> },
            ],
        }],
    },
]);
```

`app.jsx` импортирует Mantine styles, dates styles и монтирует providers:

```jsx
createRoot(document.getElementById('app')).render(
    <React.StrictMode>
        <MantineProvider defaultColorScheme="light">
            <AuthProvider>
                <RouterProvider router={router} />
            </AuthProvider>
        </MantineProvider>
    </React.StrictMode>,
);
```

### LoginPage

Реализовать Mantine form с полями email/password:

- password input имеет show/hide control;
- submit disabled/loading во время запроса;
- `422 errors` связываются с полями;
- неверные credentials показываются общим сообщением;
- повторный submit блокируется;
- при уже authenticated состоянии выполнить redirect на `/dashboard`;
- после успеха перейти на безопасный `returnTo` либо `/dashboard`.

Схема submit:

```jsx
const handleSubmit = form.onSubmit(async (values) => {
    setSubmitting(true);

    try {
        await login(values.email, values.password);
        navigate(getSafeReturnTo(searchParams) ?? '/dashboard', { replace: true });
    } catch (error) {
        if (error instanceof ApiError && error.status === 422) {
            form.setErrors(firstMessages(error.errors));
        } else {
            setGeneralError('Не удалось выполнить вход. Попробуйте еще раз.');
        }
    } finally {
        setSubmitting(false);
    }
});
```

### AppLayout

Использовать Mantine `AppShell`:

- navbar слева на desktop;
- burger и overlay/navbar на малых экранах;
- ссылки «Дашборд» и «Операции»;
- раскрываемые «Настройки» с «Пользователи» и «Категории трат»;
- active state определяется через `useLocation`;
- settings автоматически раскрыты на `/settings/*`;
- состояние не сбрасывается при обычных переходах;
- внизу имя/email текущего пользователя и кнопка logout;
- после logout переход на `/login`.

В `<Outlet />` находится только рабочая область, страницы не дублируют shell.

## Тесты

Настроить Vitest с `environment: 'jsdom'`, setup для `jest-dom` и MSW server.

Покрыть:

- `ProtectedRoute`: loader, authenticated outlet, guest redirect + `returnTo`;
- bootstrap auth: `200`, `401`, network error;
- login: поля, show/hide, `422`, loading, защита от double submit, redirect;
- уже авторизованный пользователь не остается на `/login`;
- logout очищает state;
- nav active state;
- «Настройки» раскрываются на вложенном URL;
- mobile burger открывает и закрывает navbar;
- произвольный `401` закрытого API возвращает на login.

## Проверки

```bash
npm test
npm run build
php artisan test --filter=Auth
```

Вручную обновить браузер на каждом закрытом URL и убедиться, что сервер
возвращает SPA только авторизованному пользователю, а frontend восстанавливает
точный route.

## Результат

SPA имеет единый auth lifecycle, защищенные routes, понятный login и адаптивную
навигацию. Страницы предметной области пока могут быть placeholders.

## Критерии готовности

- при bootstrap нет краткого показа закрытого интерфейса гостю;
- `401` переводит в guest state;
- login возвращает пользователя на исходный внутренний URL;
- logout закрывает SPA и API;
- navbar адаптивен и active state соответствует URL;
- auth state не хранится в browser storage;
- frontend tests и production build проходят.
