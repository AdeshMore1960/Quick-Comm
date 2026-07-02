<template>
  <div class="seller-dashboard">
    <SellerSidebar />

    <div class="main">
      <div class="content">
        <section class="hero-card">
          <div>
            <p class="eyebrow">Seller workspace</p>
            <h2>Orders</h2>
            <p class="hero-copy">Track customer orders, monitor fulfillment, and update delivery status.</p>
          </div>

          <div class="hero-actions">
            <button class="btn btn-ghost" @click="fetchOrders" :disabled="loading">
              {{ loading ? 'Refreshing...' : 'Refresh' }}
            </button>
          </div>
        </section>

        <section class="stats-grid">
          <article class="stat-card slate">
            <span>Total Orders</span>
            <strong>{{ orderStats.total }}</strong>
          </article>
          <article class="stat-card amber">
            <span>Pending / Processing</span>
            <strong>{{ orderStats.inProgress }}</strong>
          </article>
          <article class="stat-card sky">
            <span>Shipped</span>
            <strong>{{ orderStats.shipped }}</strong>
          </article>
          <article class="stat-card emerald">
            <span>Delivered</span>
            <strong>{{ orderStats.delivered }}</strong>
          </article>
          <article class="stat-card rose">
            <span>Cancelled</span>
            <strong>{{ orderStats.cancelled }}</strong>
          </article>
          <article class="stat-card violet">
            <span>Total Revenue</span>
            <strong>₹{{ formatPrice(orderStats.revenue) }}</strong>
          </article>
        </section>

        <section class="toolbar-card">
          <div class="toolbar-field">
            <label>Search</label>
            <input v-model.trim="searchTerm" type="search" placeholder="Order id, customer, product..." />
          </div>
          <div class="toolbar-field">
            <label>Status</label>
            <select v-model="statusFilter">
              <option value="all">All statuses</option>
              <option value="pending">Pending</option>
              <option value="processing">Processing</option>
              <option value="shipped">Shipped</option>
              <option value="delivered">Delivered</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </div>
        </section>

        <div v-if="error" class="alert error">{{ error }}</div>

        <div v-if="loading" class="state-panel">Loading orders...</div>

        <div v-else-if="filteredOrders.length" class="table-wrap">
          <table class="order-table">
            <thead>
              <tr>
                <th>Order</th>
                <th>Customer</th>
                <th>Items</th>
                <th>Total</th>
                <th>Placed On</th>
                <th>Status</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in filteredOrders" :key="order.id">
                <td>
                  <div class="cell-title">#{{ order.id }}</div>
                  <small>{{ normalizedItems(order).length }} seller item(s)</small>
                </td>
                <td>
                  <div class="cell-title">{{ order.user?.name || 'Guest customer' }}</div>
                  <small>{{ order.user?.email || 'No email' }}</small>
                </td>
                <td>
                  <ul class="item-list">
                    <li v-for="item in normalizedItems(order).slice(0, 2)" :key="item.id || `${order.id}-${item.product?.id}-${item.quantity}`">
                      {{ itemName(item) }} x {{ item.quantity || 1 }}
                    </li>
                    <li v-if="normalizedItems(order).length > 2" class="muted">
                      +{{ normalizedItems(order).length - 2 }} more
                    </li>
                  </ul>
                </td>
                <td>₹{{ formatPrice(getOrderTotal(order)) }}</td>
                <td>{{ formatDate(order.created_at) }}</td>
                <td>
                  <div class="status-cell">
                    <select
                      :class="['status-select', statusClass(order.status)]"
                      :value="String(order.status || 'pending').toLowerCase()"
                      :disabled="updatingOrderId === order.id"
                      @change="onStatusChange(order, $event.target.value)"
                    >
                      <option value="pending">Pending</option>
                      <option value="processing">Processing</option>
                      <option value="shipped">Shipped</option>
                      <option value="delivered">Delivered</option>
                      <option value="cancelled">Cancelled</option>
                    </select>
                  </div>
                </td>
                <td>
                  <button class="btn btn-ghost btn-small" @click="openDetails(order)">View</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-else class="empty-state">No orders match your current filters.</div>
      </div>

      <div v-if="showDetails" class="overlay details-overlay" @click.self="closeDetails">
        <div class="details-modal">
          <div class="details-header">
            <div>
              <p class="eyebrow">Order Details</p>
              <h3>#{{ selectedOrder?.id }}</h3>
            </div>
            <button class="btn btn-ghost btn-small" @click="closeDetails">Close</button>
          </div>

          <div v-if="selectedOrder" class="details-body">
            <section class="details-grid">
              <article class="detail-card">
                <span>Customer</span>
                <strong>{{ selectedOrder.user?.name || selectedOrder.customer_name || 'Guest customer' }}</strong>
                <small>{{ selectedOrder.user?.email || 'No email' }}</small>
                <small v-if="selectedOrder.user?.phone">{{ selectedOrder.user.phone }}</small>
              </article>
              <article class="detail-card">
                <span>Payment</span>
                <strong>{{ String(selectedOrder.payment_status || 'pending').toUpperCase() }}</strong>
                <small>Method: {{ String(selectedOrder.payment_method || 'N/A').toUpperCase() }}</small>
              </article>
              <article class="detail-card">
                <span>Placed On</span>
                <strong>{{ formatDate(selectedOrder.created_at) }}</strong>
                <small>Status: {{ formatStatus(selectedOrder.status) }}</small>
              </article>
              <article class="detail-card">
                <span>Seller Total</span>
                <strong>₹{{ formatPrice(getOrderTotal(selectedOrder)) }}</strong>
                <small>{{ normalizedItems(selectedOrder).length }} item(s)</small>
              </article>
            </section>

            <section class="shipping-block">
              <span>Shipping Address</span>
              <p>{{ selectedOrder.shipping_address || 'No shipping address available.' }}</p>
            </section>

            <section class="sold-items">
              <h4>Sold Items (Your products)</h4>
              <div v-if="normalizedItems(selectedOrder).length" class="sold-list">
                <article
                  v-for="item in normalizedItems(selectedOrder)"
                  :key="item.id || `${selectedOrder.id}-${item.product_id}-${item.quantity}`"
                  class="sold-item"
                >
                  <img v-if="itemImage(item)" :src="itemImage(item)" alt="Sold product" class="sold-thumb" />
                  <div class="sold-info">
                    <strong>{{ itemName(item) }}</strong>
                    <small>Qty: {{ item.quantity || 1 }}</small>
                    <small>Unit Price: ₹{{ formatPrice(itemPrice(item)) }}</small>
                    <small>Subtotal: ₹{{ formatPrice(itemSubtotal(item)) }}</small>
                  </div>
                </article>
              </div>
              <p v-else class="muted">No seller items found for this order.</p>
            </section>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import SellerSidebar from '@/components/SellerSidebar.vue'
import api from '../../axios'

const orders = ref([])
const loading = ref(true)
const error = ref('')
const searchTerm = ref('')
const statusFilter = ref('all')
const updatingOrderId = ref(null)
const showDetails = ref(false)
const selectedOrder = ref(null)

const getAuthHeaders = () => {
  const token = localStorage.getItem('token') || localStorage.getItem('sellerToken')
  return token ? { Authorization: `Bearer ${token}` } : {}
}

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

const formatPrice = (value) => (Number(value) || 0).toLocaleString('en-IN')

const normalizedItems = (order) => {
  const source = order?.items_details ?? order?.items
  if (!source) return []
  if (typeof source === 'string') {
    try {
      const parsed = JSON.parse(source)
      return Array.isArray(parsed) ? parsed : []
    } catch {
      return []
    }
  }
  return Array.isArray(source) ? source : []
}

const getOrderTotal = (order) => Number(order?.seller_total ?? order?.total_amount ?? order?.total_price ?? 0)

const itemName = (item) => item?.product?.name || item?.product_name || item?.name || `Product #${item?.product_id || ''}`
const itemPrice = (item) => Number(item?.price ?? item?.product?.price ?? 0)
const itemSubtotal = (item) => itemPrice(item) * Number(item?.quantity || 1)
const itemImage = (item) => {
  const image = String(item?.product?.image || item?.image || '').trim()
  if (!image) return ''
  if (image.startsWith('http')) return image
  return `${import.meta.env.VITE_API_URL.replace('/api', '')}/storage/${image.replace(/^\/+/, '').replace(/^storage\//, '')}`
}

const openDetails = (order) => {
  selectedOrder.value = order
  showDetails.value = true
}

const closeDetails = () => {
  showDetails.value = false
  selectedOrder.value = null
}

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

const filteredOrders = computed(() => {
  const search = String(searchTerm.value || '').toLowerCase().trim()
  const status = String(statusFilter.value || 'all').toLowerCase()

  return orders.value.filter((order) => {
    const orderStatus = String(order.status || 'pending').toLowerCase()
    const matchesStatus = status === 'all' || orderStatus === status
    if (!matchesStatus) return false
    if (!search) return true

    const itemText = normalizedItems(order)
      .map((item) => `${itemName(item)} ${item.quantity || ''}`)
      .join(' ')

    const haystack = [
      order.id,
      order.user?.name,
      order.user?.email,
      order.status,
      itemText
    ]
      .filter(Boolean)
      .join(' ')
      .toLowerCase()

    return haystack.includes(search)
  })
})

const orderStats = computed(() => {
  const list = Array.isArray(orders.value) ? orders.value : []
  const byStatus = (value) => list.filter((order) => String(order.status || '').toLowerCase() === value).length

  return {
    total: list.length,
    inProgress: byStatus('pending') + byStatus('processing'),
    shipped: byStatus('shipped'),
    delivered: byStatus('delivered'),
    cancelled: byStatus('cancelled') + byStatus('canceled'),
    revenue: list.reduce((sum, order) => sum + getOrderTotal(order), 0)
  }
})

const fetchOrders = async () => {
  loading.value = true
  error.value = ''
  try {
    const res = await api.get('/seller/orders', { headers: getAuthHeaders() })
    const payload = res?.data
    const rows = Array.isArray(payload?.orders) ? payload.orders : Array.isArray(payload) ? payload : []
    orders.value = rows
  } catch (err) {
    console.error('Error fetching orders:', err)
    error.value = err?.response?.data?.message || 'Failed to load seller orders.'
  } finally {
    loading.value = false
  }
}

const onStatusChange = async (order, newStatus) => {
  const nextStatus = String(newStatus || '').toLowerCase()
  const currentStatus = String(order.status || '').toLowerCase()

  if (!nextStatus || nextStatus === currentStatus) return

  updatingOrderId.value = order.id
  const previousStatus = order.status
  order.status = nextStatus

  try {
    await api.put(`/seller/orders/${order.id}/status`, { status: nextStatus }, { headers: getAuthHeaders() })
  } catch (err) {
    order.status = previousStatus
    console.error('Failed to update order status:', err)
    error.value = err?.response?.data?.message || 'Failed to update order status.'
  } finally {
    updatingOrderId.value = null
  }
}

onMounted(fetchOrders)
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

.eyebrow {
  margin: 0 0 0.25rem;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  font-size: 0.72rem;
  font-weight: 800;
  color: #0ea5e9;
}

.hero-card h2 {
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
  align-items: flex-start;
}

.btn {
  border: none;
  border-radius: 0.85rem;
  padding: 0.64rem 1rem;
  font-size: 0.86rem;
  font-weight: 700;
  cursor: pointer;
}

.btn-ghost {
  background: #fff;
  color: #0f172a;
  border: 1px solid #cbd5e1;
}

.btn-small {
  padding: 0.45rem 0.7rem;
  font-size: 0.78rem;
}

.btn-ghost:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.stats-grid {
  display: grid;
  gap: 0.8rem;
  grid-template-columns: repeat(6, minmax(0, 1fr));
}

.stat-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  padding: 0.8rem 0.9rem;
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
  font-size: 1.2rem;
  font-weight: 900;
  color: #0f172a;
}

.stat-card.amber strong { color: #b45309; }
.stat-card.sky strong { color: #0369a1; }
.stat-card.emerald strong { color: #047857; }
.stat-card.rose strong { color: #be123c; }
.stat-card.violet strong { color: #6d28d9; }

.toolbar-card {
  display: grid;
  grid-template-columns: 1.2fr 0.8fr;
  gap: 0.8rem;
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  padding: 0.85rem;
}

.toolbar-field {
  display: grid;
  gap: 0.45rem;
}

.toolbar-field label {
  font-size: 0.73rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  font-weight: 800;
  color: #64748b;
}

.toolbar-field input,
.toolbar-field select {
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 0.75rem;
  padding: 0.68rem 0.8rem;
  font-size: 0.9rem;
  background: #fff;
}

.toolbar-field input:focus,
.toolbar-field select:focus {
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
  background: #fff;
  border-radius: 1rem;
  box-shadow: 0 12px 26px rgba(15, 23, 42, 0.06);
}

.order-table {
  width: 100%;
  min-width: 980px;
  border-collapse: collapse;
}

.order-table th,
.order-table td {
  padding: 0.82rem 0.88rem;
  text-align: left;
  border-bottom: 1px solid #e2e8f0;
  vertical-align: top;
}

.order-table th {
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

.order-table tr:hover td {
  background: #f8fafc;
}

.cell-title {
  font-weight: 700;
  color: #0f172a;
}

small,
.muted {
  color: #64748b;
  font-size: 0.78rem;
}

.item-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.2rem;
}

.status-cell {
  display: flex;
  align-items: center;
}

.status-select {
  border: 1px solid #cbd5e1;
  border-radius: 0.65rem;
  padding: 0.45rem 0.55rem;
  font-size: 0.82rem;
  background: #fff;
  font-weight: 700;
  min-width: 140px;
  text-transform: capitalize;
}

.status-select.warning { background: #fffbeb; border-color: #fcd34d; color: #92400e; }
.status-select.info { background: #eff6ff; border-color: #93c5fd; color: #1d4ed8; }
.status-select.success { background: #f0fdf4; border-color: #86efac; color: #166534; }
.status-select.danger { background: #fef2f2; border-color: #fca5a5; color: #b91c1c; }

.overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.56);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}

.details-overlay {
  z-index: 90;
}

.details-modal {
  width: min(960px, 100%);
  max-height: calc(100vh - 2rem);
  overflow: auto;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
  box-shadow: 0 24px 56px rgba(15, 23, 42, 0.28);
  padding: 1rem;
}

.details-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  border-bottom: 1px solid #e2e8f0;
  padding-bottom: 0.75rem;
}

.details-header h3 {
  margin: 0.1rem 0 0;
  color: #0f172a;
}

.details-body {
  margin-top: 0.9rem;
  display: grid;
  gap: 0.9rem;
}

.details-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem;
}

.detail-card {
  border: 1px solid #e2e8f0;
  border-radius: 0.9rem;
  background: #f8fafc;
  padding: 0.8rem;
  display: grid;
  gap: 0.2rem;
}

.detail-card span,
.shipping-block span {
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  font-weight: 800;
  color: #64748b;
}

.detail-card strong {
  color: #0f172a;
}

.shipping-block {
  border: 1px solid #e2e8f0;
  border-radius: 0.9rem;
  background: #f8fafc;
  padding: 0.8rem;
}

.shipping-block p {
  margin: 0.35rem 0 0;
  color: #334155;
  font-size: 0.88rem;
  line-height: 1.5;
}

.sold-items {
  border: 1px solid #e2e8f0;
  border-radius: 0.9rem;
  background: #fff;
  padding: 0.8rem;
}

.sold-items h4 {
  margin: 0;
  color: #0f172a;
}

.sold-list {
  margin-top: 0.75rem;
  display: grid;
  gap: 0.6rem;
}

.sold-item {
  display: grid;
  grid-template-columns: 64px minmax(0, 1fr);
  gap: 0.7rem;
  border: 1px solid #e2e8f0;
  border-radius: 0.75rem;
  padding: 0.55rem;
  background: #f8fafc;
}

.sold-thumb {
  width: 64px;
  height: 64px;
  object-fit: cover;
  border-radius: 0.6rem;
  border: 1px solid #cbd5e1;
  background: #fff;
}

.sold-info {
  display: grid;
  gap: 0.15rem;
}

.sold-info strong {
  color: #0f172a;
  font-size: 0.9rem;
}

.sold-info small {
  color: #475569;
}

@media (max-width: 1200px) {
  .stats-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 900px) {
  .content {
    padding: 0.9rem;
  }

  .stats-grid,
  .toolbar-card,
  .details-grid {
    grid-template-columns: 1fr;
  }
}
</style>
