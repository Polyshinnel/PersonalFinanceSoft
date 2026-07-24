import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { ApiError } from './ApiError';
import { apiRequest, setUnauthorizedHandler } from './client';

describe('apiRequest', () => {
    beforeEach(() => {
        document.head.innerHTML = '<meta name="csrf-token" content="csrf-value">';
        global.fetch = vi.fn();
    });

    afterEach(() => vi.restoreAllMocks());

    it('sends same-origin credentials, JSON headers and CSRF for mutations', async () => {
        fetch.mockResolvedValue(new Response(JSON.stringify({ data: {} }), { status: 200 }));

        await apiRequest('/api/example', { method: 'POST', body: JSON.stringify({ value: 1 }) });

        const [, options] = fetch.mock.calls[0];
        expect(options.credentials).toBe('same-origin');
        expect(options.headers.get('X-CSRF-TOKEN')).toBe('csrf-value');
        expect(options.headers.get('Content-Type')).toBe('application/json');
    });

    it('notifies auth state about non-bootstrap 401 responses', async () => {
        const handler = vi.fn();
        setUnauthorizedHandler(handler);
        fetch.mockResolvedValue(new Response(JSON.stringify({ message: 'Unauthenticated.' }), { status: 401 }));

        await expect(apiRequest('/api/operations')).rejects.toMatchObject({ status: 401 });
        expect(handler).toHaveBeenCalledOnce();
    });

    it('does not notify during bootstrap me request', async () => {
        const handler = vi.fn();
        setUnauthorizedHandler(handler);
        fetch.mockResolvedValue(new Response(null, { status: 401 }));

        await expect(apiRequest('/api/auth/me', { skipUnauthorizedHandler: true })).rejects.toBeInstanceOf(ApiError);
        expect(handler).not.toHaveBeenCalled();
    });
});
