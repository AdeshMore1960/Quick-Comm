<template>
    <div class="admin-layout">
        <AdminSidebar />
        <div class="main-content">
            <AdminHeader title="Orders" />
            
        </div>
    </div>
</template>

<script>
import AdminSidebar from '@/components/AdminSidebar.vue'
import AdminHeader from '@/components/AdminHeader.vue'

export default {
  components: {
    AdminSidebar,
    AdminHeader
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
</style>