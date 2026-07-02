<template>
  <header class="sticky top-0 z-50 border-b border-slate-200/70 bg-gradient-to-r from-white/90 via-slate-50/90 to-sky-50/70 backdrop-blur-xl">
    <div class="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
      <router-link to="/" class="group inline-flex items-center gap-2.5" @click="closeMenu">
        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-slate-900 via-slate-800 to-slate-700 text-xs font-black tracking-[0.16em] text-white shadow-md ring-1 ring-slate-900/20 transition-transform duration-200 group-hover:-rotate-3">
          FC
        </span>
        <span class="text-base font-black tracking-[0.02em] text-slate-900 sm:text-lg">
          Fast Comm
        </span>
      </router-link>

      <button
        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-300/90 bg-white/90 text-slate-700 shadow-sm transition hover:bg-slate-50 md:hidden"
        type="button"
        aria-label="Toggle navigation"
        :aria-expanded="menuOpen"
        @click="toggleMenu"
      >
        <svg v-if="!menuOpen" class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M4 7h16M4 12h16M4 17h16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
        </svg>
        <svg v-else class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
        </svg>
      </button>

      <nav
        :class="[
          'absolute left-4 right-4 top-[calc(100%+0.5rem)] rounded-2xl border border-slate-200/90 bg-white/95 p-2 shadow-2xl shadow-slate-900/10 transition-all duration-200 md:static md:flex md:items-center md:gap-1.5 md:border-0 md:bg-transparent md:p-0 md:shadow-none',
          menuOpen
            ? 'pointer-events-auto translate-y-0 opacity-100'
            : 'pointer-events-none -translate-y-1 opacity-0 md:pointer-events-auto md:translate-y-0 md:opacity-100',
        ]"
      >
        <router-link
          to="/"
          class="block rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition duration-150 hover:bg-slate-100 hover:text-slate-900 md:px-3.5"
          active-class="bg-sky-100 text-sky-700 ring-1 ring-sky-200"
          @click="closeMenu"
        >
          Home
        </router-link>
        <router-link
          to="/products"
          class="block rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition duration-150 hover:bg-slate-100 hover:text-slate-900 md:px-3.5"
          active-class="bg-sky-100 text-sky-700 ring-1 ring-sky-200"
          @click="closeMenu"
        >
          Products
        </router-link>
        <router-link
          to="/coupons"
          class="block rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition duration-150 hover:bg-slate-100 hover:text-slate-900 md:px-3.5"
          active-class="bg-sky-100 text-sky-700 ring-1 ring-sky-200"
          @click="closeMenu"
        >
          Coupons
        </router-link>
        <router-link
          to="/orders"
          class="block rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition duration-150 hover:bg-slate-100 hover:text-slate-900 md:px-3.5"
          active-class="bg-sky-100 text-sky-700 ring-1 ring-sky-200"
          @click="closeMenu"
        >
          My Orders
        </router-link>
        <router-link
          v-if="isLoggedIn && isBuyer"
          to="/seller-application"
          class="block rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition duration-150 hover:bg-slate-100 hover:text-slate-900 md:px-3.5"
          active-class="bg-sky-100 text-sky-700 ring-1 ring-sky-200"
          @click="closeMenu"
        >
          Become Seller
        </router-link>
        <router-link
          v-if="!isLoggedIn"
          to="/login"
          class="block rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition duration-150 hover:bg-slate-100 hover:text-slate-900 md:px-3.5"
          active-class="bg-sky-100 text-sky-700 ring-1 ring-sky-200"
          @click="closeMenu"
        >
          Login
        </router-link>
        <router-link
          v-else
          to="/profile"
          class="block rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition duration-150 hover:bg-slate-100 hover:text-slate-900 md:px-3.5"
          active-class="bg-sky-100 text-sky-700 ring-1 ring-sky-200"
          @click="closeMenu"
        >
          Profile
        </router-link>
        <router-link
          to="/cart"
          class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-sm font-semibold text-white shadow-sm transition duration-150 hover:bg-slate-800 md:ml-1"
          active-class="bg-sky-700 text-white"
          @click="closeMenu"
          aria-label="Cart"
        >
          <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M3 4h2l2.1 10.4a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6L21 7H7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="10" cy="19" r="1.5" fill="currentColor"/>
            <circle cx="17" cy="19" r="1.5" fill="currentColor"/>
          </svg>
          <span>Cart</span>
        </router-link>
      </nav>
    </div>
  </header>
</template>

<script>
function getStoredUser() {
  try {
    const saved = localStorage.getItem("user");
    if (!saved || saved === "undefined" || saved === "null") {
      return null;
    }
    return JSON.parse(saved);
  } catch (e) {
    console.warn("Invalid user data in localStorage", e);
    return null;
  }
}

export default {
  name: "Header",
  data() {
    return {
      user: getStoredUser(),
      menuOpen: false,
    };
  },
  computed: {
    isLoggedIn() {
      return !!this.user;
    },
    isBuyer() {
      return String(this.user?.role || '').toLowerCase() === 'user';
    },
  },
  methods: {
    checkLoginStatus() {
      this.user = getStoredUser();
    },
    toggleMenu() {
      this.menuOpen = !this.menuOpen;
    },
    closeMenu() {
      this.menuOpen = false;
    },
  },
  watch: {
    $route() {
      this.checkLoginStatus();
      this.closeMenu();
    },
  },
};
</script>
