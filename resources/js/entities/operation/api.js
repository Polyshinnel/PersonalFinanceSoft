import { apiRequest } from '../../shared/api/client';

export function getOperations(params, signal) {
    const query = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
        if (Array.isArray(value)) {
            if (value.length) query.set(key, value.join(','));
        } else if (value !== '' && value !== null && value !== undefined) query.set(key, String(value));
    });
    return apiRequest(`/api/operations?${query.toString()}`, { signal });
}
export const createOperation = (data) => apiRequest('/api/operations', { method: 'POST', body: JSON.stringify(data) });
export const updateOperation = (id, data) => apiRequest(`/api/operations/${id}`, { method: 'PUT', body: JSON.stringify(data) });
export const deleteOperation = (id) => apiRequest(`/api/operations/${id}`, { method: 'DELETE' });
