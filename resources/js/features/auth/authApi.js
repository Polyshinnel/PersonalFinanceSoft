import { apiRequest } from '../../shared/api/client';

export const authApi = {
    me: () => apiRequest('/api/auth/me', { skipUnauthorizedHandler: true }),
    login: (email, password) => apiRequest('/api/auth/login', {
        method: 'POST',
        body: JSON.stringify({ email, password }),
    }),
    logout: () => apiRequest('/api/auth/logout', { method: 'POST' }),
};
