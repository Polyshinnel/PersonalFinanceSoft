import { Alert, Button, Center, Stack, Text } from '@mantine/core';

export function ErrorState({ error, onRetry }) { return <Alert color="red" title="Не удалось загрузить данные"><Stack gap="xs"><Text>{error?.message}</Text><Button variant="light" onClick={onRetry}>Повторить</Button></Stack></Alert>; }
export function EmptyState({ children }) { return <Center py="xl"><Text c="dimmed">{children}</Text></Center>; }
