<template>
  <div class="seller-dashboard">
    <SellerSidebar />

    <div class="main">
      <div class="content">
        <div class="header">
          <h2>📦 Seller Orders</h2>
          <p class="subtitle">Manage orders placed for your products</p>
        </div>

        <!-- Loading state -->
        <div v-if="loading" class="loading">Loading orders...</div>

        <!-- Orders list -->
        <div v-else>
          <div v-if="orders.length" class="orders-list">
            <div
              v-for="order in orders"
              :key="order.id"
              class="order-card"
            >
              <div class="order-info">
                <h3>Order #{{ order.id }}</h3>
                <p><strong>Customer:</strong> {{ order.user?.name || 'N/A' }}</p>
                <p><strong>Date:</strong> {{ formatDate(order.created_at) }}</p>
                <p><strong>Total:</strong> ₹{{ order.total_price.toFixed(2) }}</p>
              </div>

              <div class="order-items">
                <h4>Products:</h4>
                <ul>
                  <li
                    v-for="item in order.items"
                    :key="item.id"
                  >
                    {{ item.product.name }} × {{ item.quantity }}
                  </li>
                </ul>
              </div>

              <div class="order-actions">
                <label for="status">Status:</label>
                <select
                  v-model="order.status"
                  @change="updateStatus(order.id, order.status)"
                >
                  <option value="pending">Pending</option>
                  <option value="processing">Processing</option>
                  <option value="shipped">Shipped</option>
                  <option value="delivered">Delivered</option>
                  <option value="cancelled">Cancelled</option>
                </select>
              </div>
            </div>
          </div>

          <!-- Empty state -->
          <div v-else class="empty">No orders yet.</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import SellerSidebar from '@/components/SellerSidebar.vue'
import { ref, onMounted } from 'vue'
import axios from 'axios'

const orders = ref([])
const loading = ref(true)

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString('en-IN', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

// ✅ Fetch seller orders
const fetchOrders = async () => {
  try {
    const token = localStorage.getItem('token')
    const res = await axios.get('/api/seller/orders', {
      headers: { Authorization: `Bearer ${token}` },
    })
    orders.value = res.data.orders || []
  } catch (error) {
    console.error('Error fetching orders:', error)
  } finally {
    loading.value = false
  }
}

// ✅ Update order status
const updateStatus = async (orderId, status) => {
  try {
    const token = localStorage.getItem('token')
    await axios.put(`/api/seller/orders/${orderId}/status`, { status }, {
      headers: { Authorization: `Bearer ${token}` },
    })
  } catch (error) {
    console.error('Failed to update order status:', error)
  }
}

onMounted(fetchOrders)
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

.orders-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.order-card {
  background: #fff;
  border-radius: 12px;
  padding: 1rem 1.5rem;
  box-shadow: 0 2px 6px rgba(0,0,0,0.08);
}

.order-info {
  margin-bottom: 1rem;
}

.order-items {
  background: #f9f9f9;
  border-radius: 8px;
  padding: 0.75rem 1rem;
  margin-bottom: 1rem;
}

.order-items ul {
  margin: 0;
  padding: 0;
  list-style: none;
}

.order-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

select {
  padding: 0.4rem 0.6rem;
  border-radius: 6px;
  border: 1px solid #ccc;
}
</style>
