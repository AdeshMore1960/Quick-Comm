export async function evaluateAuthNavigation({
  to,
  token,
  resolveUserFn,
  clearUserFn,
}) {
  if (to.meta.requiresAuth && !token) {
    return { name: 'login', query: { redirect: to.fullPath } };
  }

  if (to.meta.requiresAdmin || to.meta.requiresSeller) {
    const user = await resolveUserFn({ force: true });

    if (!user) {
      clearUserFn();
      return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.requiresAdmin && user.role !== 'admin') {
      return { name: 'home' };
    }

    if (to.meta.requiresSeller && user.role !== 'seller') {
      return { name: 'home' };
    }
  }

  return true;
}
