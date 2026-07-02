<template>
  <div class="admin-layout">
    <AdminSidebar />

    <main class="main-content">
      <AdminHeader title="Dashboard" subtitle="Overview of store performance and system health.">
        <button
          type="button"
          class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60"
          :disabled="loading"
          @click="fetchStats"
        >
          {{ loading ? 'Refreshing...' : 'Refresh' }}
        </button>
      </AdminHeader>

      <div class="content-wrap">
        <div v-if="error" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
          {{ error }}
        </div>

        <div v-if="loading" class="cards-grid">
          <div v-for="i in 4" :key="i" class="animate-pulse rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="h-3 w-24 rounded bg-slate-200"></div>
            <div class="mt-3 h-8 w-20 rounded bg-slate-100"></div>
            <div class="mt-3 h-3 w-28 rounded bg-slate-100"></div>
          </div>
        </div>

        <div v-else class="cards-grid">
          <AdminCard title="Total Orders" :value="stats.total_orders" hint="All time order count" />
          <AdminCard title="Total Products" :value="stats.total_products" hint="Products listed in catalog" />
          <AdminCard title="Total Users" :value="stats.total_users" hint="Registered buyers and sellers" />
          <AdminCard title="Revenue" :value="revenueLabel" hint="Gross order value" />
        </div>

        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <h2 class="text-lg font-black tracking-tight text-slate-900">Quick Actions</h2>
          <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <router-link to="/admin/products" class="action-link">Manage Products</router-link>
            <router-link to="/admin/orders" class="action-link">View Orders</router-link>
            <router-link to="/admin/users" class="action-link">Manage Users</router-link>
            <router-link to="/admin/ads" class="action-link">Manage Ads</router-link>
          </div>
        </section>
      </div>
    </main>
  </div>
</template>

<script>
import api from '../../axios';
import AdminSidebar from '@/components/AdminSidebar.vue';
import AdminHeader from '@/components/AdminHeader.vue';
import AdminCard from '@/components/AdminCard.vue';

export default {
  name: 'AdminHome',
  components: {
    AdminSidebar,
    AdminHeader,
    AdminCard,
  },
  data() {
    return {
      stats: {
        total_orders: 0,
        total_products: 0,
        total_users: 0,
        total_revenue: 0,
      },
      loading: true,
      error: '',
    };
  },
  computed: {
    revenueLabel() {
      const revenue = Number(this.stats.total_revenue || 0);
      return `₹${revenue.toLocaleString('en-IN')}`;
    },
  },
  methods: {
    async fetchStats() {
      this.loading = true;
      this.error = '';
      try {
        const res = await api.get('/admin/dashboard', {
          headers: {
            Authorization: `Bearer ${localStorage.getItem('token')}`,
          },
        });

        this.stats = {
          total_orders: Number(res?.data?.total_orders || 0),
          total_products: Number(res?.data?.total_products || 0),
          total_users: Number(res?.data?.total_users || 0),
          total_revenue: Number(res?.data?.total_revenue || 0),
        };
      } catch (error) {
        console.error('Error fetching stats:', error);
        this.error = error?.response?.data?.message || 'Unable to load dashboard stats. Please try again.';
      } finally {
        this.loading = false;
      }
    },
  },
  mounted() {
    this.fetchStats();
  },
};
</script>

<style scoped>
.admin-layout {
  display: flex;
}

.main-content {
  flex: 1;
  background: #f8fafc;
  min-height: 100vh;
  min-width: 0;
}

.content-wrap {
  padding: 1rem 1.25rem 1.25rem;
}

.cards-grid {
  display: grid;
  grid-template-columns: repeat(1, minmax(0, 1fr));
  gap: 1rem;
}

.action-link {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 1px solid #e2e8f0;
  border-radius: 0.75rem;
  background: #f8fafc;
  color: #334155;
  font-size: 0.9rem;
  font-weight: 700;
  padding: 0.75rem 0.9rem;
  text-decoration: none;
  transition: all 0.15s ease;
}

.action-link:hover {
  border-color: #bae6fd;
  background: #e0f2fe;
  color: #0369a1;
}

@media (min-width: 640px) {
  .content-wrap {
    padding: 1.25rem 1.5rem 1.5rem;
  }

  .cards-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (min-width: 1100px) {
  .cards-grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}
</style>
