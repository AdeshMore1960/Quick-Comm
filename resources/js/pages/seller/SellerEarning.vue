<template>
  <div class="seller-dashboard">
    <SellerSidebar />

    <div class="main">
      <div class="content">
        <section class="hero-card">
          <div>
            <p class="eyebrow">Seller workspace</p>
            <h2>Earnings</h2>
            <p class="hero-copy">Review performance, monitor revenue, and track recent order payouts.</p>
          </div>

          <button class="btn btn-ghost" @click="fetchEarnings" :disabled="loading">
            {{ loading ? 'Refreshing...' : 'Refresh' }}
          </button>
        </section>

        <section class="stats-grid">
          <article class="stat-card emerald">
            <span>Total Earnings</span>
            <strong>₹{{ formatPrice(totalEarnings) }}</strong>
          </article>
          <article class="stat-card sky">
            <span>Total Orders</span>
            <strong>{{ totalOrders }}</strong>
          </article>
          <article class="stat-card amber">
            <span>Average Order Value</span>
            <strong>₹{{ formatPrice(avgOrderValue) }}</strong>
          </article>
          <article class="stat-card slate">
            <span>Recent Orders</span>
            <strong>{{ orders.length }}</strong>
          </article>
        </section>

        <section class="toolbar-card">
          <input
            v-model.trim="searchTerm"
            type="search"
            class="search-input"
            placeholder="Search by order id, customer, or status..."
          />

          <select v-model="statusFilter" class="filter-select">
            <option value="all">All statuses</option>
            <option value="pending">Pending</option>
            <option value="processing">Processing</option>
            <option value="shipped">Shipped</option>
            <option value="delivered">Delivered</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </section>

        <p v-if="error" class="alert error">{{ error }}</p>

        <div v-if="loading" class="state-panel">Loading earnings and recent orders...</div>

        <div v-else-if="filteredOrders.length" class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Order</th>
                <th>Customer</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in filteredOrders" :key="order.id">
                <td>
                  <strong>#{{ order.id }}</strong>
                </td>
                <td>
                  <p class="cell-title">{{ order.user?.name || 'Guest customer' }}</p>
                  <p class="cell-subtitle">{{ order.user?.email || 'No email' }}</p>
                </td>
                <td>₹{{ formatPrice(getOrderTotal(order)) }}</td>
                <td>
                  <span :class="['status-pill', statusClass(order.status)]">{{ formatStatus(order.status) }}</span>
                </td>
                <td>{{ formatDate(order.created_at) }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-else class="empty-state">No recent orders match your filters.</div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import SellerSidebar from '@/components/SellerSidebar.vue'
import api from '../../axios'

const loading = ref(true)
const error = ref('')
const totalEarnings = ref(0)
const totalOrders = ref(0)
const orders = ref([])
const searchTerm = ref('')
const statusFilter = ref('all')

const getAuthHeaders = () => {
  const token = localStorage.getItem('token') || localStorage.getItem('sellerToken')
  return token ? { Authorization: `Bearer ${token}` } : {}
}

const formatDate = (dateString) => {
  if (!dateString) return 'N/A'
  const parsed = new Date(dateString)
  if (Number.isNaN(parsed.getTime())) return 'N/A'
  return parsed.toLocaleDateString('en-IN', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

const formatPrice = (value) => (Number(value) || 0).toLocaleString('en-IN')

const getOrderTotal = (order) => Number(order?.total_amount ?? order?.total_price ?? 0)

const formatStatus = (status) => {
  const value = String(status || 'pending').trim().toLowerCase()
  return value ? value.charAt(0).toUpperCase() + value.slice(1) : 'Pending'
}

const statusClass = (status) => {
  const value = String(status || '').toLowerCase()
  if (value === 'delivered') return 'success'
  if (value === 'shipped') return 'info'
  if (value === 'cancelled' || value === 'canceled') return 'danger'
  return 'warning'
}

const avgOrderValue = computed(() => {
  const count = Number(totalOrders.value) || 0
  if (!count) return 0
  return Number(totalEarnings.value || 0) / count
})

const filteredOrders = computed(() => {
  const search = String(searchTerm.value || '').toLowerCase().trim()
  const status = String(statusFilter.value || 'all').toLowerCase()

  return orders.value.filter((order) => {
    const orderStatus = String(order.status || 'pending').toLowerCase()
    const matchesStatus = status === 'all' || orderStatus === status
    if (!matchesStatus) return false
    if (!search) return true

    const haystack = [
      order.id,
      order.user?.name,
      order.user?.email,
      order.status,
      getOrderTotal(order)
    ]
      .filter(Boolean)
      .join(' ')
      .toLowerCase()

    return haystack.includes(search)
  })
})

const fetchEarnings = async () => {
  loading.value = true
  error.value = ''

  try {
    const res = await api.get('/seller/earnings', { headers: getAuthHeaders() })
    totalEarnings.value = Number(res?.data?.totalEarnings) || 0
    totalOrders.value = Number(res?.data?.totalOrders) || 0
    orders.value = Array.isArray(res?.data?.recentOrders) ? res.data.recentOrders : []
  } catch (err) {
    console.error('Failed to fetch earnings:', err)
    error.value = err?.response?.data?.message || 'Unable to load earnings right now.'
  } finally {
    loading.value = false
  }
}

onMounted(fetchEarnings)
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
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.hero-card,
.toolbar-card {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.9rem;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: rgba(255, 255, 255, 0.92);
  padding: 1rem 1.1rem;
  box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06);
}

.eyebrow {
  margin: 0 0 0.2rem;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  font-size: 0.72rem;
  font-weight: 800;
  color: #0284c7;
}

.hero-card h2 {
  margin: 0;
  color: #0f172a;
  font-size: 1.45rem;
}

.hero-copy {
  margin: 0.3rem 0 0;
  color: #64748b;
  font-size: 0.92rem;
}

.btn {
  border: none;
  border-radius: 0.8rem;
  padding: 0.62rem 0.95rem;
  font-size: 0.86rem;
  font-weight: 700;
  cursor: pointer;
}

.btn-ghost {
  background: #fff;
  color: #0f172a;
  border: 1px solid #cbd5e1;
}

.btn-ghost:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.stats-grid {
  display: grid;
  gap: 0.8rem;
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.stat-card {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
  padding: 0.85rem 0.95rem;
  box-shadow: 0 8px 20px rgba(15, 23, 42, 0.05);
}

.stat-card span {
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  font-weight: 800;
  color: #64748b;
}

.stat-card strong {
  display: block;
  margin-top: 0.35rem;
  font-size: 1.25rem;
  font-weight: 900;
  color: #0f172a;
}

.stat-card.emerald strong { color: #15803d; }
.stat-card.sky strong { color: #0369a1; }
.stat-card.amber strong { color: #b45309; }
.stat-card.slate strong { color: #334155; }

.toolbar-card {
  justify-content: flex-start;
}

.search-input,
.filter-select {
  border: 1px solid #cbd5e1;
  border-radius: 0.75rem;
  background: #fff;
  color: #334155;
  padding: 0.68rem 0.8rem;
  font-size: 0.9rem;
}

.search-input {
  min-width: min(100%, 320px);
  flex: 1;
}

.search-input:focus,
.filter-select:focus {
  outline: none;
  border-color: #38bdf8;
  box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15);
}

.alert.error {
  border: 1px solid #fecdd3;
  background: #fff1f2;
  color: #9f1239;
  padding: 0.75rem 0.9rem;
  border-radius: 0.85rem;
  font-size: 0.9rem;
}

.state-panel,
.empty-state {
  border: 1px dashed #cbd5e1;
  background: rgba(255, 255, 255, 0.8);
  color: #64748b;
  border-radius: 1rem;
  text-align: center;
  padding: 1.2rem;
}

.table-wrap {
  max-height: min(65vh, 700px);
  overflow-x: auto;
  overflow-y: auto;
  scrollbar-width: thin;
  scrollbar-color: #94a3b8 #e2e8f0;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
  box-shadow: 0 12px 26px rgba(15, 23, 42, 0.06);
}

table {
  width: 100%;
  min-width: 820px;
  border-collapse: collapse;
}

th,
td {
  padding: 0.82rem 0.9rem;
  text-align: left;
  border-bottom: 1px solid #e2e8f0;
}

th {
  position: sticky;
  top: 0;
  z-index: 1;
  background: #f8fafc;
  font-size: 0.75rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #475569;
}

tr:hover td {
  background: #f8fafc;
}

.cell-title {
  margin: 0;
  font-weight: 700;
  color: #0f172a;
}

.cell-subtitle {
  margin: 0.12rem 0 0;
  font-size: 0.78rem;
  color: #64748b;
}

.status-pill {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 0.23rem 0.62rem;
  font-size: 0.73rem;
  font-weight: 800;
  text-transform: uppercase;
}

.status-pill.warning { background: #fef3c7; color: #92400e; }
.status-pill.info { background: #dbeafe; color: #1d4ed8; }
.status-pill.success { background: #dcfce7; color: #166534; }
.status-pill.danger { background: #fee2e2; color: #b91c1c; }

@media (max-width: 960px) {
  .content {
    padding: 0.95rem;
  }

  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }

  .toolbar-card {
    align-items: stretch;
  }

  .search-input,
  .filter-select {
    width: 100%;
  }
}
</style>
