import { beforeEach, describe, expect, it, vi } from 'vitest';
import { api, ValidationError, ApiError, resetCsrf } from './client';

function res(status: number, body: unknown = {}) {
  const payload = status === 204 ? null : JSON.stringify(body);
  return Promise.resolve(new Response(payload, { status, headers: { 'Content-Type': 'application/json' } }));
}

describe('api client', () => {
  beforeEach(() => {
    resetCsrf();
    vi.restoreAllMocks();
  });

  it('fetches csrf cookie once before the first write request', async () => {
    const fetchMock = vi.spyOn(globalThis, 'fetch').mockImplementation((url) =>
      String(url).includes('csrf-cookie') ? res(204) : res(200, { data: 1 }),
    );
    await api.post('/auth/login', {});
    await api.post('/auth/login', {});
    const csrfCalls = fetchMock.mock.calls.filter(([u]) => String(u).includes('csrf-cookie'));
    expect(csrfCalls).toHaveLength(1);
  });

  it('reuses an existing XSRF cookie, asks for a new one only after 419', async () => {
    document.cookie = 'XSRF-TOKEN=cu';
    let writes = 0;
    const fetchMock = vi.spyOn(globalThis, 'fetch').mockImplementation((url) => {
      if (String(url).includes('csrf-cookie')) return res(204);
      return ++writes === 2 ? res(419) : res(200);
    });
    const csrfCalls = () => fetchMock.mock.calls.filter(([u]) => String(u).includes('csrf-cookie')).length;
    await api.post('/auth/logout');
    expect(csrfCalls()).toBe(0);
    await api.post('/auth/logout');
    expect([csrfCalls(), writes]).toEqual([1, 3]);
    document.cookie = 'XSRF-TOKEN=; max-age=0';
  });

  it('on 419 refreshes csrf and retries exactly once', async () => {
    let writes = 0;
    const fetchMock = vi.spyOn(globalThis, 'fetch').mockImplementation((url) => {
      if (String(url).includes('csrf-cookie')) return res(204);
      writes++;
      return writes === 1 ? res(419) : res(200, { ok: true });
    });
    const body = await api.post<{ ok: boolean }>('/x', {});
    expect(body.ok).toBe(true);
    expect(writes).toBe(2);
    expect(fetchMock.mock.calls.filter(([u]) => String(u).includes('csrf-cookie'))).toHaveLength(2);
  });

  it('throws ValidationError with field errors on 422', async () => {
    vi.spyOn(globalThis, 'fetch').mockImplementation((url) =>
      String(url).includes('csrf-cookie') ? res(204) : res(422, { message: 'Sai', errors: { email: ['Email sai'] } }),
    );
    await expect(api.post('/auth/login', {})).rejects.toBeInstanceOf(ValidationError);
    await api.post('/auth/login', {}).catch((e: ValidationError) => expect(e.errors.email[0]).toBe('Email sai'));
  });

  it('throws ApiError with code on 403', async () => {
    vi.spyOn(globalThis, 'fetch').mockImplementation(() => res(403, { message: 'Khóa', code: 'account_locked' }));
    await api.get('/auth/me').catch((e: ApiError) => {
      expect(e.status).toBe(403);
      expect(e.code).toBe('account_locked');
    });
  });

  it('builds query strings and skips empty params', async () => {
    const fetchMock = vi.spyOn(globalThis, 'fetch').mockImplementation(() => res(200, { data: [] }));
    await api.get('/products', { q: 'móc câu', page: 2, empty: '', none: undefined });
    expect(String(fetchMock.mock.calls[0][0])).toBe('/api/v1/products?q=m%C3%B3c+c%C3%A2u&page=2');
  });
});
