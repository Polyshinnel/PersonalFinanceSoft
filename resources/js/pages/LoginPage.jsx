import { Button, PasswordInput, Stack, Text, TextInput, Title } from '@mantine/core';
import { useForm } from '@mantine/form';
import { useState } from 'react';
import { Navigate, useNavigate, useSearchParams } from 'react-router-dom';
import { useAuth } from '../features/auth/AuthContext';
import { ApiError } from '../shared/api/ApiError';

export function getSafeReturnTo(searchParams) {
    const returnTo = searchParams.get('returnTo');
    return returnTo?.startsWith('/') && !returnTo.startsWith('//') ? returnTo : null;
}

function firstMessages(errors = {}) {
    return Object.fromEntries(Object.entries(errors).map(([field, messages]) => [field, messages[0]]));
}

export function LoginPage() {
    const { status, login } = useAuth();
    const [searchParams] = useSearchParams();
    const navigate = useNavigate();
    const [submitting, setSubmitting] = useState(false);
    const [generalError, setGeneralError] = useState('');
    const form = useForm({ initialValues: { email: '', password: '' }, validate: {
        email: (value) => (/^\S+@\S+$/.test(value) ? null : 'Введите корректный email'),
        password: (value) => (value ? null : 'Введите пароль'),
    } });

    if (status === 'authenticated') {
        return <Navigate to="/dashboard" replace />;
    }

    const handleSubmit = form.onSubmit(async (values) => {
        if (submitting) return;
        setSubmitting(true);
        setGeneralError('');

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

    return (
        <form onSubmit={handleSubmit} noValidate>
            <Stack>
                <div><Title order={1} size="h2">Вход</Title><Text c="dimmed" size="sm" mt={4}>Войдите в Finance Soft</Text></div>
                {generalError && <Text c="red" role="alert">{generalError}</Text>}
                <TextInput label="Email" type="email" autoComplete="email" disabled={submitting} {...form.getInputProps('email')} />
                <PasswordInput label="Пароль" autoComplete="current-password" disabled={submitting} {...form.getInputProps('password')} />
                <Button type="submit" loading={submitting} disabled={submitting}>Войти</Button>
            </Stack>
        </form>
    );
}
