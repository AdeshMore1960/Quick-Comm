<template>
  <div class="admin-layout">
    <AdminSidebar />
    <div class="main-content">
      <AdminHeader title="Dashboard" />

      <div v-if="loading" class="loading">Loading stats...</div>

      <div v-else class="cards">
        <AdminCard title="Total Orders" :value="stats.total_orders" />
        <AdminCard title="Total Products" :value="stats.total_products" />
        <AdminCard title="Users" :value="stats.total_users" />
        <AdminCard title="Revenue" :value="`₹${stats.total_revenue}`" />
      </div>
    </div>
  </div>
</template>

<script>
import api from "../../axios"; // adjust relative path
import AdminSidebar from '@/components/AdminSidebar.vue'
import AdminHeader from '@/components/AdminHeader.vue'
import AdminCard from '@/components/AdminCard.vue'

export default {
  components: {
    AdminSidebar,
    AdminHeader,
    AdminCard
  },
  data() {
    return {
      stats: {
        total_orders: 0,
        total_products: 0,
        total_users: 0,
        total_revenue: 0
      },
      loading: true
    }
  },
  async mounted() {
    try {
      const res = await api.get("/admin/dashboard", {
        headers: {
          Authorization: `Bearer ${localStorage.getItem('token')}`
        }
      });
      this.stats = res.data;
    } catch (error) {
      console.error("Error fetching stats:", error);
    } finally {
      this.loading = false;
    }
  }
}
</script>

<style scoped>
.admin-layout {
  display: flex;
}
.main-content {
  flex: 1;
  background: #f9f9f9;
  min-height: 100vh;
}
.cards {
  display: flex;
  gap: 20px;
  padding: 20px;
}
.loading {
  padding: 20px;
  font-size: 18px;
}
</style>
