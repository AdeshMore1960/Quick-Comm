import { describe, it, expect, vi } from 'vitest';
import { evaluateAuthNavigation } from '../authGuard';

describe('evaluateAuthNavigation', () => {
  it('redirects to login when auth is required and token is missing', async () => {
    const result = await evaluateAuthNavigation({
      to: { meta: { requiresAuth: true }, fullPath: '/orders' },
      token: null,
      resolveUserFn: vi.fn(),
      clearUserFn: vi.fn(),
    });

    expect(result).toEqual({ name: 'login', query: { redirect: '/orders' } });
  });

  it('forces role refresh and rejects non-admin user for admin routes', async () => {
    const resolveUserFn = vi.fn().mockResolvedValue({ role: 'seller' });

    const result = await evaluateAuthNavigation({
      to: { meta: { requiresAuth: true, requiresAdmin: true }, fullPath: '/admin/dashboard' },
      token: 'token-1',
      resolveUserFn,
      clearUserFn: vi.fn(),
    });

    expect(resolveUserFn).toHaveBeenCalledWith({ force: true });
    expect(result).toEqual({ name: 'home' });
  });

  it('clears auth and redirects to login when protected route has invalid session', async () => {
    const clearUserFn = vi.fn();

    const result = await evaluateAuthNavigation({
      to: { meta: { requiresAuth: true, requiresSeller: true }, fullPath: '/seller/dashboard' },
      token: 'expired-token',
      resolveUserFn: vi.fn().mockResolvedValue(null),
      clearUserFn,
    });

    expect(clearUserFn).toHaveBeenCalledTimes(1);
    expect(result).toEqual({ name: 'login', query: { redirect: '/seller/dashboard' } });
  });

  it('allows navigation when route requirements are satisfied', async () => {
    const result = await evaluateAuthNavigation({
      to: { meta: {}, fullPath: '/products' },
      token: null,
      resolveUserFn: vi.fn(),
      clearUserFn: vi.fn(),
    });

    expect(result).toBe(true);
  });
});
