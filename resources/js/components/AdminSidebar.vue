<template>
  <aside class="sticky top-0 flex h-screen w-64 flex-none flex-col border-r border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-5 py-5">
      <h2 class="text-lg font-black tracking-tight text-slate-900">QuickComm Admin</h2>
      <p class="mt-1 text-xs uppercase tracking-[0.12em] text-slate-500">Control Panel</p>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
      <router-link
        v-for="item in navItems"
        :key="item.to"
        :to="item.to"
        class="block rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
        active-class="bg-sky-100 text-sky-700 ring-1 ring-sky-200"
      >
        {{ item.label }}
      </router-link>
    </nav>

    <div class="border-t border-slate-200 px-3 py-4">
      <button
        type="button"
        class="w-full rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-sm font-bold text-rose-700 transition hover:bg-rose-100"
        @click="logout"
      >
        Logout
      </button>
    </div>
  </aside>
</template>

<script>
import { clearUser } from '../auth';

export default {
  name: 'AdminSidebar',
  data() {
    return {
      navItems: [
        { label: 'Dashboard', to: '/admin/dashboard' },
        { label: 'Products', to: '/admin/products' },
        { label: 'Taxonomy', to: '/admin/taxonomy' },
        { label: 'Seller Request', to: '/admin/seller-request' },
        { label: 'Seller Applications', to: '/admin/seller-applications' },
        { label: 'Orders', to: '/admin/orders' },
        { label: 'Returns', to: '/admin/returns' },
        { label: 'Invoices', to: '/admin/invoices' },
        { label: 'Coupons', to: '/admin/coupons' },
        { label: 'Users', to: '/admin/users' },
        { label: 'Ads', to: '/admin/ads' },
      ],
    };
  },
  methods: {
    logout() {
      clearUser();
      this.$router.push('/login');
    },
  },
};
</script>
