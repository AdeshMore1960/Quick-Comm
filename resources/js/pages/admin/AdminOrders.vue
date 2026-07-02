<template>
  <div class="admin-layout">
    <AdminSidebar />

    <div class="main-content">
      <AdminHeader title="Orders" subtitle="Review purchases, payment status, and customer details." />

      <div class="orders-shell">
        <section class="hero-card">
          <div>
            <p class="eyebrow">Order management</p>
            <h2>All Orders</h2>
            <p class="hero-copy">Search orders, inspect items, and open a full breakdown without leaving the page.</p>
          </div>

          <div class="hero-actions">
            <input v-model.trim="searchTerm" type="search" class="search-input" placeholder="Search name, email, order ID" />
            <select v-model="statusFilter" class="filter-select">
              <option value="all">All statuses</option>
              <option value="pending">Pending</option>
              <option value="paid">Paid</option>
              <option value="completed">Completed</option>
              <option value="failed">Failed</option>
            </select>
          </div>
        </section>

        <section class="stats-grid">
          <article class="stat-card">
            <span>Total Orders</span>
            <strong>{{ orderStats.total }}</strong>
          </article>
          <article class="stat-card amber">
            <span>Pending</span>
            <strong>{{ orderStats.pending }}</strong>
          </article>
          <article class="stat-card emerald">
            <span>Paid</span>
            <strong>{{ orderStats.paid }}</strong>
          </article>
          <article class="stat-card sky">
            <span>Revenue</span>
            <strong>₹{{ formatPrice(orderStats.revenue) }}</strong>
          </article>
        </section>

        <div v-if="error" class="alert error">{{ error }}</div>

        <div v-if="loading" class="loading-grid">
          <div v-for="i in 3" :key="i" class="loading-card">
            <div class="loading-line w-32"></div>
            <div class="loading-line w-20"></div>
            <div class="loading-block"></div>
          </div>
        </div>

        <div v-else-if="filteredOrders.length" class="table-wrap">
          <table class="orders-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Customer</th>
                <th>Email</th>
                <th>Total</th>
                <th>Method</th>
                <th>Status</th>
                <th>Items</th>
                <th>Date</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in filteredOrders" :key="order.id">
                <td>#{{ order.id }}</td>
                <td>
                  <div class="customer-cell">
                    <strong>{{ order.customer_name || 'Guest customer' }}</strong>
                    <span>{{ order.shipping_address || 'No shipping address' }}</span>
                  </div>
                </td>
                <td>{{ order.user?.email || 'Guest' }}</td>
                <td>₹{{ formatPrice(order.total_amount) }}</td>
                <td>{{ order.payment_method || 'Not specified' }}</td>
                <td><span :class="['status', statusClass(order)]">{{ formatStatus(order.payment_status) }}</span></td>
                <td>{{ normalizedItems(order).length }}</td>
                <td>{{ formatDate(order.created_at) }}</td>
                <td><button class="btn btn-view" @click="openModal(order)">View</button></td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-else class="empty-state">
          <h3>No orders found</h3>
          <p>Try clearing the filters or search a different order or customer.</p>
        </div>
      </div>

      <div v-if="showModal" class="overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <div>
              <p class="eyebrow">Order details</p>
              <h3>Order #{{ selectedOrder?.id }}</h3>
            </div>
            <button class="close-btn" @click="closeModal">&times;</button>
          </div>

          <div v-if="selectedOrder" class="modal-body">
            <div v-if="loadingOrderDetails" class="muted">Loading order details...</div>

            <div class="detail-grid">
              <div class="detail-card">
                <span>Customer</span>
                <strong>{{ selectedOrder.customer_name || 'Guest customer' }}</strong>
              </div>
              <div class="detail-card">
                <span>Email</span>
                <strong>{{ selectedOrder.user?.email || 'Guest' }}</strong>
              </div>
              <div class="detail-card">
                <span>Phone</span>
                <strong>{{ selectedOrder.user?.phone || 'Not available' }}</strong>
              </div>
              <div class="detail-card">
                <span>Total</span>
                <strong>₹{{ formatPrice(selectedOrder.total_amount) }}</strong>
              </div>
              <div class="detail-card">
                <span>Payment Method</span>
                <strong>{{ selectedOrder.payment_method || 'Not specified' }}</strong>
              </div>
              <div class="detail-card">
                <span>Payment Status</span>
                <strong>{{ formatStatus(selectedOrder.payment_status) }}</strong>
              </div>
              <div class="detail-card">
                <span>Order Status</span>
                <strong>{{ formatStatus(selectedOrder.status || 'pending') }}</strong>
              </div>
              <div class="detail-card">
                <span>Placed On</span>
                <strong>{{ formatDate(selectedOrder.created_at) }}</strong>
              </div>
            </div>

            <div class="address-block">
              <span>Shipping Address</span>
              <p>{{ selectedOrder.shipping_address || 'Address not available' }}</p>
            </div>

            <div class="items-block">
              <div class="items-header">Order Items</div>
              <ul v-if="normalizedItems(selectedOrder).length" class="items-list">
                <li v-for="(item, index) in normalizedItems(selectedOrder)" :key="index">
                  <div>
                    <strong>{{ item.product?.name || item.name || 'Product' }}</strong>
                    <p>Qty: {{ item.quantity }}</p>
                    <p v-if="item.product?.seller?.name">Seller: {{ item.product.seller.name }}</p>
                  </div>
                  <div class="item-price">₹{{ formatPrice(Number(item.price || 0) * Number(item.quantity || 1)) }}</div>
                </li>
              </ul>
              <p v-else class="muted">No item data is available for this order.</p>
            </div>

            <div class="modal-footer">
              <span :class="['status', statusClass(selectedOrder)]">{{ formatStatus(selectedOrder.payment_status) }}</span>
              <span class="muted">Placed {{ formatDate(selectedOrder.created_at) }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import api from '../../axios';
import AdminSidebar from '@/components/AdminSidebar.vue';
import AdminHeader from '@/components/AdminHeader.vue';

export default {
  components: {
    AdminSidebar,
    AdminHeader
  },
  data() {
    return {
      orders: [],
      loading: true,
      error: '',
      searchTerm: '',
      statusFilter: 'all',
      showModal: false,
      selectedOrder: null,
      loadingOrderDetails: false
    };
  },
  computed: {
    filteredOrders() {
      const search = String(this.searchTerm || '').toLowerCase().trim();
      const statusFilter = String(this.statusFilter || 'all').toLowerCase();

      return this.orders.filter((order) => {
        const status = String(order.payment_status || '').toLowerCase();
        const matchesStatus = statusFilter === 'all' || status === statusFilter;

        if (!matchesStatus) return false;
        if (!search) return true;

        const haystack = [
          order.id,
          order.customer_name,
          order.user?.email,
          order.user?.phone,
          order.payment_method,
          order.shipping_address,
          order.payment_status,
          order.status
        ]
          .filter(Boolean)
          .join(' ')
          .toLowerCase();

        return haystack.includes(search);
      });
    },
    orderStats() {
      const list = Array.isArray(this.orders) ? this.orders : [];

      return {
        total: list.length,
        pending: list.filter((order) => String(order.payment_status || '').toLowerCase() === 'pending').length,
        paid: list.filter((order) => ['paid', 'completed', 'success'].includes(String(order.payment_status || '').toLowerCase())).length,
        revenue: list.reduce((sum, order) => sum + (Number(order.total_amount) || 0), 0)
      };
    }
  },
  async mounted() {
    this.error = '';
    try {
      const res = await api.get('/admin/orders', {
        headers: {
          Authorization: `Bearer ${localStorage.getItem('token')}`
        }
      });
      this.orders = Array.isArray(res.data) ? res.data : Array.isArray(res.data?.data) ? res.data.data : [];
    } catch (error) {
      console.error('Error fetching orders:', error);
      this.error = error?.response?.data?.message || 'Unable to load orders right now.';
    } finally {
      this.loading = false;
    }
  },
  methods: {
    async openModal(order) {
      this.selectedOrder = order;
      this.showModal = true;

      this.loadingOrderDetails = true;
      try {
        const res = await api.get(`/admin/orders/${order.id}`, {
          headers: {
            Authorization: `Bearer ${localStorage.getItem('token')}`
          }
        });
        this.selectedOrder = res?.data || order;
      } catch (error) {
        console.error('Error fetching order details:', error);
      } finally {
        this.loadingOrderDetails = false;
      }
    },
    closeModal() {
      this.showModal = false;
      this.selectedOrder = null;
      this.loadingOrderDetails = false;
    },
    formatDate(date) {
      if (!date) return 'N/A';
      return new Date(date).toLocaleString('en-IN', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      });
    },
    formatPrice(value) {
      return (Number(value) || 0).toLocaleString('en-IN');
    },
    formatStatus(status) {
      const value = String(status || 'pending').trim().toLowerCase();
      return value ? value.replace(/_/g, ' ').toUpperCase() : 'PENDING';
    },
    normalizedItems(orderOrItems) {
      const source = orderOrItems?.items_details ?? orderOrItems?.items ?? orderOrItems;
      if (!source) return [];

      if (typeof source === 'string') {
        try {
          const parsed = JSON.parse(source);
          return Array.isArray(parsed) ? parsed : [];
        } catch {
          return [];
        }
      }

      return Array.isArray(source) ? source : [];
    },
    statusClass(order) {
      const status = String(order?.payment_status || '').toLowerCase();
      if (['paid', 'completed', 'success'].includes(status)) {
        return 'paid';
      }
      if (['failed', 'cancelled', 'canceled', 'refunded'].includes(status)) {
        return 'failed';
      }
      return 'pending';
    }
  }
};
</script>

<style scoped>
.admin-layout {
  display: flex;
  min-height: 100vh;
  background: #f8fafc;
}

.main-content {
  flex: 1;
  min-width: 0;
  padding: 1.25rem;
  min-height: 100vh;
}

.orders-shell {
  display: grid;
  gap: 1rem;
}

.hero-card {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  border: 1px solid #e2e8f0;
  border-radius: 1.2rem;
  background: linear-gradient(180deg, #ffffff, #f8fafc);
  padding: 1.1rem 1.25rem;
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
  display: grid;
  gap: 0.7rem;
  min-width: min(100%, 320px);
}

.search-input,
.filter-select {
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 0.85rem;
  padding: 0.75rem 0.9rem;
  font-size: 0.92rem;
  background: #fff;
}

.search-input:focus,
.filter-select:focus {
  outline: none;
  border-color: #0ea5e9;
  box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.12);
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem;
}

.stat-card {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
  padding: 0.95rem 1rem;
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

.stat-card.amber strong {
  color: #b45309;
}

.stat-card.emerald strong {
  color: #15803d;
}

.stat-card.sky strong {
  color: #0369a1;
}

.alert.error {
  border: 1px solid #fecaca;
  background: #fff1f2;
  color: #be123c;
  border-radius: 0.9rem;
  padding: 0.8rem 1rem;
  font-size: 0.92rem;
}

.loading-grid {
  display: grid;
  gap: 0.85rem;
}

.loading-card {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
  padding: 1rem;
}

.loading-line,
.loading-block {
  border-radius: 0.6rem;
  background: #e2e8f0;
  animation: pulse 1.2s ease-in-out infinite;
}

.loading-line {
  height: 0.9rem;
}

.loading-block {
  margin-top: 0.95rem;
  height: 4.5rem;
}

.w-32 {
  width: 8rem;
}

.w-20 {
  width: 5rem;
  margin-top: 0.55rem;
}

@keyframes pulse {
  0%, 100% { opacity: 0.65; }
  50% { opacity: 1; }
}

.table-wrap {
  max-height: min(68vh, 760px);
  overflow: auto;
  scrollbar-gutter: stable both-edges;
  scrollbar-width: thin;
  scrollbar-color: #94a3b8 #e2e8f0;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: white;
  box-shadow: 0 12px 28px rgba(15, 23, 42, 0.05);
}

.table-wrap::-webkit-scrollbar {
  width: 0.8rem;
  height: 0.8rem;
}

.table-wrap::-webkit-scrollbar-track {
  background: #e2e8f0;
}

.table-wrap::-webkit-scrollbar-thumb {
  background: #94a3b8;
  border-radius: 999px;
  border: 3px solid #e2e8f0;
}

.table-wrap::-webkit-scrollbar-thumb:hover {
  background: #64748b;
}

.orders-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 980px;
}

.orders-table th,
.orders-table td {
  padding: 0.85rem 0.95rem;
  border-bottom: 1px solid #edf2f7;
  text-align: left;
  vertical-align: top;
}

.orders-table th {
  position: sticky;
  top: 0;
  background: #f8fafc;
  color: #475569;
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  z-index: 1;
}

.orders-table tbody tr:hover {
  background: #f8fafc;
}

.customer-cell {
  display: grid;
  gap: 0.15rem;
}

.customer-cell strong {
  color: #0f172a;
}

.customer-cell span,
.muted {
  color: #64748b;
  font-size: 0.82rem;
}

.btn {
  border: none;
  border-radius: 0.75rem;
  padding: 0.58rem 0.9rem;
  cursor: pointer;
  font-weight: 700;
  font-size: 0.85rem;
}

.btn-view {
  background: #0f172a;
  color: #fff;
}

.status {
  display: inline-flex;
  align-items: center;
  padding: 0.35rem 0.7rem;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}

.status.paid {
  background: #e6ffed;
  color: #007d3c;
}

.status.pending {
  background: #fff3cd;
  color: #856404;
}

.status.failed {
  background: #f8d7da;
  color: #721c24;
}

.empty-state {
  border: 1px dashed #cbd5e1;
  border-radius: 1rem;
  background: rgba(255, 255, 255, 0.8);
  padding: 2rem 1rem;
  text-align: center;
}

.empty-state h3 {
  margin: 0;
  font-size: 1.1rem;
  color: #0f172a;
}

.empty-state p {
  margin: 0.35rem 0 0;
  color: #64748b;
}

.overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.56);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  z-index: 50;
}

.modal {
  width: 100%;
  max-width: 760px;
  max-height: 90vh;
  overflow: auto;
  border-radius: 1.2rem;
  background: #fff;
  box-shadow: 0 24px 60px rgba(15, 23, 42, 0.3);
}

.modal-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem 1.1rem;
  border-bottom: 1px solid #e2e8f0;
}

.modal-header h3 {
  margin: 0.1rem 0 0;
  font-size: 1.25rem;
  color: #0f172a;
}

.close-btn {
  border: none;
  background: #f1f5f9;
  color: #334155;
  width: 2.1rem;
  height: 2.1rem;
  border-radius: 999px;
  font-size: 1.1rem;
  cursor: pointer;
}

.modal-body {
  padding: 1rem 1.1rem 1.1rem;
}

.detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.8rem;
}

.detail-card,
.address-block,
.items-block {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #f8fafc;
  padding: 0.9rem;
}

.detail-card span,
.address-block span,
.items-header {
  display: block;
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #64748b;
}

.detail-card strong,
.address-block p {
  display: block;
  margin-top: 0.3rem;
  color: #0f172a;
}

.address-block,
.items-block {
  margin-top: 0.85rem;
}

.items-header {
  margin-bottom: 0.5rem;
}

.items-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.6rem;
}

.items-list li {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.8rem 0.85rem;
  border-radius: 0.9rem;
  background: #fff;
  border: 1px solid #e2e8f0;
}

.items-list strong {
  color: #0f172a;
}

.items-list p,
.item-price {
  margin: 0.2rem 0 0;
  color: #64748b;
  font-size: 0.82rem;
}

.item-price {
  font-weight: 800;
  color: #0f172a;
}

.modal-footer {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 0.5rem;
  margin-top: 0.9rem;
  padding-top: 0.9rem;
  border-top: 1px solid #e2e8f0;
}

@media (max-width: 900px) {
  .main-content {
    padding: 1rem;
  }

  .stats-grid,
  .detail-grid {
    grid-template-columns: 1fr;
  }
}
</style>
