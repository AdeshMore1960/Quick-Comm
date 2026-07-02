<template>
  <div class="admin-layout">
    <AdminSidebar />

    <div class="main-content">
      <AdminHeader title="Returns" subtitle="Manage return approvals, shipment updates, and refund completion." />

      <div class="content-wrap">
        <section class="hero-card">
          <div>
            <p class="eyebrow">Returns desk</p>
            <h2>Return Control Center</h2>
            <p class="hero-copy">Search requests, filter by status, and process return lifecycle actions from one place.</p>
          </div>

          <div class="hero-actions">
            <input v-model.trim="searchTerm" type="search" class="field search" placeholder="Search return, order, customer, email" />
            <select v-model="statusFilter" class="field">
              <option value="all">All statuses</option>
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="shipped_back">Shipped back</option>
              <option value="received_back">Received back</option>
              <option value="completed">Completed</option>
              <option value="rejected">Rejected</option>
            </select>
            <div class="hero-buttons">
              <button v-if="searchTerm || statusFilter !== 'all'" class="btn btn-ghost" @click="resetFilters">Clear</button>
              <button class="btn btn-ghost" @click="fetchReturns" :disabled="loading">
                {{ loading ? 'Refreshing...' : 'Refresh' }}
              </button>
            </div>
          </div>
        </section>

        <div v-if="error" class="alert error">{{ error }}</div>

        <div class="summary-grid">
          <button type="button" class="summary-card" :class="{ active: statusFilter === 'all' }" @click="statusFilter = 'all'">
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">Total returns</p>
            <p class="mt-2 text-2xl font-black text-slate-900">{{ summary.total }}</p>
          </button>
          <button type="button" class="summary-card amber" :class="{ active: statusFilter === 'pending' }" @click="statusFilter = 'pending'">
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-amber-700">Pending</p>
            <p class="mt-2 text-2xl font-black text-amber-900">{{ summary.pending }}</p>
          </button>
          <button type="button" class="summary-card sky" :class="{ active: ['approved','shipped_back','received_back'].includes(statusFilter) }" @click="statusFilter = 'approved'">
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-sky-700">In progress</p>
            <p class="mt-2 text-2xl font-black text-sky-900">{{ summary.inProgress }}</p>
          </button>
          <button type="button" class="summary-card emerald" :class="{ active: statusFilter === 'completed' }" @click="statusFilter = 'completed'">
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-emerald-700">Completed</p>
            <p class="mt-2 text-2xl font-black text-emerald-900">{{ summary.completed }}</p>
          </button>
        </div>

        <div class="toolbar-note">
          <p class="text-sm text-slate-500">Use View to open full request details and timeline in a popup.</p>
        </div>

        <div v-if="loading" class="loading-card">
          <div v-for="i in 6" :key="i" class="skeleton-row"></div>
        </div>

        <div v-else>
          <div v-if="filteredReturns.length" class="table-wrap rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full border-collapse">
              <thead>
                <tr class="bg-slate-50 text-left text-xs font-bold uppercase tracking-[0.08em] text-slate-500">
                  <th class="px-3 py-2.5">Return</th>
                  <th class="px-3 py-2.5">Order</th>
                  <th class="px-3 py-2.5">Customer</th>
                  <th class="px-3 py-2.5">Type</th>
                  <th class="px-3 py-2.5">Reason</th>
                  <th class="px-3 py-2.5">Status</th>
                  <th class="px-3 py-2.5">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="ret in filteredReturns"
                  :key="ret.id"
                  class="border-t border-slate-100 text-sm text-slate-700 transition hover:bg-slate-50"
                >
                  <td class="px-3 py-2.5 font-semibold">#{{ ret.id }}</td>
                  <td class="px-3 py-2.5">
                    <div class="font-medium text-slate-900">#{{ ret.order_id }}</div>
                    <div class="text-xs text-slate-500">₹{{ formatPrice(ret.order?.total_amount) }}</div>
                  </td>
                  <td class="px-3 py-2.5">
                    <div class="font-medium text-slate-900">{{ ret.user?.name || 'Customer' }}</div>
                    <div class="text-xs text-slate-500">{{ ret.user?.email || `User #${ret.user_id}` }}</div>
                  </td>
                  <td class="px-3 py-2.5">{{ formatResolutionPreference(ret.resolution_preference) }}</td>
                  <td class="px-3 py-2.5">{{ formatReason(ret.reason) }}</td>
                  <td class="px-3 py-2.5">
                    <span class="rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-[0.12em]" :class="statusClass(ret.status)">
                      {{ formatStatus(ret.status) }}
                    </span>
                  </td>
                  <td class="px-3 py-2.5" @click.stop>
                    <div class="flex flex-wrap gap-2">
                      <button class="btn btn-ghost" @click="openDetails(ret)">View</button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div v-else class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
            {{ searchTerm || statusFilter !== 'all' ? 'No returns match your filters.' : 'No returns available.' }}
          </div>
        </div>

        <div v-if="showDetailsModal && detailReturn" class="overlay" @click.self="closeDetails">
          <div class="details-modal">
            <div class="details-header">
              <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">Selected return</p>
                <h3 class="mt-1 text-xl font-black text-slate-900">#{{ detailReturn.id }}</h3>
              </div>
              <button class="close-btn" @click="closeDetails">✕</button>
            </div>

            <div class="details-body space-y-3">
              <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <div class="grid gap-3 sm:grid-cols-2">
                  <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Order</p>
                    <p class="mt-1 text-sm font-semibold text-slate-900">#{{ detailReturn.order_id }}</p>
                    <p class="text-xs text-slate-500">₹{{ formatPrice(detailReturn.order?.total_amount) }}</p>
                  </div>
                  <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Customer</p>
                    <p class="mt-1 text-sm font-semibold text-slate-900">{{ detailReturn.user?.name || 'Customer' }}</p>
                    <p class="text-xs text-slate-500">{{ detailReturn.user?.email || 'No email available' }}</p>
                  </div>
                  <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Request type</p>
                    <p class="mt-1 text-sm font-semibold text-slate-900">{{ formatResolutionPreference(detailReturn.resolution_preference) }}</p>
                  </div>
                  <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Reason</p>
                    <p class="mt-1 text-sm font-semibold text-slate-900">{{ formatReason(detailReturn.reason) }}</p>
                  </div>
                  <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Status</p>
                    <p class="mt-1 text-sm font-semibold text-slate-900">{{ formatStatus(detailReturn.status) }}</p>
                  </div>
                </div>
              </div>

              <div class="rounded-2xl border border-slate-200 p-4">
                <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Items</p>
                <div class="mt-2 space-y-2">
                  <div v-for="item in detailReturn.items || []" :key="item.product_id" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                    <div class="flex items-center justify-between gap-2">
                      <p class="text-sm font-semibold text-slate-900">{{ item.name }}</p>
                      <p class="text-sm font-bold text-slate-900">×{{ item.quantity }}</p>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Max returnable: {{ item.max_returnable }} · ₹{{ formatPrice(item.price) }}</p>
                  </div>
                </div>
              </div>

              <div v-if="detailReturn.refund" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-emerald-700">Refund</p>
                <p class="mt-1 text-sm font-semibold text-emerald-900">₹{{ formatPrice(detailReturn.refund.amount) }} · {{ formatStatus(detailReturn.refund.status) }}</p>
                <p class="mt-1 text-xs text-emerald-700">{{ detailReturn.refund.reason || 'Refund is linked to the completed return.' }}</p>
              </div>

              <div class="rounded-2xl border border-slate-200 p-4">
                <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Timeline</p>
                <div class="mt-2 space-y-2">
                  <div v-for="step in detailReturn.timeline || []" :key="step.key" class="rounded-xl border px-3 py-2.5" :class="step.completed ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-slate-50'">
                    <div class="flex items-center justify-between gap-2">
                      <p class="text-sm font-semibold" :class="step.completed ? 'text-emerald-700' : 'text-slate-700'">{{ step.label }}</p>
                      <span class="text-[10px] font-bold uppercase tracking-wide" :class="step.completed ? 'text-emerald-700' : 'text-slate-500'">{{ step.completed ? 'Done' : 'Pending' }}</span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ step.at ? formatDate(step.at) : 'Awaiting update' }}</p>
                  </div>
                </div>
              </div>

              <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Actions</p>
                <div class="mt-3 flex flex-wrap gap-2">
                  <button v-if="detailReturn.status === 'pending'" class="btn btn-success" :disabled="actionLoadingId === detailReturn.id" @click="approveReturn(detailReturn.id)">{{ actionLoadingId === detailReturn.id ? 'Working...' : 'Approve' }}</button>
                  <button v-if="detailReturn.status === 'pending'" class="btn btn-danger" :disabled="actionLoadingId === detailReturn.id" @click="rejectReturn(detailReturn.id)">{{ actionLoadingId === detailReturn.id ? 'Working...' : 'Reject' }}</button>
                  <button v-if="detailReturn.status === 'approved'" class="btn btn-ghost" :disabled="actionLoadingId === detailReturn.id" @click="markShippedBack(detailReturn.id)">{{ actionLoadingId === detailReturn.id ? 'Working...' : 'Shipped Back' }}</button>
                  <button v-if="detailReturn.status === 'shipped_back'" class="btn btn-ghost" :disabled="actionLoadingId === detailReturn.id" @click="markReceived(detailReturn.id)">{{ actionLoadingId === detailReturn.id ? 'Working...' : 'Received' }}</button>
                  <button v-if="detailReturn.status === 'received_back' || detailReturn.status === 'shipped_back'" class="btn btn-success" :disabled="actionLoadingId === detailReturn.id" @click="completeReturn(detailReturn.id)">{{ actionLoadingId === detailReturn.id ? 'Working...' : 'Complete' }}</button>
                </div>
              </div>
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
  name: 'AdminReturns',
  components: { AdminSidebar, AdminHeader },
  data() {
    return {
      loading: true,
      error: '',
      returns: [],
      selectedReturn: null,
      showDetailsModal: false,
      searchTerm: '',
      statusFilter: 'all',
      actionLoadingId: null,
    };
  },
  computed: {
    filteredReturns() {
      const list = Array.isArray(this.returns) ? this.returns : [];
      const status = String(this.statusFilter || 'all').toLowerCase();
      const search = String(this.searchTerm || '').trim().toLowerCase();

      const statusFiltered = list.filter((ret) => {
        const value = String(ret.status || '').toLowerCase();
        if (status === 'all') return true;
        if (status === 'approved') return ['approved', 'shipped_back', 'received_back'].includes(value);
        return value === status;
      });

      if (!search) return statusFiltered;

      return statusFiltered.filter((ret) => {
        const haystack = [
          ret.id,
          ret.order_id,
          ret.user_id,
          ret.user?.name,
          ret.user?.email,
          ret.reason,
          ret.status,
        ]
          .filter(Boolean)
          .join(' ')
          .toLowerCase();

        return haystack.includes(search);
      });
    },
    detailReturn() {
      const selectedId = this.selectedReturn?.id;
      const match = this.filteredReturns.find((ret) => ret.id === selectedId);
      return match || this.filteredReturns[0] || null;
    },
    summary() {
      return {
        total: this.returns.length,
        pending: this.returns.filter((ret) => String(ret.status || '').toLowerCase() === 'pending').length,
        inProgress: this.returns.filter((ret) => ['approved', 'shipped_back', 'received_back'].includes(String(ret.status || '').toLowerCase())).length,
        completed: this.returns.filter((ret) => String(ret.status || '').toLowerCase() === 'completed').length,
      };
    },
  },
  mounted() {
    this.fetchReturns();
  },
  methods: {
    async fetchReturns() {
      this.loading = true;
      this.error = '';
      try {
        const { data } = await api.get('/admin/returns');
        this.returns = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : [];
        if (!this.selectedReturn || !this.returns.find((ret) => ret.id === this.selectedReturn.id)) {
          this.selectedReturn = this.returns[0] || null;
        }
      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to load returns.';
      } finally {
        this.loading = false;
      }
    },
    async approveReturn(id) {
      await this.runAction(() => api.put(`/admin/returns/${id}/approve`), id);
    },
    async rejectReturn(id) {
      const reason = window.prompt('Enter rejection reason:');
      if (!reason) return;
      await this.runAction(() => api.put(`/admin/returns/${id}/reject`, { reason }), id);
    },
    async markShippedBack(id) {
      const tracking_number = window.prompt('Tracking number:');
      const courier = window.prompt('Courier name:');
      if (!tracking_number || !courier) return;
      await this.runAction(() => api.put(`/admin/returns/${id}/shipped-back`, { tracking_number, courier }), id);
    },
    async markReceived(id) {
      await this.runAction(() => api.put(`/admin/returns/${id}/received`), id);
    },
    async completeReturn(id) {
      const target = this.returns.find((ret) => ret.id === id);
      const isReplacement = String(target?.resolution_preference || 'refund').toLowerCase() === 'replacement';

      if (isReplacement) {
        const reason = window.prompt('Replacement note (optional):') || '';
        await this.runAction(() => api.put(`/admin/returns/${id}/complete`, { reason }), id);
        return;
      }

      const refundAmountRaw = window.prompt('Refund amount:');
      if (refundAmountRaw === null) return;
      const refund_amount = Number(refundAmountRaw);
      if (!Number.isFinite(refund_amount) || refund_amount < 0) {
        this.error = 'Enter a valid refund amount.';
        return;
      }
      const reason = window.prompt('Refund note (optional):') || '';
      await this.runAction(() => api.put(`/admin/returns/${id}/complete`, { refund_amount, reason }), id);
    },
    async runAction(action, id) {
      this.error = '';
      this.actionLoadingId = id;
      try {
        await action();
        await this.fetchReturns();
      } catch (err) {
        this.error = err?.response?.data?.message || 'Action failed.';
      } finally {
        this.actionLoadingId = null;
      }
    },
    resetFilters() {
      this.searchTerm = '';
      this.statusFilter = 'all';
    },
    openDetails(ret) {
      this.selectedReturn = ret;
      this.showDetailsModal = true;
    },
    closeDetails() {
      this.showDetailsModal = false;
    },
    formatStatus(value) {
      return String(value || 'pending').replace(/_/g, ' ').toUpperCase();
    },
    formatReason(value) {
      return String(value || 'other').replace(/_/g, ' ');
    },
    formatResolutionPreference(value) {
      const normalized = String(value || 'refund').toLowerCase();
      return normalized === 'replacement' ? 'Replacement' : 'Refund';
    },
    formatDate(value) {
      if (!value) return 'N/A';
      const parsed = new Date(value);
      if (Number.isNaN(parsed.getTime())) return 'N/A';
      return parsed.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    },
    formatPrice(value) {
      return (Number(value) || 0).toLocaleString('en-IN');
    },
    statusClass(value) {
      const status = String(value || '').toLowerCase();
      if (status === 'completed') return 'bg-emerald-100 text-emerald-700';
      if (status === 'rejected') return 'bg-rose-100 text-rose-700';
      if (['approved', 'shipped_back', 'received_back'].includes(status)) return 'bg-sky-100 text-sky-700';
      return 'bg-amber-100 text-amber-700';
    },
  },
};
</script>

<style scoped>
.admin-layout { display: flex; min-height: 100vh; }
.main-content { flex: 1; min-width: 0; background: #f8fafc; min-height: 100vh; }
.content-wrap { padding: 1rem 1.25rem 1.25rem; display: grid; gap: 0.95rem; }

.hero-card {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  flex-wrap: wrap;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: linear-gradient(160deg, #ffffff 60%, #f0f9ff);
  padding: 1rem 1.1rem;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.05);
}

.eyebrow {
  margin: 0 0 0.25rem;
  text-transform: uppercase;
  letter-spacing: 0.11em;
  font-size: 0.7rem;
  font-weight: 800;
  color: #0284c7;
}

.hero-card h2 {
  margin: 0;
  color: #0f172a;
  font-size: 1.3rem;
  font-weight: 900;
}

.hero-copy {
  margin: 0.32rem 0 0;
  color: #64748b;
  font-size: 0.9rem;
}

.hero-actions {
  display: grid;
  gap: 0.55rem;
  min-width: min(100%, 360px);
}

.hero-buttons {
  display: flex;
  gap: 0.5rem;
  justify-content: flex-end;
}

.field {
  border-radius: 0.75rem;
  border: 1px solid #cbd5e1;
  background: #fff;
  padding: 0.58rem 0.82rem;
  font-size: 0.87rem;
  color: #0f172a;
}

.field:focus {
  outline: none;
  border-color: #38bdf8;
  box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.14);
}

.summary-grid {
  display: grid;
  gap: 0.75rem;
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.summary-card {
  border: 2px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
  padding: 1rem;
  box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
  text-align: left;
  cursor: pointer;
  transition: border-color 0.15s, box-shadow 0.15s;
}

.summary-card:hover {
  border-color: #94a3b8;
}

.summary-card.active {
  border-color: #0ea5e9;
  box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.12);
}

.summary-card.amber {
  border-color: #fcd34d;
  background: #fffbeb;
}

.summary-card.sky {
  border-color: #bae6fd;
  background: #f0f9ff;
}

.summary-card.emerald {
  border-color: #bbf7d0;
  background: #f0fdf4;
}

.toolbar-note {
  margin-top: -0.1rem;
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

.loading-card {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
  padding: 0.7rem;
}

.skeleton-row {
  height: 2.35rem;
  border-radius: 0.7rem;
  background: linear-gradient(90deg, #eef2f7 25%, #e2e8f0 38%, #eef2f7 60%);
  background-size: 200% 100%;
  animation: shimmer 1.2s infinite;
  margin-bottom: 0.55rem;
}

.skeleton-row:last-child {
  margin-bottom: 0;
}

.btn { border-radius: 0.55rem; padding: 0.35rem 0.6rem; font-size: 0.75rem; font-weight: 700; border: 1px solid transparent; }
.btn-success { background: #10b981; color: #fff; }
.btn-danger { background: #ef4444; color: #fff; }
.btn-ghost { background: #fff; color: #334155; border-color: #cbd5e1; }

.btn:disabled { opacity: 0.65; cursor: not-allowed; }

.overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.52);
  backdrop-filter: blur(2px);
  display: grid;
  place-items: center;
  z-index: 120;
  padding: 1rem;
}

.details-modal {
  width: min(760px, 100%);
  max-height: 92vh;
  overflow-y: auto;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  box-shadow: 0 28px 64px rgba(15, 23, 42, 0.22);
}

.details-header {
  position: sticky;
  top: 0;
  z-index: 1;
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.8rem;
  padding: 1rem 1.1rem;
  border-bottom: 1px solid #e2e8f0;
  background: linear-gradient(160deg, #f8fafc, #ffffff);
}

.close-btn {
  border: 1px solid #cbd5e1;
  background: #fff;
  color: #475569;
  border-radius: 0.65rem;
  width: 2rem;
  height: 2rem;
  cursor: pointer;
}

.details-body {
  padding: 1rem 1.1rem 1.1rem;
}

@keyframes shimmer {
  0% { background-position: 200% 0; }
  100% { background-position: -200% 0; }
}

@media (max-width: 960px) {
  .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .hero-actions { min-width: 100%; }
}

@media (max-width: 640px) {
  .content-wrap { padding: 0.9rem; }
  .hero-buttons { justify-content: flex-start; }
  .details-modal { width: 100%; }
}
</style>
