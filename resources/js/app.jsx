import '@mantine/core/styles.css';
import '@mantine/dates/styles.css';
import '../css/app.css';
import 'dayjs/locale/ru';

import React from 'react';
import { createRoot } from 'react-dom/client';
import { MantineProvider } from '@mantine/core';
import { DatesProvider } from '@mantine/dates';
import { AuthProvider } from './features/auth/AuthContext';
import { AppRouter } from './router/AppRouter';

const root = document.getElementById('app');

if (root) {
    createRoot(root).render(
        <React.StrictMode>
            <MantineProvider defaultColorScheme="light">
                <DatesProvider settings={{ locale: 'ru', firstDayOfWeek: 1 }}>
                    <AuthProvider><AppRouter /></AuthProvider>
                </DatesProvider>
            </MantineProvider>
        </React.StrictMode>,
    );
}
