<template>
  <div class="admin-layout">
    <AdminSidebar />

    <div class="main-content">
      <AdminHeader title="Coupons" subtitle="Review active offers and manage coupon rules from one place." />

      <div class="content-wrap">
        <section class="hero-card">
          <div>
            <p class="eyebrow">Promotion controls</p>
            <h2>Coupon Management</h2>
            <p class="hero-copy">Create discount codes, enforce usage rules, and review how each coupon is constrained.</p>
          </div>

          <div class="toolbar-actions">
            <button class="btn btn-primary" @click="openForm()">+ New Coupon</button>
            <button class="btn btn-ghost" @click="fetchCoupons" :disabled="loading">{{ loading ? 'Refreshing...' : 'Refresh' }}</button>
          </div>
        </section>

        <section class="stats-grid">
          <article class="stat-card">
            <span>Total</span>
            <strong>{{ stats.total }}</strong>
          </article>
          <article class="stat-card active-card">
            <span>Active</span>
            <strong>{{ stats.active }}</strong>
          </article>
          <article class="stat-card inactive-card">
            <span>Inactive</span>
            <strong>{{ stats.inactive }}</strong>
          </article>
          <article class="stat-card first-card">
            <span>First Purchase</span>
            <strong>{{ stats.firstPurchaseOnly }}</strong>
          </article>
        </section>

        <div v-if="error" class="alert error">{{ error }}</div>

        <section class="filters card">
          <input v-model.trim="searchTerm" type="search" class="field search" placeholder="Search by code, description, creator" />
          <select v-model="statusFilter" class="field">
            <option value="all">All status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
          <select v-model="typeFilter" class="field">
            <option value="all">All types</option>
            <option value="percentage">Percentage</option>
            <option value="fixed">Fixed</option>
          </select>
        </section>

        <div v-if="loading" class="skeleton-wrap">
          <div v-for="i in 5" :key="i" class="skeleton-row"></div>
        </div>

        <div v-else-if="filteredCoupons.length" class="table-wrap card">
          <table class="coupon-table">
            <thead>
              <tr>
                <th>Code</th>
                <th>Discount</th>
                <th>Usage</th>
                <th>Validity</th>
                <th>Rules</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="coupon in filteredCoupons" :key="coupon.id">
                <td>
                  <div class="cell-stack">
                    <strong class="mono">{{ coupon.code }}</strong>
                    <span>{{ coupon.description || 'No description' }}</span>
                  </div>
                </td>
                <td>
                  <div class="cell-stack">
                    <strong>{{ formatDiscount(coupon) }}</strong>
                    <span v-if="Number(coupon.max_discount) > 0">Cap ₹{{ formatPrice(coupon.max_discount) }}</span>
                  </div>
                </td>
                <td>
                  <div class="cell-stack">
                    <strong>{{ coupon.used_count || 0 }} / {{ coupon.usage_limit || 'Unlimited' }}</strong>
                    <span>Per customer: {{ coupon.usage_per_customer || 1 }}</span>
                  </div>
                </td>
                <td>
                  <div class="cell-stack">
                    <strong>{{ formatDate(coupon.valid_from) }} - {{ formatDate(coupon.valid_until) }}</strong>
                    <span>Min purchase: {{ Number(coupon.minimum_purchase) > 0 ? `₹${formatPrice(coupon.minimum_purchase)}` : 'None' }}</span>
                  </div>
                </td>
                <td>
                  <div class="rule-stack">
                    <span v-if="coupon.for_first_purchase_only" class="rule-chip first">First purchase only</span>
                    <span v-if="formatConstraintCount(coupon.applicable_categories)" class="rule-chip">Categories: {{ formatConstraintCount(coupon.applicable_categories) }}</span>
                    <span v-if="formatConstraintCount(coupon.applicable_sellers)" class="rule-chip">Sellers: {{ formatConstraintCount(coupon.applicable_sellers) }}</span>
                    <span v-if="!coupon.for_first_purchase_only && !formatConstraintCount(coupon.applicable_categories) && !formatConstraintCount(coupon.applicable_sellers)" class="muted">General coupon</span>
                  </div>
                </td>
                <td>
                  <span class="status-badge" :class="coupon.is_active ? 'active' : 'inactive'">{{ coupon.is_active ? 'Active' : 'Inactive' }}</span>
                </td>
                <td>
                  <div class="actions">
                    <button class="btn btn-ghost" @click="openForm(coupon)">Edit</button>
                    <button class="btn btn-danger" :disabled="actionLoadingId === coupon.id" @click="destroyCoupon(coupon)">
                      {{ actionLoadingId === coupon.id ? 'Deleting...' : 'Delete' }}
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-else class="empty-state card">
          <h3>No coupons found</h3>
          <p>{{ searchTerm || statusFilter !== 'all' || typeFilter !== 'all' ? 'Try clearing filters or adjust your search.' : 'Create the first coupon to start running offers.' }}</p>
        </div>
      </div>

      <div v-if="showForm" class="overlay" @click.self="closeForm">
        <div class="modal">
          <div class="modal-header">
            <div>
              <p class="eyebrow">{{ form.id ? 'Edit Coupon' : 'Create Coupon' }}</p>
              <h3>{{ form.id ? 'Update coupon rules' : 'Create a new coupon' }}</h3>
              <p class="modal-copy">Select target categories or sellers when you want a scoped coupon.</p>
            </div>
            <button type="button" class="close-btn" @click="closeForm">&times;</button>
          </div>

          <form class="modal-body" @submit.prevent="submit">
            <div class="form-banner">
              <span class="banner-pill">{{ form.id ? 'Editing' : 'Creating' }}</span>
              <p>
                Configure value, limits, and targeting. Leave category/seller selectors empty to make this a general coupon.
              </p>
            </div>

            <section class="form-section-card">
              <h4>Core Setup</h4>
              <div class="form-grid">
                <div>
                  <label>Code</label>
                  <input v-model.trim="form.code" class="field" placeholder="SAVE10" required />
                </div>
                <div>
                  <label>Discount Type</label>
                  <select v-model="form.discount_type" class="field">
                    <option value="percentage">Percentage</option>
                    <option value="fixed">Fixed</option>
                  </select>
                </div>
                <div>
                  <label>Discount Value</label>
                  <input v-model.number="form.discount_value" type="number" min="0.01" step="0.01" class="field" required />
                </div>
                <div>
                  <label>Max Discount</label>
                  <input v-model.number="form.max_discount" type="number" min="0" step="0.01" class="field" placeholder="Optional" />
                </div>
                <div>
                  <label>Usage Limit</label>
                  <input v-model.number="form.usage_limit" type="number" min="1" class="field" placeholder="Leave blank for unlimited" />
                </div>
                <div>
                  <label>Usage Per Customer</label>
                  <input v-model.number="form.usage_per_customer" type="number" min="1" class="field" required />
                </div>
              </div>
            </section>

            <section class="form-section-card">
              <h4>Availability & Targeting</h4>
              <div class="form-grid">
                <div>
                  <label>Valid From</label>
                  <input v-model="form.valid_from" type="datetime-local" class="field" />
                </div>
                <div>
                  <label>Valid Until</label>
                  <input v-model="form.valid_until" type="datetime-local" class="field" />
                </div>
                <div>
                  <label>Minimum Purchase</label>
                  <input v-model.number="form.minimum_purchase" type="number" min="0" step="0.01" class="field" placeholder="0" />
                </div>
                <div class="checkbox-group">
                  <label class="checkbox-row">
                    <input v-model="form.for_first_purchase_only" type="checkbox" />
                    <span>First purchase only</span>
                  </label>
                  <label class="checkbox-row">
                    <input v-model="form.is_active" type="checkbox" />
                    <span>Active</span>
                  </label>
                </div>
                <div>
                  <label>Applicable Categories</label>
                  <select v-model="form.applicable_category_ids" class="field multi-select" multiple size="5">
                    <option v-for="category in categoryOptions" :key="category.id" :value="String(category.id)">
                      {{ category.name }} (ID {{ category.id }})
                    </option>
                  </select>
                  <p class="field-help">{{ form.applicable_category_ids.length }} selected. Leave empty for all categories.</p>
                </div>
                <div>
                  <label>Applicable Sellers</label>
                  <select v-model="form.applicable_seller_ids" class="field multi-select" multiple size="5">
                    <option v-for="seller in sellerOptions" :key="seller.id" :value="String(seller.id)">
                      {{ seller.name }} (ID {{ seller.id }})
                    </option>
                  </select>
                  <p class="field-help">{{ form.applicable_seller_ids.length }} selected. Leave empty for all sellers.</p>
                </div>
              </div>
            </section>

            <section class="form-section-card">
              <label>Description</label>
              <textarea v-model.trim="form.description" class="field textarea" rows="4" placeholder="Describe the offer and any limitations"></textarea>
            </section>

            <div class="modal-actions">
              <button type="button" class="btn btn-ghost" @click="closeForm">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Saving...' : (form.id ? 'Update Coupon' : 'Create Coupon') }}</button>
            </div>
          </form>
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
  name: 'AdminCoupons',
  components: { AdminSidebar, AdminHeader },
  data() {
    return {
      loading: true,
      saving: false,
      error: '',
      coupons: [],
      searchTerm: '',
      statusFilter: 'all',
      typeFilter: 'all',
      showForm: false,
      actionLoadingId: null,
      categoryOptions: [],
      sellerOptions: [],
      form: this.emptyForm(),
    };
  },
  computed: {
    filteredCoupons() {
      const search = String(this.searchTerm || '').trim().toLowerCase();
      const statusFilter = String(this.statusFilter || 'all').toLowerCase();
      const typeFilter = String(this.typeFilter || 'all').toLowerCase();

      return (Array.isArray(this.coupons) ? this.coupons : []).filter((coupon) => {
        const matchesStatus = statusFilter === 'all' || (statusFilter === 'active' ? coupon.is_active : !coupon.is_active);
        const matchesType = typeFilter === 'all' || String(coupon.discount_type || '').toLowerCase() === typeFilter;

        if (!matchesStatus || !matchesType) return false;
        if (!search) return true;

        const haystack = [coupon.code, coupon.description, coupon.creator?.name, coupon.creator?.email, coupon.discount_type]
          .filter(Boolean)
          .join(' ')
          .toLowerCase();

        return haystack.includes(search);
      });
    },
    stats() {
      const list = Array.isArray(this.coupons) ? this.coupons : [];
      return {
        total: list.length,
        active: list.filter((coupon) => !!coupon.is_active).length,
        inactive: list.filter((coupon) => !coupon.is_active).length,
        firstPurchaseOnly: list.filter((coupon) => !!coupon.for_first_purchase_only).length,
      };
    },
  },
  mounted() {
    this.fetchCoupons();
    this.fetchReferenceData();
  },
  methods: {
    emptyForm() {
      return {
        id: null,
        code: '',
        description: '',
        discount_type: 'percentage',
        discount_value: '',
        max_discount: '',
        usage_limit: '',
        usage_per_customer: 1,
        valid_from: '',
        valid_until: '',
        minimum_purchase: '',
        applicable_category_ids: [],
        applicable_seller_ids: [],
        for_first_purchase_only: false,
        is_active: true,
      };
    },
    async fetchReferenceData() {
      try {
        const [categoriesRes, usersRes] = await Promise.all([
          api.get('/admin/categories'),
          api.get('/admin/users'),
        ]);

        const categories = Array.isArray(categoriesRes?.data) ? categoriesRes.data : [];
        const users = Array.isArray(usersRes?.data) ? usersRes.data : [];

        this.categoryOptions = categories.map((category) => ({
          id: Number(category.id),
          name: category.name || `Category #${category.id}`,
        }));

        this.sellerOptions = users
          .filter((user) => String(user?.role || '').toLowerCase() === 'seller')
          .map((seller) => ({
            id: Number(seller.id),
            name: seller.name || `Seller #${seller.id}`,
          }));
      } catch {
        // Keep form usable even when reference lists fail to load.
        this.categoryOptions = [];
        this.sellerOptions = [];
      }
    },
    async fetchCoupons() {
      this.loading = true;
      this.error = '';
      try {
        const { data } = await api.get('/admin/coupons');
        this.coupons = Array.isArray(data) ? data : [];
      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to load coupons.';
      } finally {
        this.loading = false;
      }
    },
    openForm(coupon = null) {
      this.error = '';
      if (!coupon) {
        this.form = this.emptyForm();
        this.showForm = true;
        return;
      }

      this.form = {
        id: coupon.id,
        code: coupon.code || '',
        description: coupon.description || '',
        discount_type: coupon.discount_type || 'percentage',
        discount_value: Number(coupon.discount_value || 0),
        max_discount: coupon.max_discount ?? '',
        usage_limit: coupon.usage_limit ?? '',
        usage_per_customer: Number(coupon.usage_per_customer || 1),
        valid_from: this.toDatetimeLocal(coupon.valid_from),
        valid_until: this.toDatetimeLocal(coupon.valid_until),
        minimum_purchase: coupon.minimum_purchase ?? '',
        applicable_category_ids: this.constraintToSelection(coupon.applicable_categories),
        applicable_seller_ids: this.constraintToSelection(coupon.applicable_sellers),
        for_first_purchase_only: !!coupon.for_first_purchase_only,
        is_active: !!coupon.is_active,
      };
      this.showForm = true;
    },
    closeForm() {
      this.showForm = false;
      this.form = this.emptyForm();
    },
    buildPayload() {
      return {
        code: this.form.code,
        description: this.form.description || null,
        discount_type: this.form.discount_type,
        discount_value: this.form.discount_value,
        max_discount: this.form.max_discount === '' ? null : this.form.max_discount,
        usage_limit: this.form.usage_limit === '' ? null : this.form.usage_limit,
        usage_per_customer: this.form.usage_per_customer,
        valid_from: this.form.valid_from || null,
        valid_until: this.form.valid_until || null,
        minimum_purchase: this.form.minimum_purchase === '' ? null : this.form.minimum_purchase,
        applicable_categories: this.form.applicable_category_ids.length ? this.form.applicable_category_ids.map((id) => Number(id)) : null,
        applicable_sellers: this.form.applicable_seller_ids.length ? this.form.applicable_seller_ids.map((id) => Number(id)) : null,
        for_first_purchase_only: !!this.form.for_first_purchase_only,
        is_active: !!this.form.is_active,
      };
    },
    async submit() {
      this.saving = true;
      this.error = '';
      try {
        const payload = this.buildPayload();
        if (this.form.id) {
          await api.put(`/admin/coupons/${this.form.id}`, payload);
        } else {
          await api.post('/admin/coupons', payload);
        }
        this.closeForm();
        await this.fetchCoupons();
      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to save coupon.';
      } finally {
        this.saving = false;
      }
    },
    async destroyCoupon(coupon) {
      if (!confirm(`Delete coupon ${coupon.code}?`)) return;
      this.actionLoadingId = coupon.id;
      this.error = '';
      try {
        await api.delete(`/admin/coupons/${coupon.id}`);
        await this.fetchCoupons();
      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to delete coupon.';
      } finally {
        this.actionLoadingId = null;
      }
    },
    formatDiscount(coupon) {
      if (String(coupon.discount_type || '') === 'percentage') {
        return `${Number(coupon.discount_value || 0)}% off`;
      }
      return `₹${this.formatPrice(coupon.discount_value)} off`;
    },
    formatPrice(value) {
      return (Number(value) || 0).toLocaleString('en-IN');
    },
    formatDate(value) {
      if (!value) return 'Open';
      const parsed = new Date(value);
      if (Number.isNaN(parsed.getTime())) return 'Open';
      return parsed.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    },
    formatConstraintCount(value) {
      try {
        const parsed = Array.isArray(value) ? value : JSON.parse(value || '[]');
        return Array.isArray(parsed) && parsed.length ? parsed.length : 0;
      } catch {
        return 0;
      }
    },
    constraintToSelection(value) {
      try {
        const parsed = Array.isArray(value) ? value : JSON.parse(value || '[]');
        return Array.isArray(parsed)
          ? parsed.map((item) => String(item)).filter(Boolean)
          : [];
      } catch {
        return [];
      }
    },
    toDatetimeLocal(value) {
      if (!value) return '';
      const parsed = new Date(value);
      if (Number.isNaN(parsed.getTime())) return '';
      const offset = parsed.getTimezoneOffset();
      const adjusted = new Date(parsed.getTime() - offset * 60000);
      return adjusted.toISOString().slice(0, 16);
    },
  },
};
</script>

<style scoped>
.admin-layout { display: flex; min-height: 100vh; }
.main-content { flex: 1; min-width: 0; background: #f8fafc; min-height: 100vh; }
.content-wrap { padding: 1rem 1.25rem 1.25rem; display: grid; gap: 1rem; }
.card { border: 1px solid #e2e8f0; border-radius: 1rem; background: #fff; box-shadow: 0 10px 24px rgba(15, 23, 42, 0.05); }
.hero-card { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 1rem; border: 1px solid #e2e8f0; border-radius: 1rem; background: linear-gradient(160deg, #ffffff 58%, #ecfeff); padding: 1rem 1.15rem; box-shadow: 0 10px 24px rgba(15, 23, 42, 0.05); }
.eyebrow { margin: 0 0 0.2rem; font-size: 0.7rem; letter-spacing: 0.1em; text-transform: uppercase; font-weight: 800; color: #0284c7; }
.hero-card h2, .modal-header h3, .empty-state h3 { margin: 0; color: #0f172a; }
.hero-copy, .modal-copy { margin: 0.35rem 0 0; color: #64748b; font-size: 0.9rem; }
.toolbar-actions, .actions, .modal-actions { display: flex; gap: 0.55rem; flex-wrap: wrap; }
.stats-grid { display: grid; gap: 0.85rem; grid-template-columns: repeat(4, minmax(0, 1fr)); }
.stat-card { border: 1px solid #e2e8f0; border-radius: 1rem; background: #fff; padding: 0.95rem 1rem; box-shadow: 0 10px 22px rgba(15, 23, 42, 0.05); }
.stat-card span { display: block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; }
.stat-card strong { display: block; margin-top: 0.35rem; font-size: 1.35rem; color: #0f172a; }
.active-card strong { color: #15803d; }
.inactive-card strong { color: #b45309; }
.first-card strong { color: #7c3aed; }
.alert.error { border: 1px solid #fecaca; background: #fff1f2; color: #be123c; border-radius: 0.9rem; padding: 0.8rem 1rem; font-size: 0.92rem; }
.filters { padding: 0.9rem; display: grid; gap: 0.75rem; grid-template-columns: minmax(0, 1.6fr) repeat(2, minmax(0, 0.8fr)); }
.field { width: 100%; border: 1px solid #cbd5e1; border-radius: 0.85rem; padding: 0.75rem 0.9rem; font-size: 0.92rem; background: #fff; }
.field:focus { outline: none; border-color: #0ea5e9; box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.12); }
.search { min-width: 0; }
.skeleton-wrap { display: grid; gap: 0.75rem; }
.skeleton-row { height: 4rem; border-radius: 1rem; background: linear-gradient(90deg, #e2e8f0, #f8fafc, #e2e8f0); background-size: 200% 100%; animation: shimmer 1.2s infinite; }
@keyframes shimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
.table-wrap { overflow: auto; }
.coupon-table { width: 100%; min-width: 1100px; border-collapse: collapse; }
.coupon-table th, .coupon-table td { padding: 0.85rem 0.95rem; border-bottom: 1px solid #edf2f7; text-align: left; vertical-align: top; }
.coupon-table th { background: #f8fafc; color: #475569; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.08em; position: sticky; top: 0; }
.cell-stack, .rule-stack { display: grid; gap: 0.2rem; }
.mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
.muted { color: #64748b; font-size: 0.82rem; }
.rule-chip, .status-badge { display: inline-flex; align-items: center; width: fit-content; padding: 0.28rem 0.6rem; border-radius: 999px; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.04em; }
.rule-chip { background: #e0f2fe; color: #0f766e; }
.rule-chip.first { background: #f3e8ff; color: #7c3aed; }
.status-badge.active { background: #dcfce7; color: #166534; }
.status-badge.inactive { background: #fef3c7; color: #92400e; }
.btn { border: none; border-radius: 0.75rem; padding: 0.58rem 0.9rem; cursor: pointer; font-weight: 700; font-size: 0.85rem; transition: transform 0.18s ease, opacity 0.18s ease; }
.btn:hover { transform: translateY(-1px); }
.btn-primary { background: #0f172a; color: #fff; }
.btn-ghost { background: #e2e8f0; color: #0f172a; }
.btn-danger { background: #dc2626; color: #fff; }
.empty-state { padding: 2rem 1rem; text-align: center; }
.empty-state p { margin: 0.4rem 0 0; color: #64748b; }
.overlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.56); display: flex; align-items: center; justify-content: center; padding: 1rem; z-index: 50; }
.modal { width: 100%; max-width: 860px; max-height: 92vh; overflow: auto; border-radius: 1.2rem; background: #fff; box-shadow: 0 24px 60px rgba(15, 23, 42, 0.3); }
.modal-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: 1rem 1.1rem; border-bottom: 1px solid #e2e8f0; }
.close-btn { border: none; background: #f1f5f9; color: #334155; width: 2.1rem; height: 2.1rem; border-radius: 999px; font-size: 1.1rem; cursor: pointer; }
.modal-body { padding: 1rem 1.1rem 1.15rem; display: grid; gap: 1rem; }
.form-banner { border: 1px solid #bae6fd; border-radius: 0.9rem; background: linear-gradient(160deg, #f0f9ff, #ecfeff); padding: 0.75rem 0.9rem; }
.form-banner p { margin: 0.45rem 0 0; color: #0f172a; font-size: 0.85rem; }
.banner-pill { display: inline-flex; align-items: center; padding: 0.25rem 0.58rem; border-radius: 999px; background: #0ea5e9; color: #fff; font-size: 0.7rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; }
.form-section-card { border: 1px solid #e2e8f0; border-radius: 0.9rem; background: #f8fafc; padding: 0.85rem; }
.form-section-card h4 { margin: 0 0 0.75rem; font-size: 0.82rem; font-weight: 900; letter-spacing: 0.08em; text-transform: uppercase; color: #475569; }
.form-grid { display: grid; gap: 0.85rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
.form-grid label, .modal-body > div > label { display: block; margin-bottom: 0.35rem; font-size: 0.78rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #64748b; }
.textarea { resize: vertical; min-height: 96px; }
.field-help { margin: 0.35rem 0 0; color: #64748b; font-size: 0.78rem; }
.multi-select { min-height: 9.4rem; }
.checkbox-group { display: grid; gap: 0.5rem; align-content: center; }
.checkbox-row { display: flex; align-items: center; gap: 0.55rem; font-size: 0.9rem; color: #0f172a; }
@media (max-width: 960px) {
  .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .filters, .form-grid { grid-template-columns: 1fr; }
}
</style>
