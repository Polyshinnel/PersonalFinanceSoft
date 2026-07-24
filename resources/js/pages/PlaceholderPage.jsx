import { Paper, Stack, Text, Title } from '@mantine/core';

export function PlaceholderPage({ title, description = 'Раздел находится в разработке.' }) {
    return <Paper withBorder p="xl" radius="md"><Stack><Title order={1}>{title}</Title><Text c="dimmed">{description}</Text></Stack></Paper>;
}
