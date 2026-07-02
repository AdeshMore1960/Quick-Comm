/**
 * auth.js — lightweight in-memory auth state module.
 *
 * localStorage is treated as a warm-start cache only.
 * The canonical role is always fetched from the server via resolveUser().
 */

let _user = null;
let _fetchPromise = null;
let _userToken = null;

/**
 * Store the user in memory and update the localStorage cache.
 * Call this after a successful login or registration.
 */
export function setUser(user) {
  _user = user;
  _userToken = localStorage.getItem('token');
  localStorage.setItem('user', JSON.stringify(user));
}

/**
 * Return the current in-memory user (may be null before resolveUser resolves).
 */
export function getUser() {
  return _user;
}

/**
 * Clear all auth state (call on logout).
 */
export function clearUser() {
  _user = null;
  _fetchPromise = null;
  _userToken = null;
  localStorage.removeItem('user');
  localStorage.removeItem('token');
  localStorage.removeItem('role');
}

/**
 * Return the in-memory user, fetching it from /profile if not yet loaded.
 * Deduplicates concurrent calls — multiple callers share the same in-flight request.
 *
 * @param {import('axios').AxiosInstance} api - the configured axios instance
 * @param {{ force?: boolean }} [options] - force profile refresh when true
 * @returns {Promise<object|null>} resolved user object, or null if unauthenticated
 */
export function resolveUser(api, options = {}) {
  const { force = false } = options;
  const token = localStorage.getItem('token');

  // Token absent — no point calling the API
  if (!token) {
    _user = null;
    _userToken = null;
    return Promise.resolve(null);
  }

  // Token changed since cache was built — invalidate stale in-memory user.
  if (_userToken && _userToken !== token) {
    _user = null;
    _fetchPromise = null;
  }

  // Already have user in memory and caller didn't request a fresh fetch.
  if (_user && !force && _userToken === token) return Promise.resolve(_user);

  // Re-use an already in-flight fetch rather than firing duplicate requests
  if (_fetchPromise) return _fetchPromise;

  _fetchPromise = api.get('/profile')
    .then(res => {
      // Support both { user: {...} } and a flat user object shapes
      const user = res.data?.user ?? res.data;
      _user = user;
      _userToken = token;
      // Keep localStorage cache in sync so other components (Header, etc.) stay current
      localStorage.setItem('user', JSON.stringify(user));
      return _user;
    })
    .catch(() => {
      // Token is invalid or expired — clear everything
      clearUser();
      return null;
    })
    .finally(() => {
      _fetchPromise = null;
    });

  return _fetchPromise;
}
