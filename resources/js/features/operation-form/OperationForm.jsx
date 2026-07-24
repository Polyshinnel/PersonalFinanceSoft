import { Button, Group, Select, Stack, TextInput, Textarea } from '@mantine/core';
import { useForm } from '@mantine/form';
import { useEffect } from 'react';
import { useCategories } from '../../entities/expense-category/CategoriesContext';
import { ApiError } from '../../shared/api/ApiError';

const blank = { operationDate: '', type: 'expense', amount: '', description: '', categoryId: '', note: '' };
export function OperationForm({ operation, onSubmit, onCancel }) {
    const form = useForm({ initialValues: blank });
    const { categories, loading } = useCategories();
    useEffect(() => form.setValues(operation ? { ...blank, ...operation, categoryId: operation.category?.id ? String(operation.category.id) : '' } : blank), [operation]);
    const submit = async (values) => {
        const amount = values.amount.replace(',', '.');
        if (!/^(?:0|[1-9]\d{0,12})(?:\.\d{1,2})?$/.test(amount)) { form.setFieldError('amount', 'Введите сумму в формате 0.00'); return; }
        try { await onSubmit({ ...values, amount, categoryId: values.categoryId ? Number(values.categoryId) : null }); } catch (error) {
            if (error instanceof ApiError && error.status === 422) form.setErrors(error.errors);
            else form.setErrors({ amount: error.message });
        }
    };
    return <form onSubmit={form.onSubmit(submit)}><Stack><TextInput label="Дата" type="date" required {...form.getInputProps('operationDate')} /><Select label="Тип" data={[{ value: 'expense', label: 'Расход' }, { value: 'income', label: 'Доход' }]} {...form.getInputProps('type')} /><TextInput label="Сумма" inputMode="decimal" placeholder="0.00" required {...form.getInputProps('amount')} /><TextInput label="Описание" required {...form.getInputProps('description')} /><Select label="Категория" placeholder={form.values.type === 'income' ? 'Без категории' : 'Выберите категорию'} clearable required={form.values.type === 'expense'} disabled={loading} data={categories.map((item) => ({ value: String(item.id), label: item.name }))} {...form.getInputProps('categoryId')} /><Textarea label="Примечание" {...form.getInputProps('note')} /><Group justify="flex-end"><Button variant="default" type="button" onClick={onCancel}>Отмена</Button><Button type="submit">Сохранить</Button></Group></Stack></form>;
}
