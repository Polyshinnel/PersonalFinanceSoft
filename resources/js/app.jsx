import '@mantine/core/styles.css';
import '../css/app.css';

import React from 'react';
import { createRoot } from 'react-dom/client';
import {
    AppShell,
    Badge,
    Container,
    Group,
    MantineProvider,
    Paper,
    SimpleGrid,
    Stack,
    Text,
    Title,
} from '@mantine/core';

const services = [
    { name: 'Laravel', version: '13', color: 'red' },
    { name: 'PHP', version: '8.5', color: 'indigo' },
    { name: 'MySQL', version: '8.4', color: 'blue' },
    { name: 'Redis', version: '7.4', color: 'pink' },
];

function App() {
    return (
        <AppShell header={{ height: 64 }} padding="md">
            <AppShell.Header>
                <Group h="100%" px="lg" justify="space-between">
                    <Text fw={700}>Finance Soft</Text>
                    <Badge color="teal" variant="light">
                        development
                    </Badge>
                </Group>
            </AppShell.Header>

            <AppShell.Main>
                <Container size="lg" py="xl">
                    <Stack gap="xl">
                        <div>
                            <Text c="dimmed" fw={600} tt="uppercase" size="sm">
                                Laravel-монолит
                            </Text>
                            <Title order={1}>Среда разработки готова</Title>
                            <Text c="dimmed" mt="sm">
                                React работает через Vite, а компоненты интерфейса предоставляет Mantine.
                            </Text>
                        </div>

                        <SimpleGrid cols={{ base: 1, sm: 2, lg: 4 }}>
                            {services.map((service) => (
                                <Paper key={service.name} withBorder radius="md" p="lg">
                                    <Text c="dimmed" size="sm">
                                        Сервис
                                    </Text>
                                    <Group justify="space-between" mt={4}>
                                        <Text fw={700}>{service.name}</Text>
                                        <Badge color={service.color} variant="light">
                                            {service.version}
                                        </Badge>
                                    </Group>
                                </Paper>
                            ))}
                        </SimpleGrid>
                    </Stack>
                </Container>
            </AppShell.Main>
        </AppShell>
    );
}

const root = document.getElementById('app');

if (root) {
    createRoot(root).render(
        <React.StrictMode>
            <MantineProvider defaultColorScheme="light">
                <App />
            </MantineProvider>
        </React.StrictMode>,
    );
}
