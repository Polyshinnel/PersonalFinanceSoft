import {
    AppShell, Avatar, Burger, Button, Group, NavLink, Stack, Text, UnstyledButton,
} from '@mantine/core';
import { useDisclosure } from '@mantine/hooks';
import {
    IconCategory, IconChevronDown, IconLayoutDashboard, IconLogout, IconReceipt, IconSettings, IconUsers,
} from '@tabler/icons-react';
import { useEffect, useState } from 'react';
import { NavLink as RouterNavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../features/auth/AuthContext';
import { CategoriesProvider } from '../entities/expense-category/CategoriesContext';

const linkStyle = { textDecoration: 'none', color: 'inherit' };

export function AppLayout() {
    const [opened, { toggle, close }] = useDisclosure(false);
    const location = useLocation();
    const navigate = useNavigate();
    const { user, logout } = useAuth();
    const isSettings = location.pathname.startsWith('/settings/');
    const [settingsOpened, setSettingsOpened] = useState(isSettings);

    useEffect(() => {
        if (isSettings) setSettingsOpened(true);
    }, [isSettings]);

    const handleLogout = async () => {
        try {
            await logout();
        } finally {
            navigate('/login', { replace: true });
        }
    };

    const closeOnMobile = () => close();
    const nav = (
        <Stack h="100%" justify="space-between">
            <Stack gap={4}>
                <NavLink component={RouterNavLink} to="/dashboard" onClick={closeOnMobile} style={linkStyle}
                    label="Дашборд" leftSection={<IconLayoutDashboard size={18} />} active={location.pathname === '/dashboard'} />
                <NavLink component={RouterNavLink} to="/operations" onClick={closeOnMobile} style={linkStyle}
                    label="Операции" leftSection={<IconReceipt size={18} />} active={location.pathname === '/operations'} />
                <NavLink label="Настройки" leftSection={<IconSettings size={18} />} rightSection={<IconChevronDown size={16} />}
                    opened={settingsOpened} onChange={setSettingsOpened} active={isSettings}>
                    <NavLink component={RouterNavLink} to="/settings/users" onClick={closeOnMobile} style={linkStyle}
                        label="Пользователи" leftSection={<IconUsers size={16} />} active={location.pathname === '/settings/users'} />
                    <NavLink component={RouterNavLink} to="/settings/expense-categories" onClick={closeOnMobile} style={linkStyle}
                        label="Категории трат" leftSection={<IconCategory size={16} />} active={location.pathname === '/settings/expense-categories'} />
                </NavLink>
            </Stack>
            <Stack gap="xs">
                <UnstyledButton aria-label="Профиль пользователя">
                    <Group wrap="nowrap">
                        <Avatar color="blue" radius="xl">{user?.name?.slice(0, 1)?.toUpperCase()}</Avatar>
                        <div style={{ minWidth: 0 }}>
                            <Text size="sm" fw={600} truncate>{user?.name}</Text>
                            <Text size="xs" c="dimmed" truncate>{user?.email}</Text>
                        </div>
                    </Group>
                </UnstyledButton>
                <Button variant="subtle" color="gray" justify="flex-start" leftSection={<IconLogout size={18} />} onClick={handleLogout}>
                    Выйти
                </Button>
            </Stack>
        </Stack>
    );

    return (
        <AppShell header={{ height: 60 }} navbar={{ width: 280, breakpoint: 'sm', collapsed: { mobile: !opened } }} padding="md">
            <AppShell.Header>
                <Group h="100%" px="md">
                    <Burger opened={opened} onClick={toggle} hiddenFrom="sm" size="sm" aria-label="Открыть меню" />
                    <Text fw={700}>Finance Soft</Text>
                </Group>
            </AppShell.Header>
            <AppShell.Navbar p="md">{nav}</AppShell.Navbar>
            <AppShell.Main><CategoriesProvider><Outlet /></CategoriesProvider></AppShell.Main>
        </AppShell>
    );
}
