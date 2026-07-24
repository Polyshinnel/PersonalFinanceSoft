import { Button, Group, PasswordInput, Stack, TextInput } from '@mantine/core';
import { useForm } from '@mantine/form';
import { ApiError } from '../../shared/api/ApiError';

export function UserForm({ user, onSubmit, onCancel }) {
    const isEditing = Boolean(user?.id);
    const form = useForm({ initialValues: { name: user?.name ?? '', email: user?.email ?? '', password: '' } });
    const submit = form.onSubmit(async (values) => {
        try {
            await onSubmit({ name: values.name.trim(), email: values.email.trim(), ...(values.password ? { password: values.password } : {}) });
        } catch (error) {
            if (error instanceof ApiError && error.status === 422) {
                Object.entries(error.errors).forEach(([field, messages]) => form.setFieldError(field, messages));
            } else {
                form.setFieldError('name', error.message);
            }
        }
    });

    return <form onSubmit={submit}><Stack gap="sm"><TextInput autoFocus label="Имя" required {...form.getInputProps('name')} /><TextInput label="Email" type="email" required {...form.getInputProps('email')} /><PasswordInput label={isEditing ? 'Новый пароль' : 'Пароль'} description={isEditing ? 'Оставьте пустым, чтобы не менять пароль' : 'Минимум 8 символов'} required={!isEditing} {...form.getInputProps('password')} /><Group justify="flex-end" mt="sm"><Button variant="default" type="button" onClick={onCancel}>Отмена</Button><Button type="submit">Сохранить</Button></Group></Stack></form>;
}
