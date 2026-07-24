import { ActionIcon, Alert, Avatar, Badge, Button, Group, Modal, ScrollArea, Stack, Table, Text, TextInput, Title, Tooltip } from '@mantine/core';
import { IconEdit, IconPlus, IconSearch, IconTrash } from '@tabler/icons-react';
import { useEffect, useMemo, useState } from 'react';
import { createUser, deleteUser, getUsers, updateUser } from '../entities/user/api';
import { UserForm } from '../features/user-form/UserForm';
import { ConfirmDelete } from '../shared/components/ConfirmDelete';
import { EmptyState, ErrorState } from '../shared/components/States';

const formatDate = (date) => new Intl.DateTimeFormat('ru-RU', { dateStyle: 'medium' }).format(new Date(date));
const initials = (name) => name.split(/\s+/).map((part) => part[0]).join('').slice(0, 2).toUpperCase();

export function UsersPage() {
    const [state, setState] = useState({ data: [], loading: true, error: null });
    const [query, setQuery] = useState('');
    const [editing, setEditing] = useState(null);
    const [deleting, setDeleting] = useState(null);
    const [saving, setSaving] = useState(false);
    const [message, setMessage] = useState(null);
    const load = () => {
        setState((s) => ({ ...s, loading: true, error: null }));
        getUsers().then((result) => setState({ data: result.data, loading: false, error: null })).catch((error) => setState((s) => ({ ...s, loading: false, error })));
    };
    useEffect(() => { load(); }, []);
    const users = useMemo(() => {
        const term = query.trim().toLocaleLowerCase();
        return term ? state.data.filter((user) => `${user.name} ${user.email}`.toLocaleLowerCase().includes(term)) : state.data;
    }, [query, state.data]);
    const save = async (data) => {
        setSaving(true);
        try {
            if (editing?.id) await updateUser(editing.id, data); else await createUser(data);
            setEditing(null);
            await load();
        } finally { setSaving(false); }
    };
    const remove = async () => {
        setSaving(true);
        try { await deleteUser(deleting.id); setDeleting(null); await load(); } catch (error) { setMessage(error.message); } finally { setSaving(false); }
    };
    const isFiltered = query.trim().length > 0;

    return <Stack gap="lg"><Group justify="space-between" align="flex-end"><div><Title order={1}>Пользователи</Title><Text c="dimmed" size="sm" mt={4}>Управляйте доступом пользователей к системе</Text></div><Button leftSection={<IconPlus size={18} />} onClick={() => setEditing({})}>Добавить пользователя</Button></Group>{message && <Alert color="red" title="Не удалось удалить пользователя" withCloseButton onClose={() => setMessage(null)}>{message}</Alert>}<TextInput value={query} onChange={(event) => setQuery(event.currentTarget.value)} leftSection={<IconSearch size={17} />} placeholder="Поиск по имени или email" aria-label="Поиск пользователей" />{state.loading ? <Text>Загрузка…</Text> : state.error ? <ErrorState error={state.error} onRetry={load} /> : state.data.length === 0 ? <EmptyState>Пользователей пока нет</EmptyState> : users.length === 0 ? <EmptyState>По вашему запросу ничего не найдено</EmptyState> : <ScrollArea><Table miw={720} striped highlightOnHover verticalSpacing="sm"><Table.Thead><Table.Tr><Table.Th>Пользователь</Table.Th><Table.Th>Email</Table.Th><Table.Th>Создан</Table.Th><Table.Th><Text ta="right">Действия</Text></Table.Th></Table.Tr></Table.Thead><Table.Tbody>{users.map((user) => <Table.Tr key={user.id}><Table.Td><Group gap="sm" wrap="nowrap"><Avatar radius="xl" color="blue">{initials(user.name)}</Avatar><Text fw={600}>{user.name}</Text></Group></Table.Td><Table.Td><Badge variant="light" color="gray" fw={500}>{user.email}</Badge></Table.Td><Table.Td><Text size="sm" c="dimmed">{formatDate(user.createdAt)}</Text></Table.Td><Table.Td><Group justify="flex-end" gap={4} wrap="nowrap"><Tooltip label="Редактировать"><ActionIcon variant="subtle" aria-label="Редактировать пользователя" onClick={() => setEditing(user)}><IconEdit size={18} /></ActionIcon></Tooltip><Tooltip label="Удалить"><ActionIcon color="red" variant="subtle" aria-label="Удалить пользователя" onClick={() => setDeleting(user)}><IconTrash size={18} /></ActionIcon></Tooltip></Group></Table.Td></Table.Tr>)}</Table.Tbody></Table></ScrollArea>}<Modal opened={editing !== null} onClose={() => setEditing(null)} title={editing?.id ? 'Редактировать пользователя' : 'Новый пользователь'} centered><UserForm user={editing?.id ? editing : null} onSubmit={save} onCancel={() => setEditing(null)} /></Modal><ConfirmDelete opened={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={remove} loading={saving}>Удалить пользователя «{deleting?.name}»?</ConfirmDelete></Stack>;
}
