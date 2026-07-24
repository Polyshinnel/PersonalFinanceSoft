import { createBrowserRouter, Navigate, RouterProvider } from 'react-router-dom';
import { AppLayout } from '../layouts/AppLayout';
import { AuthLayout } from '../layouts/AuthLayout';
import { DashboardPage } from '../pages/DashboardPage';
import { ExpenseCategoriesPage } from '../pages/ExpenseCategoriesPage';
import { LoginPage } from '../pages/LoginPage';
import { NotFoundPage } from '../pages/NotFoundPage';
import { OperationsPage } from '../pages/OperationsPage';
import { UsersPage } from '../pages/UsersPage';
import { ProtectedRoute } from './ProtectedRoute';

const router = createBrowserRouter([
    { path: '/login', element: <AuthLayout />, children: [{ index: true, element: <LoginPage /> }] },
    {
        element: <ProtectedRoute />,
        children: [{ element: <AppLayout />, children: [
            { index: true, element: <Navigate to="/dashboard" replace /> },
            { path: '/dashboard', element: <DashboardPage /> },
            { path: '/operations', element: <OperationsPage /> },
            { path: '/settings/users', element: <UsersPage /> },
            { path: '/settings/expense-categories', element: <ExpenseCategoriesPage /> },
            { path: '*', element: <NotFoundPage /> },
        ] }],
    },
]);

export function AppRouter() { return <RouterProvider router={router} />; }
