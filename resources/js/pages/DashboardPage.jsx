import { Card, SimpleGrid, Stack, Text, Title } from '@mantine/core';
const cards = ['Свободный остаток средств', 'Базовые расходы семьи за месяц', 'Приход денег за месяц', 'Сколько заложить на обязательные траты', 'Сколько отложить на отпуск', 'Сколько отложить на вклад'];
export function DashboardPage() { return <Stack><Title order={1}>Дашборд</Title><SimpleGrid cols={{ base: 1, sm: 2, lg: 3 }}>{cards.map((title) => <Card key={title} withBorder><Text fw={600}>{title}</Text><Text c="dimmed" size="sm" mt="sm">Расчет будет добавлен позже</Text></Card>)}</SimpleGrid></Stack>; }
