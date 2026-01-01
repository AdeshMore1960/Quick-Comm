<template>
  <div class="seller-dashboard">
    <SellerSidebar />

    <div class="main">
      <div class="content">
        <div class="header">
          <h2>💰 Seller Earnings</h2>
          <p class="subtitle">Track your revenue and recent orders</p>
        </div>

        <div v-if="loading" class="loading">Loading earnings...</div>

        <div v-else>
          <!-- Earnings summary -->
          <div class="summary">
            <div class="card">
              <h3>Total Earnings</h3>
              <p>₹{{ totalEarnings.toFixed(2) }}</p>
            </div>
            <div class="card">
              <h3>Total Orders</h3>
              <p>{{ totalOrders }}</p>
            </div>
          </div>

          <!-- Recent orders -->
          <div class="recent-orders">
            <h3>Recent Orders</h3>
            <div v-if="orders.length">
              <table>
                <thead>
                  <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Amount (₹)</th>
                    <th>Status</th>
                    <th>Date</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="order in orders" :key="order.id">
                    <td>{{ order.id }}</td>
                    <td>{{ order.user?.name || 'N/A' }}</td>
                    <td>{{ order.total_amount.toFixed(2) }}</td>
                    <td>{{ order.status }}</td>
                    <td>{{ formatDate(order.created_at) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div v-else class="empty">No orders yet.</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import SellerSidebar from '@/components/SellerSidebar.vue'
import { ref, onMounted } from 'vue'
import axios from 'axios'

const loading = ref(true)
const totalEarnings = ref(0)
const totalOrders = ref(0)
const orders = ref([])

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString('en-IN', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  })
}

// Fetch seller earnings & recent orders
const fetchEarnings = async () => {
  try {
    const token = localStorage.getItem('token')
    const res = await axios.get('/api/seller/earnings', {
      headers: { Authorization: `Bearer ${token}` },
    })

    totalEarnings.value = res.data.totalEarnings
    totalOrders.value = res.data.totalOrders
    orders.value = res.data.recentOrders
  } catch (error) {
    console.error('Failed to fetch earnings:', error)
  } finally {
    loading.value = false
  }
}

onMounted(fetchEarnings)
</script>

<style scoped>
.seller-dashboard {
  display: flex;
}

.main {
  width: calc(100% - 220px);
  min-height: 100vh;
  background: #fafafa;
}

.content {
  padding: 2rem;
}

.header {
  margin-bottom: 1.5rem;
}

.subtitle {
  color: #666;
  font-size: 0.9rem;
}

.loading,
.empty {
  text-align: center;
  padding: 2rem;
  color: #777;
}

.summary {
  display: flex;
  gap: 2rem;
  margin-bottom: 2rem;
}

.card {
  flex: 1;
  background: #fff;
  padding: 1.5rem;
  border-radius: 12px;
  box-shadow: 0 2px 6px rgba(0,0,0,0.08);
  text-align: center;
}

.card h3 {
  font-size: 1rem;
  color: #555;
  margin-bottom: 0.5rem;
}

.card p {
  font-size: 1.5rem;
  font-weight: bold;
}

.recent-orders table {
  width: 100%;
  border-collapse: collapse;
  background: #fff;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 2px 6px rgba(0,0,0,0.08);
}

.recent-orders th,
.recent-orders td {
  padding: 0.75rem 1rem;
  text-align: left;
  border-bottom: 1px solid #eee;
}

.recent-orders th {
  background: #f5f5f5;
  font-weight: 600;
}

.recent-orders tr:last-child td {
  border-bottom: none;
}
</style>
