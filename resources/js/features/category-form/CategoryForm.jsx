import { Button, Group, TextInput } from '@mantine/core';
import { useForm } from '@mantine/form';
import { ApiError } from '../../shared/api/ApiError';
export function CategoryForm({ category, onSubmit, onCancel }) { const form = useForm({ initialValues: { name: category?.name ?? '' } }); return <form onSubmit={form.onSubmit(async ({ name }) => { try { await onSubmit({ name: name.trim() }); } catch (error) { form.setFieldError('name', error instanceof ApiError && error.status === 422 ? error.errors.name : error.message); } })}><TextInput autoFocus label="Название" required {...form.getInputProps('name')} /><Group justify="flex-end" mt="md"><Button variant="default" type="button" onClick={onCancel}>Отмена</Button><Button type="submit">Сохранить</Button></Group></form>; }
