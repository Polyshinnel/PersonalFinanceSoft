import { Center, Container, Paper } from '@mantine/core';
import { Outlet } from 'react-router-dom';

export function AuthLayout() {
    return (
        <Center mih="100vh" px="md">
            <Container size={420} w="100%">
                <Paper withBorder shadow="sm" radius="md" p="xl">
                    <Outlet />
                </Paper>
            </Container>
        </Center>
    );
}
