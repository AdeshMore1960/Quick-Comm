import { describe, it, expect, beforeEach, vi } from 'vitest';

let auth;

async function loadFreshAuthModule() {
  vi.resetModules();
  auth = await import('../auth');
}

describe('auth module', () => {
  beforeEach(async () => {
    localStorage.clear();
    await loadFreshAuthModule();
  });

  it('clearUser removes token/user/role and clears in-memory user', () => {
    localStorage.setItem('token', 'token-1');
    localStorage.setItem('role', 'admin');
    auth.setUser({ id: 1, role: 'admin' });

    auth.clearUser();

    expect(auth.getUser()).toBeNull();
    expect(localStorage.getItem('token')).toBeNull();
    expect(localStorage.getItem('user')).toBeNull();
    expect(localStorage.getItem('role')).toBeNull();
  });

  it('resolveUser invalidates cache when token changes', async () => {
    localStorage.setItem('token', 'token-1');
    auth.setUser({ id: 1, role: 'admin' });

    localStorage.setItem('token', 'token-2');
    const api = {
      get: vi.fn().mockResolvedValue({ data: { id: 2, role: 'seller' } }),
    };

    const user = await auth.resolveUser(api);

    expect(api.get).toHaveBeenCalledWith('/profile');
    expect(user).toEqual({ id: 2, role: 'seller' });
    expect(auth.getUser()).toEqual({ id: 2, role: 'seller' });
  });

  it('resolveUser clears auth state when profile fetch fails', async () => {
    localStorage.setItem('token', 'bad-token');
    localStorage.setItem('role', 'seller');
    auth.setUser({ id: 5, role: 'seller' });

    const api = {
      get: vi.fn().mockRejectedValue(new Error('unauthorized')),
    };

    const user = await auth.resolveUser(api, { force: true });

    expect(user).toBeNull();
    expect(auth.getUser()).toBeNull();
    expect(localStorage.getItem('token')).toBeNull();
    expect(localStorage.getItem('user')).toBeNull();
    expect(localStorage.getItem('role')).toBeNull();
  });
});
