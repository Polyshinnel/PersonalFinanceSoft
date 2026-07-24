import { Button, Group, MultiSelect, Paper, Select } from '@mantine/core';
import { DateInput } from '@mantine/dates';
import { IconFilter, IconRefresh } from '@tabler/icons-react';
import { useEffect, useState } from 'react';
import { useCategories } from '../../entities/expense-category/CategoriesContext';

const emptyFilters = { dateFrom: '', dateTo: '', categoryIds: [], type: '' };

export function OperationFilters({ values, onApply, onReset }) {
    const [draft, setDraft] = useState(values);
    const { categories } = useCategories();
    useEffect(() => setDraft(values), [values]);
    const setValue = (field, value) => setDraft((current) => ({ ...current, [field]: value }));

    return <Paper withBorder radius="md" p="md">
        <Group align="end" gap="md">
            <MultiSelect
                label="Категории"
                placeholder="Все категории"
                searchable
                clearable
                nothingFoundMessage="Категории не найдены"
                data={categories.map((item) => ({ value: String(item.id), label: item.name }))}
                value={draft.categoryIds}
                onChange={(categoryIds) => setValue('categoryIds', categoryIds)}
                w={{ base: '100%', sm: 260 }}
            />
            <DateInput label="С" placeholder="Выберите дату" valueFormat="DD.MM.YYYY" clearable value={draft.dateFrom || null} onChange={(dateFrom) => setValue('dateFrom', dateFrom || '')} w={{ base: '100%', xs: 170 }} />
            <DateInput label="По" placeholder="Выберите дату" valueFormat="DD.MM.YYYY" clearable value={draft.dateTo || null} onChange={(dateTo) => setValue('dateTo', dateTo || '')} w={{ base: '100%', xs: 170 }} />
            <Select label="Тип операции" data={[{ value: '', label: 'Все' }, { value: 'expense', label: 'Расход' }, { value: 'income', label: 'Приход' }]} value={draft.type} onChange={(type) => setValue('type', type || '')} w={{ base: '100%', xs: 170 }} />
            <Button leftSection={<IconFilter size={16} />} onClick={() => onApply(draft)}>Фильтр</Button>
            <Button variant="default" leftSection={<IconRefresh size={16} />} onClick={() => { setDraft(emptyFilters); onReset(); }}>Сброс</Button>
        </Group>
    </Paper>;
}
