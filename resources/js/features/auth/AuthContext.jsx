import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { ApiError } from '../../shared/api/ApiError';
import { setUnauthorizedHandler } from '../../shared/api/client';
import { authApi } from './authApi';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
    const [status, setStatus] = useState('loading');
    const [user, setUser] = useState(null);

    const clearAuth = useCallback(() => {
        setUser(null);
        setStatus('guest');
    }, []);

    const refresh = useCallback(async () => {
        try {
            const response = await authApi.me();
            setUser(response.data);
            setStatus('authenticated');
        } catch (error) {
            if (error instanceof ApiError && error.status === 401) {
                clearAuth();
                return;
            }

            throw error;
        }
    }, [clearAuth]);

    useEffect(() => {
        const unsubscribe = setUnauthorizedHandler(clearAuth);

        refresh().catch(clearAuth);

        return unsubscribe;
    }, [clearAuth, refresh]);

    const login = useCallback(async (email, password) => {
        const response = await authApi.login(email, password);
        setUser(response.data);
        setStatus('authenticated');
    }, []);

    const logout = useCallback(async () => {
        await authApi.logout();
        clearAuth();
    }, [clearAuth]);

    const value = useMemo(() => ({ status, user, login, logout, refresh }), [status, user, login, logout, refresh]);

    return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
    const context = useContext(AuthContext);

    if (!context) {
        throw new Error('useAuth must be used within AuthProvider');
    }

    return context;
}
