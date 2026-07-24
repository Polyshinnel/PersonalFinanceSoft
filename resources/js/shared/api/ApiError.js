export class ApiError extends Error {
    constructor(status, payload = null) {
        super(payload?.message || 'Не удалось выполнить запрос.');
        this.name = 'ApiError';
        this.status = status;
        this.errors = payload?.errors || {};
    }
}
