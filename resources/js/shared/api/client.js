import { ApiError } from './ApiError';

const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

let onUnauthorized = null;

export function setUnauthorizedHandler(handler) {
    onUnauthorized = handler;

    return () => {
        if (onUnauthorized === handler) {
            onUnauthorized = null;
        }
    };
}

export async function apiRequest(path, options = {}) {
    const { skipUnauthorizedHandler = false, ...fetchOptions } = options;
    const method = (fetchOptions.method ?? 'GET').toUpperCase();
    const hasBody = fetchOptions.body !== undefined;
    const headers = new Headers(fetchOptions.headers);

    headers.set('Accept', 'application/json');

    if (hasBody && !headers.has('Content-Type')) {
        headers.set('Content-Type', 'application/json');
    }

    if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
        headers.set('X-CSRF-TOKEN', csrfToken());
    }

    const response = await fetch(path, {
        ...fetchOptions,
        method,
        headers,
        credentials: 'same-origin',
    });

    if (response.status === 204) {
        return null;
    }

    const payload = await response.json().catch(() => null);

    if (!response.ok) {
        const error = new ApiError(response.status, payload);

        if (error.status === 401 && !skipUnauthorizedHandler) {
            onUnauthorized?.();
        }

        throw error;
    }

    return payload;
}
