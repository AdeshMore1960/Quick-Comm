<template>
  <div class="admin-layout">
    <AdminSidebar />

    <div class="main-content">
      <AdminHeader title="Seller Applications" subtitle="Review, approve, or reject seller access requests." />

      <div class="page-shell">
        <!-- Header toolbar -->
        <section class="hero-card">
          <div>
            <p class="eyebrow">Application review</p>
            <h2>Seller Applications</h2>
            <p class="hero-copy">Review store details and decide who gets seller privileges on the platform.</p>
          </div>
          <div class="hero-actions">
            <input v-model.trim="searchTerm" type="search" class="search-input" placeholder="Search name, email, store, GST…" />
            <div class="hero-buttons">
              <button v-if="searchTerm" class="btn btn-ghost" @click="clearSearch">Clear</button>
              <button class="btn btn-ghost" :disabled="loading" @click="fetchApplications">
                {{ loading ? 'Refreshing…' : 'Refresh' }}
              </button>
            </div>
          </div>
        </section>

        <!-- Stats row -->
        <section class="stats-row">
          <article class="stat-pill" :class="{ active: statusFilter === 'all' }" @click="statusFilter = 'all'">
            <span class="stat-label">All</span>
            <strong class="stat-val">{{ stats.all }}</strong>
          </article>
          <article class="stat-pill pending" :class="{ active: statusFilter === 'pending' }" @click="statusFilter = 'pending'">
            <span class="stat-label">Pending</span>
            <strong class="stat-val">{{ stats.pending }}</strong>
          </article>
          <article class="stat-pill approved" :class="{ active: statusFilter === 'approved' }" @click="statusFilter = 'approved'">
            <span class="stat-label">Approved</span>
            <strong class="stat-val">{{ stats.approved }}</strong>
          </article>
          <article class="stat-pill rejected" :class="{ active: statusFilter === 'rejected' }" @click="statusFilter = 'rejected'">
            <span class="stat-label">Rejected</span>
            <strong class="stat-val">{{ stats.rejected }}</strong>
          </article>
        </section>

        <div class="results-block">

        <!-- Error -->
        <div v-if="error" class="alert error">{{ error }}</div>

        <!-- Skeleton loader -->
        <div v-if="loading" class="skeleton-table">
          <div v-for="i in 5" :key="i" class="skeleton-row">
            <div class="sk-avatar"></div>
            <div class="sk-lines">
              <div class="sk-line long"></div>
              <div class="sk-line short"></div>
            </div>
            <div class="sk-cell"></div>
            <div class="sk-cell"></div>
            <div class="sk-badge"></div>
            <div class="sk-btn"></div>
          </div>
        </div>

        <!-- Table -->
        <div v-else-if="filteredApplications.length" class="table-wrap">
          <table class="applications-table">
            <thead>
              <tr>
                <th>Applicant</th>
                <th>Store</th>
                <th>Contact</th>
                <th>GST Number</th>
                <th>Applied</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="item in filteredApplications"
                :key="item.id"
                class="row-clickable"
                tabindex="0"
                @click="openModal(item)"
                @keydown.enter.prevent="openModal(item)"
                @keydown.space.prevent="openModal(item)"
              >
                <td>
                  <div class="user-cell">
                    <div class="avatar" :style="{ background: avatarColor(item.name || item.user?.name) }">
                      {{ avatarInitials(item.name || item.user?.name) }}
                    </div>
                    <div class="cell-wrap">
                      <strong>{{ item.name || item.user?.name || ('User #' + item.id) }}</strong>
                      <span>{{ item.email || item.user?.email || 'Email unavailable' }}</span>
                    </div>
                  </div>
                </td>
                <td>
                  <div class="cell-wrap">
                    <strong>{{ item.seller_profile?.store_name || '—' }}</strong>
                    <span class="truncate">{{ item.seller_profile?.description || 'No description' }}</span>
                  </div>
                </td>
                <td>
                  <div class="cell-wrap">
                    <strong>{{ item.seller_profile?.phone || '—' }}</strong>
                    <span class="truncate">{{ item.seller_profile?.address || 'No address' }}</span>
                  </div>
                </td>
                <td>
                  <span class="mono">{{ item.seller_profile?.gst_number || '—' }}</span>
                </td>
                <td>
                  <div class="cell-wrap">
                    <strong>{{ timeAgo(item.seller_applied_at) }}</strong>
                    <span>{{ formatDate(item.seller_applied_at) }}</span>
                  </div>
                </td>
                <td>
                  <span class="status-badge" :class="applicationStatus(item)">{{ applicationStatusLabel(item) }}</span>
                </td>
                <td @click.stop>
                  <button class="btn btn-review" @click="openModal(item)">Review</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Empty -->
        <section v-else class="empty-state">
          <div class="empty-icon">📋</div>
          <h3>No applications found</h3>
          <p>{{ searchTerm ? 'Try a different search term.' : statusFilter === 'all' ? 'No seller applications have been submitted yet.' : `No ${statusFilter} applications.` }}</p>
          <button v-if="statusFilter !== 'all'" class="btn btn-ghost mt-sm" @click="statusFilter = 'all'">Show all</button>
        </section>

        </div>
      </div>

      <!-- Review modal -->
      <div v-if="showModal" class="overlay" @click.self="closeModal">
        <div class="modal">
          <!-- Modal header -->
          <header class="modal-header">
            <div class="modal-user">
              <div class="avatar avatar-lg" :style="{ background: avatarColor(selected.name || selected.user?.name) }">
                {{ avatarInitials(selected.name || selected.user?.name) }}
              </div>
              <div>
                <p class="eyebrow">Seller application</p>
                <h3>{{ selected.name || selected.user?.name || 'Applicant' }}</h3>
                <p class="modal-email">{{ selected.email || selected.user?.email }}</p>
              </div>
            </div>
            <div class="modal-header-right">
              <span class="status-badge" :class="applicationStatus(selected)">{{ applicationStatusLabel(selected) }}</span>
              <button class="close-btn" @click="closeModal" title="Close">✕</button>
            </div>
          </header>

          <div class="modal-body" v-if="selected.id">
            <!-- Info grid -->
            <div class="detail-grid">
              <div class="detail-card">
                <span>Store Name</span>
                <strong>{{ selected.seller_profile?.store_name || '—' }}</strong>
              </div>
              <div class="detail-card">
                <span>GST Number</span>
                <strong class="mono">{{ selected.seller_profile?.gst_number || '—' }}</strong>
              </div>
              <div class="detail-card">
                <span>Phone</span>
                <strong>{{ selected.seller_profile?.phone || '—' }}</strong>
              </div>
              <div class="detail-card">
                <span>Applied</span>
                <strong>{{ timeAgo(selected.seller_applied_at) }}</strong>
                <small>{{ formatDate(selected.seller_applied_at) }}</small>
              </div>
            </div>

            <!-- Address -->
            <div class="info-block">
              <span>Store Address</span>
              <p>{{ selected.seller_profile?.address || 'No address provided.' }}</p>
            </div>

            <!-- Description -->
            <div class="info-block">
              <span>Store Description</span>
              <p>{{ selected.seller_profile?.description || 'No description provided.' }}</p>
            </div>

            <!-- Rejection notice (already rejected) -->
            <div v-if="selected.seller_rejected_at" class="info-block rejection-notice">
              <span>Rejection Reason</span>
              <p>{{ selected.seller_rejection_reason || 'No reason given.' }}</p>
              <small class="muted">Rejected {{ timeAgo(selected.seller_rejected_at) }} · {{ formatDate(selected.seller_rejected_at) }}</small>
            </div>

            <!-- Rejection textarea (only shown for pending) -->
            <div v-if="!selected.is_seller_approved && !selected.seller_rejected_at" class="info-block">
              <span>Rejection Reason <em class="opt">(leave blank to auto-generate)</em></span>
              <textarea v-model.trim="rejectionReason" rows="3" placeholder="Explain why this application is being rejected (optional)…"></textarea>
            </div>

            <!-- Action footer -->
            <div class="modal-footer">
              <!-- Already approved -->
              <div v-if="selected.is_seller_approved" class="approved-notice">
                <span class="status-badge approved">Approved</span>
                <p>This seller has already been approved.</p>
              </div>
              <!-- Already rejected — allow re-review -->
              <template v-else-if="selected.seller_rejected_at">
                <p class="muted small">You can override the rejection by approving now.</p>
                <div class="actions">
                  <button class="btn btn-ghost" @click="closeModal">Cancel</button>
                  <button class="btn btn-success" :disabled="actionLoading" @click="approveSelected">
                    {{ actionLoading ? 'Processing…' : 'Approve anyway' }}
                  </button>
                </div>
              </template>
              <!-- Pending -->
              <template v-else>
                <div class="actions">
                  <button class="btn btn-ghost" @click="closeModal">Cancel</button>
                  <button class="btn btn-danger" :disabled="actionLoading" @click="rejectSelected">
                    {{ actionLoading ? 'Processing…' : 'Reject' }}
                  </button>
                  <button class="btn btn-success" :disabled="actionLoading" @click="approveSelected">
                    {{ actionLoading ? 'Processing…' : 'Approve' }}
                  </button>
                </div>
              </template>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import AdminSidebar from '@/components/AdminSidebar.vue';
import AdminHeader from '@/components/AdminHeader.vue';
import api from '@/axios';

export default {
  name: 'AdminSellerApplications',
  components: { AdminSidebar, AdminHeader },
  data() {
    return {
      loading: false,
      actionLoading: false,
      error: '',
      searchTerm: '',
      statusFilter: 'pending',
      applications: [],
      showModal: false,
      selected: {},
      rejectionReason: '',
    };
  },
  computed: {
    stats() {
      const list = Array.isArray(this.applications) ? this.applications : [];
      return {
        all: list.length,
        pending: list.filter((i) => !i.is_seller_approved && !i.seller_rejected_at).length,
        approved: list.filter((i) => i.is_seller_approved).length,
        rejected: list.filter((i) => !i.is_seller_approved && i.seller_rejected_at).length,
      };
    },
    filteredApplications() {
      const list = Array.isArray(this.applications) ? this.applications : [];
      const search = String(this.searchTerm || '').trim().toLowerCase();

      const byStatus = list.filter((item) => {
        if (this.statusFilter === 'all') return true;
        if (this.statusFilter === 'approved') return item.is_seller_approved;
        if (this.statusFilter === 'rejected') return !item.is_seller_approved && item.seller_rejected_at;
        // pending
        return !item.is_seller_approved && !item.seller_rejected_at;
      });

      if (!search) return byStatus;

      return byStatus.filter((item) => {
        const haystack = [
          item.name,
          item.email,
          item.user?.name,
          item.user?.email,
          item.seller_profile?.store_name,
          item.seller_profile?.gst_number,
          item.seller_profile?.phone,
        ]
          .filter(Boolean)
          .join(' ')
          .toLowerCase();

        return haystack.includes(search);
      });
    },
  },
  mounted() {
    this.fetchApplications();
  },
  methods: {
    async fetchApplications() {
      this.loading = true;
      this.error = '';
      try {
        const { data } = await api.get('/admin/seller-applications');
        this.applications = Array.isArray(data) ? data : Array.isArray(data?.data) ? data.data : [];
      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to load seller applications.';
      } finally {
        this.loading = false;
      }
    },
    openModal(item) {
      this.selected = { ...item };
      this.rejectionReason = '';
      this.showModal = true;
    },
    closeModal() {
      this.showModal = false;
      this.selected = {};
      this.rejectionReason = '';
    },
    clearSearch() {
      this.searchTerm = '';
    },
    async approveSelected() {
      if (!this.selected?.id) return;
      this.actionLoading = true;
      this.error = '';
      try {
        await api.put(`/admin/seller-applications/${this.selected.id}/approve`);
        this.closeModal();
        await this.fetchApplications();
      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to approve application.';
      } finally {
        this.actionLoading = false;
      }
    },
    async rejectSelected() {
      if (!this.selected?.id) return;
      this.actionLoading = true;
      this.error = '';
      try {
        await api.put(`/admin/seller-applications/${this.selected.id}/reject`, {
          reason: this.rejectionReason,
          rejection_reason: this.rejectionReason,
        });
        this.closeModal();
        await this.fetchApplications();
      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to reject application.';
      } finally {
        this.actionLoading = false;
      }
    },
    applicationStatus(item) {
      if (!item) return 'pending';
      if (item.is_seller_approved) return 'approved';
      if (item.seller_rejected_at) return 'rejected';
      return 'pending';
    },
    applicationStatusLabel(item) {
      const s = this.applicationStatus(item);
      return s.charAt(0).toUpperCase() + s.slice(1);
    },
    avatarInitials(name) {
      if (!name) return '?';
      return name
        .split(' ')
        .slice(0, 2)
        .map((w) => w[0])
        .join('')
        .toUpperCase();
    },
    avatarColor(name) {
      const colors = ['#6366f1','#0ea5e9','#10b981','#f59e0b','#ef4444','#8b5cf6','#ec4899','#14b8a6'];
      if (!name) return colors[0];
      const idx = [...name].reduce((acc, c) => acc + c.charCodeAt(0), 0) % colors.length;
      return colors[idx];
    },
    timeAgo(value) {
      if (!value) return 'Unknown';
      const diff = Date.now() - new Date(value).getTime();
      const mins = Math.floor(diff / 60000);
      if (mins < 1) return 'Just now';
      if (mins < 60) return `${mins}m ago`;
      const hrs = Math.floor(mins / 60);
      if (hrs < 24) return `${hrs}h ago`;
      const days = Math.floor(hrs / 24);
      if (days < 30) return `${days}d ago`;
      const months = Math.floor(days / 30);
      return `${months}mo ago`;
    },
    formatDate(value) {
      if (!value) return '—';
      const parsed = new Date(value);
      if (Number.isNaN(parsed.getTime())) return '—';
      return parsed.toLocaleString('en-IN', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
      });
    },
  },
};
</script>

<style scoped>
/* ── Layout ──────────────────────────────── */
.page-shell {
  display: grid;
  gap: 1.15rem;
  padding-inline: 0.9rem;
  padding-bottom: 0.35rem;
}

/* ── Hero card ───────────────────────────── */
.hero-card {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  border: 1px solid #e2e8f0;
  border-radius: 1.2rem;
  background: linear-gradient(160deg, #ffffff 60%, #f0f9ff);
  padding: 1.2rem 1.4rem;
  box-shadow: 0 14px 32px rgba(15, 23, 42, 0.06);
}

.eyebrow {
  margin: 0 0 0.2rem;
  text-transform: uppercase;
  letter-spacing: 0.13em;
  font-size: 0.7rem;
  font-weight: 800;
  color: #0ea5e9;
}

.hero-card h2 {
  margin: 0;
  font-size: 1.45rem;
  font-weight: 900;
  color: #0f172a;
}

.hero-copy {
  margin: 0.3rem 0 0;
  color: #64748b;
  font-size: 0.9rem;
}

.hero-actions {
  display: grid;
  gap: 0.6rem;
  min-width: min(100%, 320px);
}

.hero-buttons {
  display: flex;
  gap: 0.5rem;
  justify-content: flex-end;
}

/* ── Search ──────────────────────────────── */
.search-input {
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 0.85rem;
  padding: 0.72rem 0.9rem;
  font-size: 0.91rem;
  background: #fff;
  color: #0f172a;
}
.search-input:focus {
  outline: none;
  border-color: #0ea5e9;
  box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.12);
}

/* ── Stats row ───────────────────────────── */
.stats-row {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.85rem;
}

.results-block {
  margin-top: 0.95rem;
  display: grid;
  gap: 1rem;
}

.stat-pill {
  display: flex;
  flex-direction: column;
  gap: 0.26rem;
  border: 2px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
  padding: 0.85rem 1.1rem;
  cursor: pointer;
  transition: border-color 0.15s, box-shadow 0.15s;
}
.stat-pill:hover { border-color: #94a3b8; }
.stat-pill.active { border-color: #0ea5e9; box-shadow: 0 0 0 3px rgba(14,165,233,0.1); }
.stat-pill.pending.active { border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245,158,11,0.1); }
.stat-pill.approved.active { border-color: #10b981; box-shadow: 0 0 0 3px rgba(16,185,129,0.1); }
.stat-pill.rejected.active { border-color: #ef4444; box-shadow: 0 0 0 3px rgba(239,68,68,0.1); }

.stat-label {
  font-size: 0.7rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  color: #64748b;
}
.stat-val {
  font-size: 1.5rem;
  font-weight: 900;
  color: #0f172a;
  line-height: 1;
}
.stat-pill.pending .stat-val { color: #b45309; }
.stat-pill.approved .stat-val { color: #059669; }
.stat-pill.rejected .stat-val { color: #dc2626; }

/* ── Buttons ──────────────────────────────── */
.btn {
  border: none;
  border-radius: 0.75rem;
  padding: 0.65rem 1.1rem;
  cursor: pointer;
  font-weight: 700;
  font-size: 0.86rem;
  transition: opacity 0.15s, background 0.15s;
}
.btn:disabled { opacity: 0.65; cursor: not-allowed; }
.btn-ghost { background: #f8fafc; border: 1px solid #cbd5e1; color: #334155; }
.btn-ghost:hover:not(:disabled) { background: #f1f5f9; }
.btn-review {
  background: #0f172a;
  color: #fff;
  padding: 0.45rem 0.85rem;
  font-size: 0.82rem;
  border-radius: 0.6rem;
  white-space: nowrap;
}
.btn-review:hover { background: #1e293b; }
.btn-success { background: #10b981; color: #fff; }
.btn-success:hover:not(:disabled) { background: #059669; }
.btn-danger { background: #ef4444; color: #fff; }
.btn-danger:hover:not(:disabled) { background: #dc2626; }
.mt-sm { margin-top: 0.75rem; }

/* ── Alert ────────────────────────────────── */
.alert.error {
  border: 1px solid #fecaca;
  color: #b91c1c;
  background: #fef2f2;
  border-radius: 0.9rem;
  padding: 0.8rem 1rem;
  font-size: 0.9rem;
  font-weight: 600;
}

/* ── Skeleton loader ─────────────────────── */
.skeleton-table {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
  overflow: hidden;
}
.skeleton-row {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 0.85rem 1rem;
  border-bottom: 1px solid #f1f5f9;
  animation: pulse 1.3s infinite;
}
.sk-avatar { width: 2.4rem; height: 2.4rem; border-radius: 50%; background: #e2e8f0; flex-shrink: 0; }
.sk-lines { flex: 1; display: grid; gap: 0.4rem; }
.sk-line { height: 10px; border-radius: 999px; background: #e2e8f0; }
.sk-line.long { width: 60%; }
.sk-line.short { width: 40%; }
.sk-cell { width: 80px; height: 10px; border-radius: 999px; background: #e2e8f0; }
.sk-badge { width: 60px; height: 20px; border-radius: 999px; background: #e2e8f0; }
.sk-btn { width: 64px; height: 28px; border-radius: 8px; background: #e2e8f0; }

/* ── Table ────────────────────────────────── */
.table-wrap {
  max-height: min(68vh, 760px);
  overflow-x: auto;
  overflow-y: auto;
  scrollbar-gutter: stable both-edges;
  scrollbar-width: thin;
  scrollbar-color: #94a3b8 #e2e8f0;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
}

.applications-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 940px;
}

.applications-table th,
.applications-table td {
  padding: 0.95rem 1rem;
  border-bottom: 1px solid #f1f5f9;
  text-align: left;
  vertical-align: middle;
  font-size: 0.87rem;
}

.applications-table th {
  position: sticky;
  top: 0;
  z-index: 1;
  background: #f8fafc;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.07em;
  font-size: 0.7rem;
  font-weight: 800;
}

.row-clickable { cursor: pointer; transition: background 0.1s; }
.row-clickable:hover { background: #f8fafc; }
.row-clickable:nth-child(even) { background: #fcfdff; }
.row-clickable:last-child td { border-bottom: none; }
.row-clickable:focus-visible {
  outline: 2px solid #0ea5e9;
  outline-offset: -2px;
}

/* ── User cell ────────────────────────────── */
.user-cell { display: flex; align-items: center; gap: 0.85rem; }

.avatar {
  width: 2.4rem;
  height: 2.4rem;
  border-radius: 50%;
  display: grid;
  place-items: center;
  font-size: 0.78rem;
  font-weight: 800;
  color: #fff;
  flex-shrink: 0;
  letter-spacing: 0.03em;
}

.avatar-lg {
  width: 3.2rem;
  height: 3.2rem;
  font-size: 1rem;
}

.cell-wrap { display: grid; gap: 0.28rem; }
.cell-wrap strong { color: #0f172a; font-size: 0.88rem; }
.cell-wrap span { color: #64748b; font-size: 0.78rem; }

.truncate {
  max-width: 240px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  display: block;
}

.mono { font-family: ui-monospace, monospace; font-size: 0.84rem; color: #334155; }

/* ── Status badges ───────────────────────── */
.status-badge {
  display: inline-block;
  padding: 0.28rem 0.65rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.07em;
  text-transform: uppercase;
}
.status-badge.pending  { background: #fef3c7; color: #92400e; }
.status-badge.approved { background: #dcfce7; color: #14532d; }
.status-badge.rejected { background: #fee2e2; color: #991b1b; }

/* ── Empty state ─────────────────────────── */
.empty-state {
  border: 1px dashed #cbd5e1;
  background: #fff;
  border-radius: 1rem;
  padding: 2.5rem 1.5rem;
  text-align: center;
}
.empty-icon { font-size: 2rem; margin-bottom: 0.5rem; }
.empty-state h3 { margin: 0; font-size: 1.05rem; font-weight: 800; color: #0f172a; }
.empty-state p { margin: 0.3rem 0 0; color: #64748b; font-size: 0.88rem; }

/* ── Modal overlay ───────────────────────── */
.overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.52);
  backdrop-filter: blur(2px);
  display: grid;
  place-items: center;
  z-index: 110;
  padding: 1rem;
}

.modal {
  width: min(680px, 100%);
  max-height: 92vh;
  overflow-y: auto;
  background: #fff;
  border-radius: 1.2rem;
  border: 1px solid #e2e8f0;
  box-shadow: 0 32px 72px rgba(15, 23, 42, 0.25);
  scrollbar-width: thin;
  scrollbar-color: #94a3b8 #e2e8f0;
}

/* ── Modal header ────────────────────────── */
.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1.1rem 1.3rem;
  border-bottom: 1px solid #e2e8f0;
  background: linear-gradient(160deg, #f8fafc, #ffffff);
  border-radius: 1.2rem 1.2rem 0 0;
}

.modal-user { display: flex; align-items: center; gap: 0.9rem; }

.modal-header h3 {
  margin: 0 0 0.1rem;
  color: #0f172a;
  font-size: 1.15rem;
  font-weight: 900;
}

.modal-email { margin: 0; color: #64748b; font-size: 0.82rem; }

.modal-header-right { display: flex; align-items: center; gap: 0.6rem; flex-shrink: 0; }

.close-btn {
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  color: #475569;
  border-radius: 0.6rem;
  width: 2.1rem;
  height: 2.1rem;
  cursor: pointer;
  font-size: 0.85rem;
  transition: background 0.15s;
  display: grid;
  place-items: center;
}
.close-btn:hover { background: #f1f5f9; }

/* ── Modal body ──────────────────────────── */
.modal-body {
  padding: 1.1rem 1.3rem;
  display: grid;
  gap: 0.85rem;
}

.detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.7rem;
}

.detail-card {
  border: 1px solid #e2e8f0;
  border-radius: 0.85rem;
  padding: 0.7rem 0.85rem;
  background: #f8fafc;
}
.detail-card span {
  display: block;
  font-size: 0.68rem;
  text-transform: uppercase;
  letter-spacing: 0.09em;
  color: #64748b;
  font-weight: 800;
}
.detail-card strong {
  display: block;
  margin-top: 0.2rem;
  color: #0f172a;
  font-size: 0.9rem;
  font-weight: 700;
}
.detail-card small { display: block; color: #94a3b8; font-size: 0.75rem; margin-top: 0.1rem; }

.info-block {
  border: 1px solid #e2e8f0;
  border-radius: 0.85rem;
  padding: 0.75rem 0.9rem;
  background: #fff;
}
.info-block span {
  display: block;
  font-size: 0.68rem;
  text-transform: uppercase;
  letter-spacing: 0.09em;
  color: #64748b;
  font-weight: 800;
}
.info-block .opt { font-style: italic; text-transform: none; letter-spacing: 0; font-weight: 500; }
.info-block p { margin: 0.35rem 0 0; color: #334155; font-size: 0.9rem; line-height: 1.55; }
.info-block textarea {
  margin-top: 0.45rem;
  width: 100%;
  border-radius: 0.75rem;
  border: 1px solid #cbd5e1;
  padding: 0.65rem 0.75rem;
  font-size: 0.9rem;
  color: #0f172a;
  resize: vertical;
  box-sizing: border-box;
}
.info-block textarea:focus {
  outline: none;
  border-color: #0ea5e9;
  box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.12);
}

.rejection-notice { background: #fff5f5; border-color: #fecaca; }
.rejection-notice span { color: #b91c1c; }

/* ── Modal footer ────────────────────────── */
.modal-footer {
  border-top: 1px solid #f1f5f9;
  padding-top: 0.85rem;
  display: grid;
  gap: 0.5rem;
  position: sticky;
  bottom: 0;
  background: #fff;
}

.approved-notice {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  padding: 0.6rem 0.85rem;
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  border-radius: 0.85rem;
}
.approved-notice p { margin: 0; color: #15803d; font-size: 0.88rem; font-weight: 600; }

.actions { display: flex; gap: 0.6rem; justify-content: flex-end; }

.muted { color: #94a3b8; }
.small { font-size: 0.82rem; }

/* ── Animations ──────────────────────────── */
@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.45; }
}

/* ── Responsive ──────────────────────────── */
@media (max-width: 960px) {
  .page-shell { padding-inline: 0.65rem; }
  .stats-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .hero-actions { min-width: 100%; }
}

@media (max-width: 640px) {
  .page-shell { padding-inline: 0.45rem; }
  .detail-grid { grid-template-columns: 1fr; }
  .stats-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .results-block { margin-top: 0.7rem; }
  .modal-header { flex-direction: column; align-items: flex-start; }
  .hero-buttons { justify-content: flex-start; }
}
</style>
