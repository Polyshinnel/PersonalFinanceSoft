import { ActionIcon, Alert, Button, Group, Modal, ScrollArea, Stack, Table, Text, TextInput, Title, Tooltip } from '@mantine/core';
import { IconEdit, IconPlus, IconSearch, IconTrash } from '@tabler/icons-react';
import { useMemo, useState } from 'react';
import { createExpenseCategory, deleteExpenseCategory, updateExpenseCategory } from '../entities/expense-category/api';
import { useCategories } from '../entities/expense-category/CategoriesContext';
import { CategoryForm } from '../features/category-form/CategoryForm';
import { ApiError } from '../shared/api/ApiError';
import { ConfirmDelete } from '../shared/components/ConfirmDelete';
import { EmptyState, ErrorState } from '../shared/components/States';

export function ExpenseCategoriesPage() {
    const { categories, loading, error, refresh } = useCategories();
    const [query, setQuery] = useState('');
    const [editing, setEditing] = useState(null);
    const [deleting, setDeleting] = useState(null);
    const [message, setMessage] = useState(null);

    const filteredCategories = useMemo(() => {
        const term = query.trim().toLocaleLowerCase();
        return term ? categories.filter((category) => category.name.toLocaleLowerCase().includes(term)) : categories;
    }, [categories, query]);

    const save = async (data) => {
        if (editing?.id) await updateExpenseCategory(editing.id, data); else await createExpenseCategory(data);
        setEditing(null);
        await refresh();
    };

    const remove = async () => {
        try {
            await deleteExpenseCategory(deleting.id);
            setDeleting(null);
            await refresh();
        } catch (e) {
            if (e instanceof ApiError && e.status === 409) setMessage('Категория используется операциями. Сначала перенесите операции.');
            else setMessage(e.message);
        }
    };

    return <Stack gap="lg">
        <Group justify="space-between" align="flex-end">
            <div>
                <Title order={1}>Категории трат</Title>
                <Text c="dimmed" size="sm" mt={4}>Управляйте категориями для учёта расходов</Text>
            </div>
            <Button leftSection={<IconPlus size={18} />} onClick={() => setEditing({})}>Добавить категорию</Button>
        </Group>
        {message && <Alert color="red" title="Категория не удалена" withCloseButton onClose={() => setMessage(null)}>{message}</Alert>}
        <TextInput
            value={query}
            onChange={(event) => setQuery(event.currentTarget.value)}
            leftSection={<IconSearch size={17} />}
            placeholder="Поиск по названию"
            aria-label="Поиск категорий трат"
        />
        {loading ? <Text>Загрузка…</Text> : error ? <ErrorState error={error} onRetry={refresh} /> : categories.length === 0 ? <EmptyState>Категорий пока нет</EmptyState> : filteredCategories.length === 0 ? <EmptyState>По вашему запросу ничего не найдено</EmptyState> : <ScrollArea>
            <Table miw={720} striped highlightOnHover verticalSpacing="sm">
                <Table.Thead>
                    <Table.Tr>
                        <Table.Th>Название</Table.Th>
                        <Table.Th><Text ta="right">Действия</Text></Table.Th>
                    </Table.Tr>
                </Table.Thead>
                <Table.Tbody>
                    {filteredCategories.map((item) => <Table.Tr key={item.id}>
                        <Table.Td><Text fw={600}>{item.name}</Text></Table.Td>
                        <Table.Td>
                            <Group justify="flex-end" gap={4} wrap="nowrap">
                                <Tooltip label="Переименовать">
                                    <ActionIcon variant="subtle" aria-label="Переименовать категорию" onClick={() => setEditing(item)}><IconEdit size={18} /></ActionIcon>
                                </Tooltip>
                                <Tooltip label="Удалить">
                                    <ActionIcon color="red" variant="subtle" aria-label="Удалить категорию" onClick={() => setDeleting(item)}><IconTrash size={18} /></ActionIcon>
                                </Tooltip>
                            </Group>
                        </Table.Td>
                    </Table.Tr>)}
                </Table.Tbody>
            </Table>
        </ScrollArea>}
        <Modal opened={editing !== null} onClose={() => setEditing(null)} title={editing?.id ? 'Переименовать категорию' : 'Новая категория'} centered>
            <CategoryForm category={editing?.id ? editing : null} onSubmit={save} onCancel={() => setEditing(null)} />
        </Modal>
        <ConfirmDelete opened={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={remove}>Удалить категорию «{deleting?.name}»?</ConfirmDelete>
    </Stack>;
}
