<template>
  <div class="admin-layout">
    <AdminSidebar />

    <div class="main-content">
      <AdminHeader title="Invoices" subtitle="Track invoice lifecycle and update sent/paid states confidently." />

      <div class="content-wrap">
        <section class="hero-card">
          <div>
            <p class="eyebrow">Billing operations</p>
            <h2>Invoice Control Center</h2>
            <p class="hero-copy">Search, filter, and update invoice statuses without losing context.</p>
          </div>

          <div class="toolbar">
            <input
              v-model.trim="searchTerm"
              type="search"
              class="field search"
              placeholder="Search invoice number, order id, or user id"
            />

            <select v-model="filters.status" class="field" @change="fetchInvoices">
              <option value="">All statuses</option>
              <option value="draft">Draft</option>
              <option value="issued">Issued</option>
              <option value="sent">Sent</option>
              <option value="viewed">Viewed</option>
              <option value="paid">Paid</option>
            </select>

            <button v-if="searchTerm" class="btn btn-ghost" @click="searchTerm = ''">Clear</button>
            <button class="btn btn-ghost" @click="fetchInvoices" :disabled="loading">
              {{ loading ? 'Refreshing...' : 'Refresh' }}
            </button>
          </div>
        </section>

        <section class="stats-grid">
          <article class="stat-card" :class="{ active: !filters.status }" @click="setStatus('')">
            <span>Total</span>
            <strong>{{ stats.total }}</strong>
          </article>
          <article class="stat-card draft" :class="{ active: filters.status === 'draft' }" @click="setStatus('draft')">
            <span>Draft</span>
            <strong>{{ stats.draft }}</strong>
          </article>
          <article class="stat-card issued" :class="{ active: filters.status === 'issued' }" @click="setStatus('issued')">
            <span>Issued</span>
            <strong>{{ stats.issued }}</strong>
          </article>
          <article class="stat-card sent" :class="{ active: filters.status === 'sent' }" @click="setStatus('sent')">
            <span>Sent</span>
            <strong>{{ stats.sent }}</strong>
          </article>
          <article class="stat-card viewed" :class="{ active: filters.status === 'viewed' }" @click="setStatus('viewed')">
            <span>Viewed</span>
            <strong>{{ stats.viewed }}</strong>
          </article>
          <article class="stat-card paid" :class="{ active: filters.status === 'paid' }" @click="setStatus('paid')">
            <span>Paid</span>
            <strong>{{ stats.paid }}</strong>
          </article>
        </section>

        <div v-if="error" class="alert error">{{ error }}</div>

        <div v-if="loading" class="skeleton-wrap">
          <div v-for="i in 6" :key="i" class="skeleton-row"></div>
        </div>

        <div v-else-if="filteredInvoices.length" class="table-wrap card">
          <table class="invoice-table">
            <thead>
              <tr>
                <th>Invoice</th>
                <th>Order</th>
                <th>User</th>
                <th>Total</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="invoice in filteredInvoices" :key="invoice.id" class="table-row">
                <td>
                  <div class="cell-stack">
                    <strong class="mono">{{ invoice.invoice_number || ('INV-' + invoice.id) }}</strong>
                    <span>#{{ invoice.id }}</span>
                  </div>
                </td>
                <td class="mono">#{{ invoice.order_id || 'N/A' }}</td>
                <td>
                  <div class="cell-stack">
                    <strong>{{ invoice.user?.name || ('User #' + (invoice.user_id || 'N/A')) }}</strong>
                    <span>{{ invoice.user?.email || 'No email' }}</span>
                  </div>
                </td>
                <td class="amount">₹{{ formatPrice(invoice.total_amount || invoice.amount) }}</td>
                <td>
                  <span class="status-badge" :class="statusClass(invoice.status)">{{ formatStatus(invoice.status) }}</span>
                </td>
                <td>
                  <div class="cell-stack">
                    <strong>{{ formatDate(invoice.invoice_date || invoice.created_at) }}</strong>
                    <span>{{ timeAgo(invoice.invoice_date || invoice.created_at) }}</span>
                  </div>
                </td>
                <td>
                  <div class="actions">
                    <button
                      class="btn btn-ghost"
                      :disabled="isActionLoading(invoice.id) || !canMarkSent(invoice)"
                      @click="markSent(invoice.id)"
                    >
                      {{ isActionLoading(invoice.id) ? 'Updating...' : 'Mark Sent' }}
                    </button>
                    <button
                      class="btn btn-success"
                      :disabled="isActionLoading(invoice.id) || !canMarkPaid(invoice)"
                      @click="markPaid(invoice.id)"
                    >
                      {{ isActionLoading(invoice.id) ? 'Updating...' : 'Mark Paid' }}
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-else class="empty-state card">
          <h3>No invoices found</h3>
          <p>{{ searchTerm ? 'No invoice matches your search criteria.' : 'No invoices available for this filter.' }}</p>
          <button v-if="filters.status || searchTerm" class="btn btn-ghost" @click="resetFilters">Reset filters</button>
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
  name: 'AdminInvoices',
  components: { AdminSidebar, AdminHeader },
  data() {
    return {
      loading: true,
      error: '',
      invoices: [],
      searchTerm: '',
      actionLoadingId: null,
      filters: {
        status: '',
      },
    };
  },
  computed: {
    filteredInvoices() {
      const list = Array.isArray(this.invoices) ? this.invoices : [];
      const search = String(this.searchTerm || '').trim().toLowerCase();
      if (!search) return list;

      return list.filter((invoice) => {
        const haystack = [
          invoice.invoice_number,
          invoice.id,
          invoice.order_id,
          invoice.user_id,
          invoice.user?.name,
          invoice.user?.email,
          invoice.status,
        ]
          .filter(Boolean)
          .join(' ')
          .toLowerCase();

        return haystack.includes(search);
      });
    },
    stats() {
      const list = Array.isArray(this.invoices) ? this.invoices : [];
      const count = (status) => list.filter((i) => String(i.status || 'draft').toLowerCase() === status).length;

      return {
        total: list.length,
        draft: count('draft'),
        issued: count('issued'),
        sent: count('sent'),
        viewed: count('viewed'),
        paid: count('paid'),
      };
    },
  },
  mounted() {
    this.fetchInvoices();
  },
  methods: {
    setStatus(status) {
      if (this.filters.status === status) return;
      this.filters.status = status;
      this.fetchInvoices();
    },
    resetFilters() {
      this.searchTerm = '';
      this.filters.status = '';
      this.fetchInvoices();
    },
    async fetchInvoices() {
      this.loading = true;
      this.error = '';
      try {
        const { data } = await api.get('/admin/invoices', { params: { status: this.filters.status || undefined } });
        this.invoices = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : [];
      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to load invoices.';
      } finally {
        this.loading = false;
      }
    },
    async markSent(id) {
      await this.runAction(() => api.put(`/admin/invoices/${id}/send`), id);
    },
    async markPaid(id) {
      await this.runAction(() => api.put(`/admin/invoices/${id}/mark-paid`), id);
    },
    async runAction(action, id) {
      this.error = '';
      this.actionLoadingId = id;
      try {
        await action();
        await this.fetchInvoices();
      } catch (err) {
        this.error = err?.response?.data?.message || 'Action failed.';
      } finally {
        this.actionLoadingId = null;
      }
    },
    isActionLoading(id) {
      return this.actionLoadingId === id;
    },
    canMarkSent(invoice) {
      const status = String(invoice?.status || 'draft').toLowerCase();
      return !['sent', 'viewed', 'paid'].includes(status);
    },
    canMarkPaid(invoice) {
      const status = String(invoice?.status || 'draft').toLowerCase();
      return status !== 'paid';
    },
    statusClass(value) {
      const status = String(value || 'draft').toLowerCase();
      if (status === 'paid') return 'paid';
      if (status === 'sent') return 'sent';
      if (status === 'viewed') return 'viewed';
      if (status === 'issued') return 'issued';
      return 'draft';
    },
    formatStatus(value) {
      const status = String(value || 'draft').replace(/_/g, ' ');
      return status.charAt(0).toUpperCase() + status.slice(1);
    },
    formatDate(value) {
      if (!value) return 'N/A';
      const parsed = new Date(value);
      if (Number.isNaN(parsed.getTime())) return 'N/A';
      return parsed.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    },
    timeAgo(value) {
      if (!value) return 'Unknown';
      const ts = new Date(value).getTime();
      if (Number.isNaN(ts)) return 'Unknown';

      const mins = Math.floor((Date.now() - ts) / 60000);
      if (mins < 1) return 'Just now';
      if (mins < 60) return `${mins}m ago`;
      const hrs = Math.floor(mins / 60);
      if (hrs < 24) return `${hrs}h ago`;
      const days = Math.floor(hrs / 24);
      if (days < 30) return `${days}d ago`;
      const months = Math.floor(days / 30);
      return `${months}mo ago`;
    },
    formatPrice(value) {
      return (Number(value) || 0).toLocaleString('en-IN');
    },
  },
};
</script>

<style scoped>
.admin-layout { display: flex; min-height: 100vh; }
.main-content { flex: 1; min-width: 0; background: #f8fafc; min-height: 100vh; }
.content-wrap { padding: 1rem 1.25rem 1.25rem; display: grid; gap: 1rem; }

.hero-card {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 1rem;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: linear-gradient(160deg, #ffffff 58%, #f0f9ff);
  padding: 1rem 1.15rem;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.05);
}

.eyebrow {
  margin: 0 0 0.2rem;
  font-size: 0.7rem;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  font-weight: 800;
  color: #0284c7;
}

.hero-card h2 {
  margin: 0;
  color: #0f172a;
  font-size: 1.35rem;
  font-weight: 900;
}

.hero-copy {
  margin: 0.32rem 0 0;
  color: #64748b;
  font-size: 0.9rem;
}

.toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: 0.55rem;
  min-width: min(100%, 460px);
  justify-content: flex-end;
}

.field {
  border-radius: 0.75rem;
  border: 1px solid #cbd5e1;
  background: #fff;
  padding: 0.58rem 0.8rem;
  font-size: 0.87rem;
  color: #0f172a;
}

.field:focus {
  outline: none;
  border-color: #0ea5e9;
  box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.12);
}

.search {
  min-width: min(100%, 280px);
  flex: 1;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 0.7rem;
}

.stat-card {
  border: 2px solid #e2e8f0;
  border-radius: 0.95rem;
  padding: 0.68rem 0.8rem;
  background: #fff;
  cursor: pointer;
  transition: border-color 0.15s, box-shadow 0.15s;
}

.stat-card:hover { border-color: #94a3b8; }

.stat-card.active {
  border-color: #0ea5e9;
  box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.12);
}

.stat-card span {
  display: block;
  color: #64748b;
  font-size: 0.68rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.stat-card strong {
  display: block;
  margin-top: 0.25rem;
  color: #0f172a;
  font-size: 1.25rem;
  font-weight: 900;
}

.stat-card.draft strong { color: #475569; }
.stat-card.issued strong { color: #2563eb; }
.stat-card.sent strong { color: #0284c7; }
.stat-card.viewed strong { color: #7c3aed; }
.stat-card.paid strong { color: #059669; }

.card {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
}

.alert.error {
  border: 1px solid #fecaca;
  color: #b91c1c;
  background: #fef2f2;
  border-radius: 0.9rem;
  padding: 0.8rem 1rem;
  font-size: 0.9rem;
  font-weight: 600;
}

.skeleton-wrap {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
  padding: 0.65rem;
}

.skeleton-row {
  height: 2.35rem;
  border-radius: 0.7rem;
  background: linear-gradient(90deg, #eef2f7 25%, #e2e8f0 38%, #eef2f7 60%);
  background-size: 200% 100%;
  animation: shimmer 1.25s infinite;
  margin-bottom: 0.55rem;
}

.skeleton-row:last-child { margin-bottom: 0; }

.table-wrap {
  max-height: min(68vh, 760px);
  overflow-x: auto;
  overflow-y: auto;
  scrollbar-gutter: stable both-edges;
  scrollbar-width: thin;
  scrollbar-color: #94a3b8 #e2e8f0;
}

.invoice-table {
  width: 100%;
  min-width: 1060px;
  border-collapse: collapse;
}

.invoice-table th,
.invoice-table td {
  padding: 0.8rem 0.85rem;
  border-bottom: 1px solid #f1f5f9;
  text-align: left;
  vertical-align: middle;
  font-size: 0.86rem;
  color: #334155;
}

.invoice-table th {
  position: sticky;
  top: 0;
  z-index: 1;
  background: #f8fafc;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  font-size: 0.69rem;
  font-weight: 800;
}

.table-row:nth-child(even) { background: #fcfdff; }
.table-row:hover { background: #f8fafc; }

.cell-stack { display: grid; gap: 0.16rem; }
.cell-stack strong { color: #0f172a; font-size: 0.87rem; }
.cell-stack span { color: #64748b; font-size: 0.77rem; }

.mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', monospace; }

.amount {
  color: #0f172a;
  font-weight: 800;
  font-variant-numeric: tabular-nums;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 999px;
  padding: 0.24rem 0.6rem;
  font-size: 0.7rem;
  font-weight: 800;
  letter-spacing: 0.07em;
  text-transform: uppercase;
}

.status-badge.draft { background: #e2e8f0; color: #334155; }
.status-badge.issued { background: #dbeafe; color: #1d4ed8; }
.status-badge.sent { background: #cffafe; color: #0e7490; }
.status-badge.viewed { background: #ede9fe; color: #6d28d9; }
.status-badge.paid { background: #dcfce7; color: #166534; }

.btn { border-radius: 0.55rem; padding: 0.35rem 0.6rem; font-size: 0.75rem; font-weight: 700; border: 1px solid transparent; }
.btn-success { background: #10b981; color: #fff; }
.btn-ghost { background: #fff; color: #334155; border-color: #cbd5e1; }

.btn:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.actions {
  display: flex;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.empty-state {
  padding: 2rem 1.2rem;
  text-align: center;
  display: grid;
  gap: 0.45rem;
}

.empty-state h3 {
  margin: 0;
  color: #0f172a;
  font-size: 1rem;
  font-weight: 900;
}

.empty-state p {
  margin: 0;
  color: #64748b;
  font-size: 0.88rem;
}

@keyframes shimmer {
  0% { background-position: 200% 0; }
  100% { background-position: -200% 0; }
}

@media (max-width: 1100px) {
  .stats-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}

@media (max-width: 760px) {
  .content-wrap { padding: 0.9rem; }
  .toolbar { min-width: 100%; justify-content: flex-start; }
  .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
</style>
