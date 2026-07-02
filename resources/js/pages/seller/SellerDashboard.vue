<template>
  <div class="seller-dashboard">
    <SellerSidebar />

    <div class="main">
      <div class="content">
        <section class="hero-card">
          <div>
            <p class="eyebrow">Seller workspace</p>
            <h2>Dashboard</h2>
            <p class="hero-copy">Track sales, orders, requests, and recent activity from one place.</p>
          </div>

          <div class="hero-actions">
            <button class="btn btn-ghost" @click="refreshAll" :disabled="loading">
              {{ loading ? 'Refreshing...' : 'Refresh' }}
            </button>
          </div>
        </section>

        <section class="stats-grid">
          <article class="stat-card emerald">
            <span>Total Earnings</span>
            <strong>₹{{ formatCurrency(totalEarnings) }}</strong>
            <p>From delivered and completed orders</p>
          </article>
          <article class="stat-card sky">
            <span>Total Orders</span>
            <strong>{{ totalOrders }}</strong>
            <p>Orders placed for your products</p>
          </article>
          <article class="stat-card amber">
            <span>Product Requests</span>
            <strong>{{ totalRequests }}</strong>
            <p>Requests submitted for admin review</p>
          </article>
          <article class="stat-card rose">
            <span>Pending Requests</span>
            <strong>{{ pendingRequests }}</strong>
            <p>Waiting for admin action</p>
          </article>
        </section>

        <div v-if="error" class="alert error">{{ error }}</div>

        <section class="split-grid">
          <article class="panel">
            <div class="panel-header">
              <div>
                <p class="panel-label">Recent orders</p>
                <h3>Latest sales activity</h3>
              </div>
              <router-link to="/seller/orders" class="panel-link">View all</router-link>
            </div>

            <div v-if="loading" class="loading-stack">
              <div v-for="i in 3" :key="`order-${i}`" class="skeleton-card">
                <div class="skeleton-line w-40"></div>
                <div class="skeleton-line w-28"></div>
                <div class="skeleton-line w-20"></div>
              </div>
            </div>

            <div v-else-if="recentOrders.length" class="activity-list">
              <div v-for="order in recentOrders" :key="order.id" class="activity-card">
                <div class="activity-top">
                  <strong>Order #{{ order.id }}</strong>
                  <span :class="['status-pill', statusClass(order.status || order.payment_status)]">
                    {{ formatStatus(order.status || order.payment_status) }}
                  </span>
                </div>
                <p>{{ order.user?.name || 'Guest customer' }} · {{ formatDate(order.created_at) }}</p>
                <div class="activity-meta">
                  <span>₹{{ formatCurrency(order.total_amount) }}</span>
                  <span>{{ normalizedItems(order.items).length }} item(s)</span>
                </div>
              </div>
            </div>

            <div v-else class="empty-state">No orders yet.</div>
          </article>

          <article class="panel">
            <div class="panel-header">
              <div>
                <p class="panel-label">Recent requests</p>
                <h3>Product submission queue</h3>
              </div>
              <router-link to="/seller/products" class="panel-link">Manage requests</router-link>
            </div>

            <div v-if="loading" class="loading-stack">
              <div v-for="i in 3" :key="`request-${i}`" class="skeleton-card">
                <div class="skeleton-line w-36"></div>
                <div class="skeleton-line w-28"></div>
                <div class="skeleton-line w-20"></div>
              </div>
            </div>

            <div v-else-if="recentRequests.length" class="activity-list">
              <div v-for="request in recentRequests" :key="request.id" class="activity-card">
                <div class="activity-top">
                  <strong>{{ request.name }}</strong>
                  <span :class="['status-pill', request.status]">{{ formatStatus(request.status) }}</span>
                </div>
                <p>{{ request.category?.name || 'Uncategorized' }} · {{ formatDate(request.created_at) }}</p>
                <div class="activity-meta">
                  <span>₹{{ formatCurrency(request.price) }}</span>
                  <span>{{ request.stock }} stock</span>
                </div>
              </div>
            </div>

            <div v-else class="empty-state">No requests yet.</div>
          </article>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup>
import SellerSidebar from '@/components/SellerSidebar.vue'
import api from '../../axios'
import { computed, onMounted, ref } from 'vue'

const totalEarnings = ref(0)
const totalOrders = ref(0)
const totalRequests = ref(0)
const pendingRequests = ref(0)
const allRequests = ref([])
const recentOrders = ref([])
const recentRequests = ref([])
const loading = ref(true)
const error = ref('')

const formatCurrency = (value) => (Number(value) || 0).toLocaleString('en-IN')

const formatDate = (value) => {
  if (!value) return 'N/A'
  const parsed = new Date(value)
  if (Number.isNaN(parsed.getTime())) return 'N/A'
  return parsed.toLocaleDateString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric'
  })
}

const formatStatus = (status) => {
  const value = String(status || 'pending').trim().toLowerCase()
  return value ? value.replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase()) : 'Pending'
}

const statusClass = (status) => {
  const value = String(status || 'pending').toLowerCase()
  if (['paid', 'completed', 'delivered', 'success'].includes(value)) return 'success'
  if (['rejected', 'failed', 'cancelled', 'canceled'].includes(value)) return 'danger'
  return 'warning'
}

const normalizedItems = (items) => {
  if (!items) return []
  if (typeof items === 'string') {
    try {
      const parsed = JSON.parse(items)
      return Array.isArray(parsed) ? parsed : []
    } catch {
      return []
    }
  }
  return Array.isArray(items) ? items : []
}

const getAuthHeaders = () => {
  const token = localStorage.getItem('token') || localStorage.getItem('sellerToken')
  return token ? { Authorization: `Bearer ${token}` } : {}
}

const fetchDashboard = async () => {
  loading.value = true
  error.value = ''

  try {
    const [earningsRes, ordersRes, requestsRes] = await Promise.all([
      api.get('/seller/earnings', { headers: getAuthHeaders() }),
      api.get('/seller/orders', { headers: getAuthHeaders() }),
      api.get('/seller/product-requests', { headers: getAuthHeaders() })
    ])

    totalEarnings.value = Number(earningsRes?.data?.totalEarnings) || 0
    totalOrders.value = Number(earningsRes?.data?.totalOrders) || 0
    recentOrders.value = Array.isArray(ordersRes?.data?.orders) ? ordersRes.data.orders.slice(0, 5) : []
    allRequests.value = Array.isArray(requestsRes?.data) ? requestsRes.data : []
    recentRequests.value = allRequests.value.slice(0, 5)
    totalRequests.value = allRequests.value.length
    pendingRequests.value = allRequests.value.filter((request) => String(request.status || '').toLowerCase() === 'pending').length
  } catch (err) {
    console.error('Failed to fetch dashboard data', err)
    error.value = err?.response?.data?.message || 'Unable to load seller dashboard right now.'
  } finally {
    loading.value = false
  }
}

const refreshAll = async () => {
  await fetchDashboard()
}

onMounted(fetchDashboard)
</script>

<style scoped>
.seller-dashboard {
  display: flex;
  min-height: 100vh;
  background:
    radial-gradient(circle at top left, rgba(14, 165, 233, 0.08), transparent 28%),
    linear-gradient(180deg, #f8fafc 0%, #f4f6f8 100%);
}

.main {
  flex: 1;
  min-width: 0;
}

.content {
  padding: 1rem 1.25rem 1.4rem;
  display: grid;
  gap: 1rem;
}

.hero-card {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 1rem;
  padding: 1.1rem 1.25rem;
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid #e2e8f0;
  border-radius: 1.2rem;
  box-shadow: 0 14px 32px rgba(15, 23, 42, 0.06);
}

.eyebrow,
.panel-label {
  margin: 0 0 0.25rem;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  font-size: 0.72rem;
  font-weight: 800;
  color: #0ea5e9;
}

.hero-card h2,
.panel h3 {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 900;
  color: #0f172a;
}

.hero-copy {
  margin: 0.35rem 0 0;
  color: #64748b;
  font-size: 0.92rem;
}

.hero-actions {
  display: flex;
  gap: 0.7rem;
  align-items: flex-start;
}

.btn {
  border: none;
  border-radius: 0.75rem;
  padding: 0.7rem 1rem;
  cursor: pointer;
  font-weight: 700;
  font-size: 0.86rem;
  transition: transform 0.18s ease, opacity 0.18s ease;
}

.btn:hover {
  transform: translateY(-1px);
}

.btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
  transform: none;
}

.btn-ghost {
  background: #f8fafc;
  border: 1px solid #cbd5e1;
  color: #334155;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem;
}

.stat-card {
  border-radius: 1rem;
  padding: 0.95rem 1rem;
  background: #fff;
  border: 1px solid #e2e8f0;
  box-shadow: 0 10px 22px rgba(15, 23, 42, 0.05);
}

.stat-card span {
  display: block;
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #64748b;
}

.stat-card strong {
  display: block;
  margin-top: 0.35rem;
  font-size: 1.35rem;
  color: #0f172a;
}

.stat-card p {
  margin: 0.35rem 0 0;
  color: #64748b;
  font-size: 0.82rem;
}

.stat-card.emerald strong { color: #15803d; }
.stat-card.sky strong { color: #0369a1; }
.stat-card.amber strong { color: #b45309; }
.stat-card.rose strong { color: #be123c; }

.alert.error {
  border: 1px solid #fecaca;
  background: #fff1f2;
  color: #be123c;
  border-radius: 0.9rem;
  padding: 0.8rem 1rem;
  font-size: 0.92rem;
}

.split-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
}

.panel {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  box-shadow: 0 12px 28px rgba(15, 23, 42, 0.05);
  padding: 1rem;
  min-height: 0;
}

.panel-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 0.9rem;
}

.panel-link {
  color: #0ea5e9;
  text-decoration: none;
  font-weight: 700;
  font-size: 0.86rem;
}

.loading-stack,
.activity-list {
  display: grid;
  gap: 0.7rem;
}

.skeleton-card {
  border: 1px solid #e2e8f0;
  border-radius: 0.9rem;
  background: #f8fafc;
  padding: 0.9rem;
}

.skeleton-line {
  height: 0.85rem;
  border-radius: 999px;
  background: #e2e8f0;
  animation: pulse 1.2s ease-in-out infinite;
}

.w-40 { width: 10rem; }
.w-36 { width: 9rem; }
.w-28 { width: 7rem; margin-top: 0.5rem; }
.w-20 { width: 5rem; margin-top: 0.5rem; }

@keyframes pulse {
  0%, 100% { opacity: 0.65; }
  50% { opacity: 1; }
}

.activity-card {
  border: 1px solid #e2e8f0;
  border-radius: 0.95rem;
  background: #f8fafc;
  padding: 0.9rem 0.95rem;
}

.activity-top {
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  align-items: center;
}

.activity-top strong {
  color: #0f172a;
}

.activity-card p,
.activity-meta {
  margin: 0.3rem 0 0;
  color: #64748b;
  font-size: 0.82rem;
}

.activity-meta {
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
}

.status-pill {
  display: inline-flex;
  align-items: center;
  padding: 0.35rem 0.7rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}

.status-pill.success { background: #dcfce7; color: #166534; }
.status-pill.warning { background: #fff3cd; color: #856404; }
.status-pill.danger { background: #fee2e2; color: #991b1b; }

.empty-state {
  border: 1px dashed #cbd5e1;
  border-radius: 1rem;
  background: rgba(255, 255, 255, 0.8);
  padding: 1.5rem 1rem;
  text-align: center;
  color: #64748b;
}

@media (max-width: 1024px) {
  .split-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 900px) {
  .content {
    padding: 1rem;
  }

  .stats-grid {
    grid-template-columns: 1fr;
  }

  .hero-actions {
    width: 100%;
    justify-content: flex-start;
  }
}
</style>
