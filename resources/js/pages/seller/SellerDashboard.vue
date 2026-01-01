<template>
  <div class="seller-dashboard">
    <SellerSidebar />
    <div class="main">
      <div class="content">
        <h2>Seller Dashboard</h2>
        <div class="cards">
          <div class="card">
            📈 <span>Total Sales:</span> ₹{{ totalSales }}
          </div>
          <div class="card">
            🛒 <span>Total Orders:</span> {{ totalOrders }}
          </div>
          <div class="card">
            📦 <span>Active Products:</span> {{ totalProducts }}
          </div>
        </div>
        <!-- Optional: Add chart -->
        <!-- <SalesChart :sales-data="salesData" /> -->
      </div>
    </div>
  </div>
</template>

<script setup>
import SellerSidebar from '@/components/SellerSidebar.vue'

import { ref, onMounted } from 'vue'
import axios from 'axios'

const totalSales = ref(0)
const totalOrders = ref(0)
const totalProducts = ref(0)

onMounted(async () => {
  try {
    const token = localStorage.getItem('sellerToken')
    const res = await axios.get('/api/seller/dashboard', {
      headers: { Authorization: `Bearer ${token}` }
    })
    totalSales.value = res.data.totalSales
    totalOrders.value = res.data.totalOrders
    totalProducts.value = res.data.totalProducts
  } catch (err) {
    console.error('Failed to fetch dashboard data', err)
  }
})
</script>

<style scoped>
.seller-dashboard {
  display: flex;
  /* background: #f5f5f5; */
}

.main {
  /* margin-left: 220px; */
  width: calc(100% - 220px);
  min-height: 100vh;
}

.content {
  padding: 2rem;
}

.cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 1.5rem;
  margin-top: 1.5rem;
}

.card {
  background: #fff;
  border-radius: 12px;
  padding: 1.5rem;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1rem;
  transition: transform 0.2s;
}

.card:hover {
  transform: translateY(-5px);
}
</style>
