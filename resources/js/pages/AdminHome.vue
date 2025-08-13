<template>
  <div class="admin-layout">
    <AdminSidebar />
    <div class="main-content">
      <AdminHeader title="Dashboard" />
      <div class="cards">
        <AdminCard title="Total Orders" value="156" />
        <AdminCard title="Total Products" value="10" />
        <AdminCard title="Users" value="78" />
        <AdminCard title="Revenue" value="₹24,560" />
      </div>
    </div>
  </div>
</template>

<script>
import AdminSidebar from '@/components/AdminSidebar.vue'
import AdminHeader from '@/components/AdminHeader.vue'
import AdminCard from '@/components/AdminCard.vue'

export default {
  components: {
    AdminSidebar,
    AdminHeader,
    AdminCard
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
</style>
