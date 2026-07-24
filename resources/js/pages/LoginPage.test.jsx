import { describe, expect, it } from 'vitest';
import { getSafeReturnTo } from './LoginPage';

describe('getSafeReturnTo', () => {
    it('accepts only local paths', () => {
        expect(getSafeReturnTo(new URLSearchParams('returnTo=%2Foperations%3Fpage%3D2'))).toBe('/operations?page=2');
        expect(getSafeReturnTo(new URLSearchParams('returnTo=https%3A%2F%2Fevil.example'))).toBeNull();
        expect(getSafeReturnTo(new URLSearchParams('returnTo=%2F%2Fevil.example'))).toBeNull();
    });
});
