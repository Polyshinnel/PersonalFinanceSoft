import { Button, Stack, Text, Title } from '@mantine/core';
import { Link } from 'react-router-dom';
export function NotFoundPage() { return <Stack><Title order={1}>Страница не найдена</Title><Text c="dimmed">Проверьте адрес или вернитесь на дашборд.</Text><Button component={Link} to="/dashboard" w="fit-content">На дашборд</Button></Stack>; }
