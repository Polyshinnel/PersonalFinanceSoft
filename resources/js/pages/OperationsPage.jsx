import { ActionIcon, Button, Drawer, Group, Modal, Pagination, ScrollArea, Skeleton, Stack, Table, Text, Title, Tooltip } from '@mantine/core';
import { useMediaQuery } from '@mantine/hooks';
import { IconDownload, IconEdit, IconPlus, IconTrash, IconUpload } from '@tabler/icons-react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { createOperation, deleteOperation, getOperations, updateOperation } from '../entities/operation/api';
import { OperationFilters } from '../features/operation-filters/OperationFilters';
import { OperationForm } from '../features/operation-form/OperationForm';
import { ConfirmDelete } from '../shared/components/ConfirmDelete';
import { EmptyState, ErrorState } from '../shared/components/States';
import { formatOperationDate } from '../shared/formatters/date';
import { formatRub } from '../shared/formatters/money';

const filtersFrom = (params) => ({
    dateFrom: params.get('dateFrom') || '',
    dateTo: params.get('dateTo') || '',
    categoryIds: params.get('categoryIds')?.split(',').filter(Boolean) || [],
    type: params.get('type') || '',
});
export function OperationsPage() {
    const [searchParams, setSearchParams] = useSearchParams();
    const query = searchParams.toString();
    const applied = useMemo(() => filtersFrom(searchParams), [query]);
    const page = Number(searchParams.get('page') || 1);
    const [state, setState] = useState({ data: [], meta: null, loading: true, error: null });
    const [reloadKey, setReloadKey] = useState(0);
    const [editing, setEditing] = useState(null); const [deleting, setDeleting] = useState(null); const [saving, setSaving] = useState(false);
    const small = useMediaQuery('(max-width: 48em)');
    const reload = useCallback(() => setReloadKey((current) => current + 1), []);
    useEffect(() => { const controller = new AbortController(); setState((s) => ({ ...s, loading: true, error: null })); getOperations({ ...applied, page }, controller.signal).then((result) => setState({ data: result.data, meta: result.meta, loading: false, error: null })).catch((error) => { if (error.name !== 'AbortError') setState((s) => ({ ...s, loading: false, error })); }); return () => controller.abort(); }, [query, reloadKey]);
    const apply = (values) => { const next = new URLSearchParams(); Object.entries(values).forEach(([key, value]) => { if (value) next.set(key, value); }); setSearchParams(next); };
    const setPage = (nextPage) => { const next = new URLSearchParams(searchParams); if (nextPage === 1) next.delete('page'); else next.set('page', String(nextPage)); setSearchParams(next); };
    const save = async (values) => { setSaving(true); try { if (editing?.id) await updateOperation(editing.id, values); else await createOperation(values); setEditing(null); reload(); } finally { setSaving(false); } };
    const remove = async () => { if (!deleting) return; setSaving(true); try { await deleteOperation(deleting.id); setDeleting(null); if (state.data.length === 1 && page > 1) setPage(page - 1); else reload(); } finally { setSaving(false); } };
    const dialog = editing !== null && (small ? <Drawer opened onClose={() => setEditing(null)} title={editing.id ? 'Изменить операцию' : 'Новая операция'} position="bottom"><OperationForm operation={editing.id ? editing : null} onSubmit={save} onCancel={() => setEditing(null)} /></Drawer> : <Modal opened onClose={() => setEditing(null)} title={editing.id ? 'Изменить операцию' : 'Новая операция'} centered><OperationForm operation={editing.id ? editing : null} onSubmit={save} onCancel={() => setEditing(null)} /></Modal>);
    const filtered = Boolean(applied.dateFrom || applied.dateTo || applied.categoryIds.length || applied.type);
    return <Stack gap="lg"><Group justify="space-between" align="center"><Title order={1}>Операции</Title><Group gap="sm"><Button variant="default" leftSection={<IconUpload size={18} />}>Импорт</Button><Button variant="default" leftSection={<IconDownload size={18} />}>Экспорт</Button><Button leftSection={<IconPlus size={18} />} onClick={() => setEditing({})}>Создать</Button></Group></Group><OperationFilters values={applied} onApply={apply} onReset={() => setSearchParams(new URLSearchParams())} />
        {state.loading && !state.meta ? <Stack>{[1, 2, 3].map((i) => <Skeleton key={i} height={42} />)}</Stack> : state.error ? <ErrorState error={state.error} onRetry={reload} /> : state.data.length === 0 ? <EmptyState>{filtered ? 'По фильтрам ничего не найдено' : 'Операций пока нет'}</EmptyState> : <><ScrollArea><Table miw={1000} striped highlightOnHover><Table.Thead><Table.Tr><Table.Th>Дата операции</Table.Th><Table.Th>Тип операции</Table.Th><Table.Th>Сумма</Table.Th><Table.Th>Описание</Table.Th><Table.Th>Категория</Table.Th><Table.Th>Примечание</Table.Th><Table.Th /></Table.Tr></Table.Thead><Table.Tbody>{state.data.map((item) => <Table.Tr key={item.id}><Table.Td>{formatOperationDate(item.operationDate)}</Table.Td><Table.Td><Text c={item.type === 'income' ? 'teal' : 'red'} fw={500}>{item.type === 'income' ? 'Приход' : 'Расход'}</Text></Table.Td><Table.Td><Text c={item.type === 'income' ? 'teal' : 'red'} fw={600}>{formatRub(item.amount, item.type)}</Text></Table.Td><Table.Td><Tooltip label={item.description}><Text maw={220} truncate>{item.description}</Text></Tooltip></Table.Td><Table.Td>{item.category?.name ?? 'Без категории'}</Table.Td><Table.Td>{item.note ? <Tooltip label={item.note}><Text maw={200} truncate>{item.note}</Text></Tooltip> : '—'}</Table.Td><Table.Td><Group gap={4} wrap="nowrap"><ActionIcon variant="subtle" aria-label="Изменить" onClick={() => setEditing(item)}><IconEdit size={18} /></ActionIcon><ActionIcon color="red" variant="subtle" aria-label="Удалить" onClick={() => setDeleting(item)}><IconTrash size={18} /></ActionIcon></Group></Table.Td></Table.Tr>)}</Table.Tbody></Table></ScrollArea>{state.meta?.lastPage > 1 && <Group justify="space-between" mt="md"><Button variant="default" onClick={() => setPage(1)} disabled={page === 1}>В начало</Button><Pagination value={page} onChange={setPage} total={state.meta.lastPage} siblings={2} boundaries={0} /><Button variant="default" onClick={() => setPage(state.meta.lastPage)} disabled={page === state.meta.lastPage}>В конец</Button></Group>}</>}{dialog}<ConfirmDelete opened={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={remove} loading={saving}>Удалить операцию «{deleting?.description}»?</ConfirmDelete></Stack>;
}
