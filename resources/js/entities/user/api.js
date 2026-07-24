import { apiRequest } from '../../shared/api/client';
export const getUsers = (signal) => apiRequest('/api/users', { signal });
export const createUser = (data) => apiRequest('/api/users', { method: 'POST', body: JSON.stringify(data) });
export const updateUser = (id, data) => apiRequest(`/api/users/${id}`, { method: 'PUT', body: JSON.stringify(data) });
export const deleteUser = (id) => apiRequest(`/api/users/${id}`, { method: 'DELETE' });
