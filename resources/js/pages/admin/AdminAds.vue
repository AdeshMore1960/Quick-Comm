<template>
  <div class="admin-layout">
    <AdminSidebar />

    <div class="main-content">
      <AdminHeader title="Manage Ads" subtitle="Create, inspect, and control banner or product ads from one place." />

      <div class="page-shell">
        <section class="hero-card">
          <div>
            <p class="eyebrow">Advertisement center</p>
            <h2>Admin Ads</h2>
            <p class="hero-copy">Search campaigns, track live inventory, and review ad timing before publishing.</p>
          </div>

          <div class="hero-actions">
            <button class="btn btn-primary" @click="openForm()">+ New Ad</button>
            <button class="btn btn-secondary" @click="fetchAds" :disabled="loading">Refresh</button>
          </div>
        </section>

        <section class="stats-grid">
          <article class="stat-card">
            <span>Total Ads</span>
            <strong>{{ adStats.total }}</strong>
          </article>
          <article class="stat-card emerald">
            <span>Active</span>
            <strong>{{ adStats.active }}</strong>
          </article>
          <article class="stat-card sky">
            <span>Product Ads</span>
            <strong>{{ adStats.product }}</strong>
          </article>
          <article class="stat-card amber">
            <span>Banner Ads</span>
            <strong>{{ adStats.banner }}</strong>
          </article>
        </section>

        <div v-if="error" class="alert error">{{ error }}</div>

        <section class="toolbar">
          <input v-model.trim="searchTerm" type="search" class="search-input" placeholder="Search title, type, product, tagline" />
          <select v-model="typeFilter" class="filter-select">
            <option value="all">All types</option>
            <option value="banner">Banner</option>
            <option value="product">Product</option>
          </select>
          <select v-model="statusFilter" class="filter-select">
            <option value="all">All status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </section>

        <div v-if="loading" class="loading-grid">
          <div v-for="i in 3" :key="i" class="loading-card">
            <div class="loading-line w-32"></div>
            <div class="loading-line w-20"></div>
            <div class="loading-block"></div>
          </div>
        </div>

        <section v-else-if="filteredAds.length" class="table-wrap">
          <table class="ads-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Type</th>
                <th>Title</th>
                <th>Product</th>
                <th>Image</th>
                <th>Bid / Offer</th>
                <th>Priority</th>
                <th>Timing</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="ad in filteredAds" :key="ad.id">
                <td>#{{ ad.id }}</td>
                <td>
                  <span class="type-pill" :class="ad.type">{{ formatType(ad.type) }}</span>
                </td>
                <td>
                  <div class="title-cell">
                    <strong>{{ ad.title || 'Untitled ad' }}</strong>
                    <span>{{ ad.tagline || 'No tagline provided' }}</span>
                  </div>
                </td>
                <td>
                  <div class="product-cell">
                    <strong>{{ ad.product?.name || '-' }}</strong>
                    <span v-if="ad.product_id">Product ID: {{ ad.product_id }}</span>
                  </div>
                </td>
                <td>
                  <div class="media-cell">
                    <img v-if="ad.image" :src="ad.image" class="thumb" alt="Ad image" />
                    <div v-else class="thumb empty-thumb">No image</div>
                  </div>
                </td>
                <td>
                  <div class="price-cell">
                    <strong>₹{{ formatPrice(ad.bid) }}</strong>
                    <span v-if="ad.offer_price">Offer ₹{{ formatPrice(ad.offer_price) }}</span>
                  </div>
                </td>
                <td>{{ ad.priority ?? 0 }}</td>
                <td>
                  <div class="timing-cell">
                    <span>{{ formatDate(ad.starts_at) }}</span>
                    <small>to {{ formatDate(ad.ends_at) }}</small>
                  </div>
                </td>
                <td>
                  <button
                    type="button"
                    class="status-toggle"
                    :class="ad.is_active ? 'active' : 'inactive'"
                    @click="toggleActive(ad)"
                  >
                    {{ ad.is_active ? 'Active' : 'Inactive' }}
                  </button>
                </td>
                <td>
                  <div class="row-actions">
                    <button class="btn btn-ghost" @click="edit(ad)">Edit</button>
                    <button class="btn btn-danger" @click="destroy(ad.id)">Delete</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </section>

        <section v-else class="empty-state">
          <h3>No ads found</h3>
          <p>Try clearing the filters or create a new ad to get started.</p>
        </section>
      </div>

      <div v-if="showForm" class="overlay" @click.self="closeForm">
        <div class="modal">
          <div class="modal-header">
            <div>
              <p class="eyebrow">{{ form.id ? 'Edit Ad' : 'Create Ad' }}</p>
              <h3>{{ form.id ? 'Update advertisement' : 'Create advertisement' }}</h3>
              <p class="modal-copy">Use product ads for linked products and banner ads for standalone promotions.</p>
            </div>
            <button class="close-btn" type="button" @click="closeForm">&times;</button>
          </div>

          <form class="modal-body" @submit.prevent="submit">
            <div class="form-layout">
              <div class="form-stack">
                <section class="form-section">
                  <h4>Core details</h4>
                  <div class="field-grid">
                    <div>
                      <label>Type</label>
                      <select v-model="form.type" @change="onTypeChange">
                        <option value="banner">Banner</option>
                        <option value="product">Product</option>
                      </select>
                    </div>
                    <div>
                      <label>Priority</label>
                      <input type="number" min="0" v-model.number="form.priority" placeholder="0" />
                    </div>
                  </div>

                  <label>Title</label>
                  <input v-model.trim="form.title" placeholder="Summer sale spotlight" />

                  <label>Tagline</label>
                  <input v-model.trim="form.tagline" placeholder="Short supporting line" />
                </section>

                <section class="form-section">
                  <h4>Targeting</h4>
                  <div v-if="form.type === 'product'" class="field-stack">
                    <label>Product ID</label>
                    <input
                      type="number"
                      min="1"
                      v-model.number="form.product_id"
                      placeholder="Linked product ID"
                    />
                    <p class="field-help">Product ads must point to a valid product.</p>
                  </div>

                  <div v-else class="field-stack">
                    <label>Image URL</label>
                    <input v-model.trim="form.image" placeholder="https://..." />

                    <label>Target URL</label>
                    <input v-model.trim="form.target_url" placeholder="https://..." />
                    <p class="field-help">Banner ads need at least an image or a destination URL.</p>
                  </div>
                </section>

                <section class="form-section">
                  <h4>Pricing and schedule</h4>
                  <div class="field-grid">
                    <div>
                      <label>Bid (₹)</label>
                      <input type="number" min="0" step="0.01" v-model.number="form.bid" />
                    </div>
                    <div>
                      <label>Offer Price (₹)</label>
                      <input type="number" min="0" step="0.01" v-model.number="form.offer_price" />
                    </div>
                  </div>

                  <div class="field-grid">
                    <div>
                      <label>Start At</label>
                      <input type="datetime-local" v-model="form.starts_at" />
                    </div>
                    <div>
                      <label>End At</label>
                      <input type="datetime-local" v-model="form.ends_at" />
                    </div>
                  </div>

                  <label class="checkbox-row">
                    <input type="checkbox" v-model="form.is_active" />
                    <span>Active</span>
                  </label>
                </section>
              </div>

              <aside class="preview-panel">
                <div class="preview-card">
                  <div class="preview-image-wrap">
                    <img v-if="previewImage" :src="previewImage" alt="Ad preview" class="preview-image" />
                    <div v-else class="preview-empty">Ad preview</div>
                  </div>

                  <div class="preview-body">
                    <div class="preview-badges">
                      <span class="type-pill" :class="form.type">{{ formatType(form.type) }}</span>
                      <span class="status-chip" :class="form.is_active ? 'active' : 'inactive'">
                        {{ form.is_active ? 'Active' : 'Inactive' }}
                      </span>
                    </div>
                    <h4>{{ form.title || 'Untitled ad' }}</h4>
                    <p>{{ form.tagline || 'Tagline preview appears here.' }}</p>

                    <div class="preview-list">
                      <div>
                        <span>Bid</span>
                        <strong>₹{{ formatPrice(form.bid) }}</strong>
                      </div>
                      <div>
                        <span>Priority</span>
                        <strong>{{ form.priority || 0 }}</strong>
                      </div>
                      <div>
                        <span>Offer Price</span>
                        <strong>{{ form.offer_price ? `₹${formatPrice(form.offer_price)}` : '—' }}</strong>
                      </div>
                      <div>
                        <span>Window</span>
                        <strong>{{ form.starts_at ? formatDate(form.starts_at) : 'No start set' }}</strong>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="preview-note">
                  <strong>{{ form.type === 'product' ? 'Product ad rules' : 'Banner ad rules' }}</strong>
                  <p v-if="form.type === 'product'">Link a valid product and use the preview to check the campaign message.</p>
                  <p v-else>Provide an image or a destination URL so the banner can be shown properly.</p>
                </div>
              </aside>
            </div>

            <div class="modal-actions">
              <button type="button" class="btn btn-secondary" @click="closeForm">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">
                {{ saving ? 'Saving...' : (form.id ? 'Update' : 'Create') }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import AdminSidebar from '@/components/AdminSidebar.vue'
import AdminHeader from '@/components/AdminHeader.vue'
import api from '../../axios'

export default {
  name: 'AdminAds',
  components: { AdminSidebar, AdminHeader },
  data() {
    return {
      ads: [],
      loading: false,
      saving: false,
      showForm: false,
      error: '',
      searchTerm: '',
      typeFilter: 'all',
      statusFilter: 'all',
      form: this.emptyForm()
    }
  },
  computed: {
    filteredAds() {
      const search = String(this.searchTerm || '').toLowerCase().trim()
      const typeFilter = String(this.typeFilter || 'all').toLowerCase()
      const statusFilter = String(this.statusFilter || 'all').toLowerCase()

      return this.ads.filter((ad) => {
        const type = String(ad.type || '').toLowerCase()
        const matchesType = typeFilter === 'all' || type === typeFilter
        const matchesStatus =
          statusFilter === 'all' ||
          (statusFilter === 'active' && ad.is_active) ||
          (statusFilter === 'inactive' && !ad.is_active)

        if (!matchesType || !matchesStatus) return false
        if (!search) return true

        const haystack = [
          ad.id,
          ad.type,
          ad.title,
          ad.tagline,
          ad.product?.name,
          ad.target_url,
          ad.image
        ]
          .filter(Boolean)
          .join(' ')
          .toLowerCase()

        return haystack.includes(search)
      })
    },
    adStats() {
      const list = Array.isArray(this.ads) ? this.ads : []
      return {
        total: list.length,
        active: list.filter((ad) => !!ad.is_active).length,
        product: list.filter((ad) => String(ad.type || '').toLowerCase() === 'product').length,
        banner: list.filter((ad) => String(ad.type || '').toLowerCase() === 'banner').length
      }
    },
    previewImage() {
      return this.form.image || (this.form.type === 'product' ? this.selectedProductImage : '') || ''
    },
    selectedProductImage() {
      return ''
    }
  },
  mounted() {
    this.fetchAds()
  },
  methods: {
    emptyForm() {
      return {
        id: null,
        type: 'banner',
        title: '',
        tagline: '',
        product_id: null,
        image: '',
        target_url: '',
        bid: 0,
        priority: 0,
        offer_price: null,
        starts_at: '',
        ends_at: '',
        is_active: false
      }
    },
    getHeaders() {
      return { Authorization: `Bearer ${localStorage.getItem('token')}` }
    },
    async fetchAds() {
      this.loading = true
      this.error = ''
      try {
        const res = await api.get('/admin/ads', { headers: this.getHeaders() })
        const payload = res?.data
        this.ads = Array.isArray(payload) ? payload : Array.isArray(payload?.data) ? payload.data : []
      } catch (err) {
        console.error('Failed to load ads', err)
        this.error = err?.response?.data?.message || 'Unable to load ads right now.'
      } finally {
        this.loading = false
      }
    },
    openForm(ad = null) {
      this.error = ''
      if (ad) {
        this.form = {
          id: ad.id,
          type: ad.type || 'banner',
          title: ad.title || '',
          tagline: ad.tagline || '',
          product_id: ad.product_id || null,
          image: ad.image || '',
          target_url: ad.target_url || '',
          bid: ad.bid ?? 0,
          priority: ad.priority ?? 0,
          offer_price: ad.offer_price ?? null,
          starts_at: this.toLocalDateTimeInput(ad.starts_at),
          ends_at: this.toLocalDateTimeInput(ad.ends_at),
          is_active: !!ad.is_active
        }
      } else {
        this.form = this.emptyForm()
      }
      this.showForm = true
    },
    closeForm() {
      this.showForm = false
      this.form = this.emptyForm()
    },
    onTypeChange() {
      if (this.form.type === 'product') {
        this.form.target_url = ''
        this.form.image = ''
      } else {
        this.form.product_id = null
      }
    },
    toLocalDateTimeInput(dt) {
      if (!dt) return ''
      const date = new Date(dt)
      if (Number.isNaN(date.getTime())) return ''
      const pad = (value) => String(value).padStart(2, '0')
      return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`
    },
    toServerDateTime(dt) {
      if (!dt) return null
      return String(dt).replace('T', ' ')
    },
    formatDate(date) {
      if (!date) return '-'
      const parsed = new Date(date)
      if (Number.isNaN(parsed.getTime())) return '-'
      return parsed.toLocaleString('en-IN', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      })
    },
    formatPrice(value) {
      return (Number(value) || 0).toLocaleString('en-IN')
    },
    formatType(type) {
      const value = String(type || '').trim().toLowerCase()
      return value ? value.charAt(0).toUpperCase() + value.slice(1) : 'Ad'
    },
    async submit() {
      this.saving = true
      this.error = ''
      try {
        const payload = {
          type: this.form.type || 'banner',
          title: this.form.title?.trim() || null,
          tagline: this.form.tagline?.trim() || null,
          product_id: this.form.product_id || null,
          image: this.form.type === 'banner' ? this.form.image?.trim() || null : this.form.image?.trim() || null,
          target_url: this.form.type === 'banner' ? this.form.target_url?.trim() || null : null,
          bid: this.form.bid === '' || this.form.bid == null ? 0 : this.form.bid,
          offer_price: this.form.offer_price === '' ? null : this.form.offer_price,
          priority: this.form.priority === '' || this.form.priority == null ? 0 : this.form.priority,
          starts_at: this.toServerDateTime(this.form.starts_at),
          ends_at: this.toServerDateTime(this.form.ends_at),
          is_active: !!this.form.is_active
        }

        if (payload.type === 'product' && !payload.product_id) {
          this.error = 'Product ads must have a valid Product ID.'
          return
        }

        if (payload.type === 'banner' && !payload.image && !payload.target_url) {
          this.error = 'Banner ads must have at least an Image URL or a Target URL.'
          return
        }

        if (this.form.id) {
          await api.put(`/admin/ads/${this.form.id}`, payload, { headers: this.getHeaders() })
        } else {
          await api.post('/admin/ads', payload, { headers: this.getHeaders() })
        }

        await this.fetchAds()
        this.closeForm()
      } catch (err) {
        if (err.response?.status === 422) {
          const messages = Object.values(err.response.data.errors || {}).flat().join('\n')
          this.error = messages || 'Validation failed.'
        } else {
          console.error('Save failed', err)
          this.error = err?.response?.data?.message || 'Failed to save ad.'
        }
      } finally {
        this.saving = false
      }
    },
    async destroy(id) {
      if (!confirm('Delete this ad?')) return
      try {
        await api.delete(`/admin/ads/${id}`, { headers: this.getHeaders() })
        await this.fetchAds()
      } catch (err) {
        console.error('Delete failed', err)
        this.error = err?.response?.data?.message || 'Failed to delete ad.'
      }
    },
    async toggleActive(ad) {
      try {
        if (ad.is_active) {
          await api.post(`/admin/ads/${ad.id}/deactivate`, {}, { headers: this.getHeaders() })
        } else {
          await api.post(`/admin/ads/${ad.id}/activate`, {}, { headers: this.getHeaders() })
        }
        await this.fetchAds()
      } catch (err) {
        console.error('Toggle active failed', err)
        this.error = err?.response?.data?.message || 'Failed to update ad status.'
      }
    }
  }
}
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
  min-height: 100vh;
}

.page-shell {
  display: grid;
  gap: 1rem;
  padding: 1rem 1.25rem 1.4rem;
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

.hero-card h2,
.modal-header h3 {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 900;
  color: #0f172a;
}

.hero-copy,
.modal-copy {
  margin: 0.35rem 0 0;
  color: #64748b;
  font-size: 0.92rem;
}

.hero-actions {
  display: flex;
  gap: 0.7rem;
  flex-wrap: wrap;
}

.btn {
  border: none;
  border-radius: 0.75rem;
  padding: 0.7rem 1rem;
  cursor: pointer;
  font-weight: 700;
  font-size: 0.86rem;
  transition: transform 0.18s ease, opacity 0.18s ease, background 0.18s ease;
}

.btn:hover {
  transform: translateY(-1px);
}

.btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
  transform: none;
}

.btn-primary {
  background: #0f172a;
  color: #fff;
}

.btn-secondary {
  background: #e2e8f0;
  color: #0f172a;
}

.btn-ghost {
  background: #f8fafc;
  border: 1px solid #cbd5e1;
  color: #334155;
}

.btn-danger {
  background: #fee2e2;
  color: #b91c1c;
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

.toolbar {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 220px 220px;
  gap: 0.7rem;
}

.search-input,
.filter-select,
.modal input,
.modal select {
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 0.85rem;
  padding: 0.75rem 0.9rem;
  font-size: 0.92rem;
  background: #fff;
}

.search-input:focus,
.filter-select:focus,
.modal input:focus,
.modal select:focus {
  outline: none;
  border-color: #0ea5e9;
  box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.12);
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

.w-32 { width: 8rem; }
.w-20 { width: 5rem; margin-top: 0.55rem; }

@keyframes pulse {
  0%, 100% { opacity: 0.65; }
  50% { opacity: 1; }
}

.table-wrap {
  max-height: min(68vh, 760px);
  overflow-x: auto;
  overflow-y: auto;
  scrollbar-gutter: stable both-edges;
  scrollbar-width: thin;
  scrollbar-color: #94a3b8 #e2e8f0;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: white;
  box-shadow: 0 12px 28px rgba(15, 23, 42, 0.05);
}

.ads-table {
  width: 100%;
  min-width: 1100px;
  border-collapse: collapse;
}

.ads-table th,
.ads-table td {
  padding: 0.85rem 0.95rem;
  border-bottom: 1px solid #edf2f7;
  text-align: left;
  vertical-align: middle;
}

.ads-table th {
  position: sticky;
  top: 0;
  background: #f8fafc;
  color: #475569;
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  z-index: 1;
}

.ads-table tbody tr:hover {
  background: #f8fafc;
}

.type-pill,
.status-chip,
.status-toggle {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 999px;
  padding: 0.35rem 0.7rem;
  font-size: 0.75rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}

.type-pill.banner {
  background: #eff6ff;
  color: #1d4ed8;
}

.type-pill.product {
  background: #ecfdf5;
  color: #047857;
}

.title-cell,
.product-cell,
.price-cell,
.timing-cell {
  display: grid;
  gap: 0.15rem;
}

.title-cell strong,
.product-cell strong,
.price-cell strong,
.timing-cell span {
  color: #0f172a;
}

.title-cell span,
.product-cell span,
.price-cell span,
.timing-cell small {
  color: #64748b;
  font-size: 0.8rem;
}

.media-cell {
  min-width: 96px;
}

.thumb {
  width: 84px;
  height: 52px;
  object-fit: cover;
  border-radius: 0.7rem;
  border: 1px solid #e2e8f0;
  background: #f8fafc;
}

.empty-thumb {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #94a3b8;
  font-size: 0.72rem;
  font-weight: 700;
}

.row-actions {
  display: flex;
  gap: 0.5rem;
}

.status-toggle {
  border: 1px solid transparent;
  cursor: pointer;
}

.status-toggle.active {
  background: #dcfce7;
  color: #166534;
}

.status-toggle.inactive {
  background: #f1f5f9;
  color: #475569;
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
  max-width: 1040px;
  max-height: 92vh;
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

.form-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.08fr) minmax(300px, 0.92fr);
  gap: 1rem;
  align-items: start;
}

.form-stack {
  display: grid;
  gap: 0.95rem;
}

.form-section,
.preview-card,
.preview-note {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #f8fafc;
}

.form-section {
  padding: 0.95rem;
}

.form-section h4 {
  margin: 0 0 0.8rem;
  font-size: 0.92rem;
  font-weight: 900;
  color: #0f172a;
}

.form-section label {
  display: block;
  margin: 0.2rem 0 0.4rem;
  font-size: 0.8rem;
  font-weight: 800;
  color: #475569;
}

.field-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem;
}

.field-stack {
  display: grid;
  gap: 0.45rem;
}

.field-help {
  margin: 0.15rem 0 0;
  font-size: 0.78rem;
  color: #64748b;
}

.checkbox-row {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  margin-top: 0.65rem;
}

.checkbox-row input {
  width: 1rem;
  height: 1rem;
}

.preview-panel {
  display: grid;
  gap: 0.9rem;
}

.preview-card {
  overflow: hidden;
  position: sticky;
  top: 0.5rem;
}

.preview-image-wrap {
  aspect-ratio: 4 / 3;
  background: #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: center;
  border-bottom: 1px solid #e2e8f0;
  overflow: hidden;
}

.preview-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.preview-empty {
  color: #94a3b8;
  font-size: 0.85rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.preview-body {
  padding: 0.95rem;
}

.preview-badges {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-bottom: 0.7rem;
}

.status-chip.active {
  background: #dcfce7;
  color: #166534;
}

.status-chip.inactive {
  background: #f1f5f9;
  color: #475569;
}

.preview-body h4 {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 900;
  color: #0f172a;
}

.preview-body p {
  margin: 0.35rem 0 0;
  color: #64748b;
  font-size: 0.9rem;
  line-height: 1.55;
}

.preview-list {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.7rem;
  margin-top: 0.85rem;
}

.preview-list div {
  border: 1px solid #e2e8f0;
  border-radius: 0.85rem;
  background: #fff;
  padding: 0.75rem;
}

.preview-list span {
  display: block;
  font-size: 0.7rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #64748b;
}

.preview-list strong {
  display: block;
  margin-top: 0.25rem;
  color: #0f172a;
}

.preview-note {
  padding: 0.95rem;
  background: #ffffff;
}

.preview-note strong {
  display: block;
  color: #0f172a;
  margin-bottom: 0.25rem;
}

.preview-note p {
  margin: 0;
  color: #64748b;
  font-size: 0.9rem;
  line-height: 1.55;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.7rem;
  margin-top: 1rem;
  padding-top: 1rem;
  border-top: 1px solid #e2e8f0;
}

@media (max-width: 1024px) {
  .toolbar,
  .form-layout,
  .preview-list {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 900px) {
  .page-shell,
  .main-content {
    padding: 1rem;
  }

  .stats-grid,
  .field-grid {
    grid-template-columns: 1fr;
  }

  .hero-actions {
    width: 100%;
  }

  .hero-actions .btn {
    flex: 1 1 auto;
  }
}
</style>
