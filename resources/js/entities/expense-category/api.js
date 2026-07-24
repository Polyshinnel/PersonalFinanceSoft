import { apiRequest } from '../../shared/api/client';

export const getExpenseCategories = (signal) => apiRequest('/api/expense-categories', { signal });
export const createExpenseCategory = (data) => apiRequest('/api/expense-categories', { method: 'POST', body: JSON.stringify(data) });
export const updateExpenseCategory = (id, data) => apiRequest(`/api/expense-categories/${id}`, { method: 'PUT', body: JSON.stringify(data) });
export const deleteExpenseCategory = (id) => apiRequest(`/api/expense-categories/${id}`, { method: 'DELETE' });
