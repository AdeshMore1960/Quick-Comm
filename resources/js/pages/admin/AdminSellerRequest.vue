<template>
  <div class="admin-layout">
    <AdminSidebar />

    <div class="main-content">
      <AdminHeader title="Seller Product Requests" subtitle="Review, approve, or reject seller-submitted products." />

      <div class="page-shell">
        <section class="hero-card">
          <div>
            <p class="eyebrow">Moderation queue</p>
            <h2>Seller Requests</h2>
            <p class="hero-copy">Track incoming product submissions and open the full request before making a decision.</p>
          </div>

          <div class="hero-actions">
            <input v-model.trim="searchTerm" type="search" class="search-input" placeholder="Search product, seller, or description" />
            <select v-model="statusFilter" class="filter-select">
              <option value="all">All statuses</option>
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="rejected">Rejected</option>
            </select>
          </div>
        </section>

        <section class="stats-grid">
          <article class="stat-card">
            <span>Total</span>
            <strong>{{ requestStats.total }}</strong>
          </article>
          <article class="stat-card amber">
            <span>Pending</span>
            <strong>{{ requestStats.pending }}</strong>
          </article>
          <article class="stat-card emerald">
            <span>Approved</span>
            <strong>{{ requestStats.approved }}</strong>
          </article>
          <article class="stat-card rose">
            <span>Rejected</span>
            <strong>{{ requestStats.rejected }}</strong>
          </article>
        </section>

        <div v-if="error" class="alert error">{{ error }}</div>

        <div v-if="loading" class="loading-card">
          <div class="loading-line w-36"></div>
          <div class="loading-line w-24"></div>
          <div class="loading-block"></div>
        </div>

        <div v-else-if="filteredRequests.length" class="table-wrap">
          <table class="request-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Product</th>
                <th>Seller</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Status</th>
                <th>Created</th>
                <th></th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="(req, index) in filteredRequests" :key="req.id">
                <td>{{ index + 1 }}</td>
                <td>
                  <div class="product-cell">
                    <strong>{{ req.name }}</strong>
                    <p class="muted">{{ req.description || 'No description provided.' }}</p>
                    <small v-if="req.product_id" class="linked">Linked Product ID: {{ req.product_id }}</small>
                  </div>
                </td>
                <td>
                  <div class="seller-cell">
                    <strong>{{ req.seller?.name || `Seller #${req.seller_id}` }}</strong>
                    <span>{{ req.seller?.email || 'Email unavailable' }}</span>
                  </div>
                </td>
                <td>₹{{ formatPrice(req.price) }}</td>
                <td>{{ req.stock }}</td>
                <td><span class="badge" :class="statusClass(req.status)">{{ formatStatus(req.status) }}</span></td>
                <td>{{ formatDate(req.created_at) }}</td>
                <td><button class="btn btn-view" @click="openModal(req)">Review</button></td>
              </tr>
            </tbody>
          </table>
        </div>

        <section v-else class="empty-state">
          <h3>No seller requests found</h3>
          <p>Try clearing the filters or wait for a new submission.</p>
        </section>
      </div>

      <div v-if="showModal" class="overlay" @click.self="closeModal">
        <div class="modal">
          <header class="modal-header">
            <div>
              <p class="eyebrow">Review request</p>
              <h3>{{ selected.name || 'Product request' }}</h3>
            </div>
            <button class="close-btn" @click="closeModal">✕</button>
          </header>

          <div class="modal-body" v-if="selected.id">
            <div class="preview-wrap">
              <img
                v-if="selectedRequestImages.length"
                :src="imageUrl(selectedRequestImages[selectedImageIndex])"
                @error="$event.target.style.display='none'"
                class="preview-img"
                alt="Seller request image"
              />
              <div v-else class="preview-img-empty">No image provided</div>

              <template v-if="selectedRequestImages.length > 1">
                <button type="button" class="preview-nav prev" @click="prevSelectedImage" aria-label="Previous image">&#8249;</button>
                <button type="button" class="preview-nav next" @click="nextSelectedImage" aria-label="Next image">&#8250;</button>
                <div class="preview-index">{{ selectedImageIndex + 1 }} / {{ selectedRequestImages.length }}</div>
              </template>
            </div>

            <div class="detail-grid">
              <div class="detail-card">
                <span>Seller</span>
                <strong>{{ selected.seller?.name || `Seller #${selected.seller_id}` }}</strong>
              </div>
              <div class="detail-card">
                <span>Status</span>
                <strong>{{ formatStatus(selected.status) }}</strong>
              </div>
              <div class="detail-card">
                <span>Price</span>
                <strong>₹{{ formatPrice(selected.price) }}</strong>
              </div>
              <div class="detail-card">
                <span>Stock</span>
                <strong>{{ selected.stock }}</strong>
              </div>
            </div>

            <div class="info-block">
              <span>Description</span>
              <p>{{ selected.description || 'No description provided.' }}</p>
            </div>

            <div class="info-block">
              <span>Linked Product</span>
              <p>{{ selected.product_id ? `Product ID ${selected.product_id}` : 'No linked product yet' }}</p>
            </div>

            <div class="info-block">
              <span>Specifications</span>
              <ul v-if="normalizedSpecs(selected.specifications).length" class="spec-list">
                <li v-for="(spec, index) in normalizedSpecs(selected.specifications)" :key="index">
                  <strong>{{ spec.key }}:</strong> {{ spec.value }}
                </li>
              </ul>
              <p v-else class="muted">No specifications provided.</p>
            </div>

            <div class="info-block" v-if="selected.status !== 'approved'">
              <span>Override Category <small class="muted">(optional — uses seller's choice by default)</small></span>
              <div class="category-override-grid">
                <select v-model.number="overrideCategoryId" @change="onOverrideCategoryChange">
                  <option :value="null">Keep seller's category</option>
                  <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                </select>
                <select v-model.number="overrideSubcategoryId" :disabled="!overrideCategoryId">
                  <option :value="null">Keep seller's subcategory</option>
                  <option v-for="sub in overrideSubcategories" :key="sub.id" :value="sub.id">{{ sub.name }}</option>
                </select>
              </div>
            </div>

            <div class="info-block">
              <span>Admin Comment</span>
              <textarea v-model.trim="adminComment" placeholder="Add a review note for the seller"></textarea>
            </div>

            <div class="actions">
              <button
                class="btn btn-success"
                :disabled="actionLoading || selected.status === 'approved'"
                @click="updateStatus('approved')"
              >
                {{ selected.product_id ? 'Update Product' : 'Approve & Create Product' }}
              </button>

              <button
                class="btn btn-danger"
                :disabled="actionLoading || selected.status === 'rejected'"
                @click="updateStatus('rejected')"
              >
                Reject
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import AdminSidebar from '@/components/AdminSidebar.vue'
import AdminHeader from '@/components/AdminHeader.vue'
import api from '@/axios'

export default {
  name: 'AdminSellerProductRequests',
  components: { AdminSidebar, AdminHeader },
  data() {
    return {
      requests: [],
      categories: [],
      loading: false,
      actionLoading: false,
      showModal: false,
      selected: {},
      selectedImageIndex: 0,
      adminComment: '',
      overrideCategoryId: null,
      overrideSubcategoryId: null,
      error: '',
      searchTerm: '',
      statusFilter: 'all'
    }
  },
  computed: {
    overrideSubcategories() {
      if (!this.overrideCategoryId) return []
      const cat = this.categories.find((c) => c.id === this.overrideCategoryId)
      return cat?.subcategories || []
    },
    filteredRequests() {
      const search = String(this.searchTerm || '').toLowerCase().trim()
      const statusFilter = String(this.statusFilter || 'all').toLowerCase()

      return this.requests.filter((req) => {
        const status = String(req.status || '').toLowerCase()
        const matchesStatus = statusFilter === 'all' || status === statusFilter

        if (!matchesStatus) return false
        if (!search) return true

        const haystack = [req.name, req.description, req.seller?.name, req.seller?.email, req.product_id]
          .filter(Boolean)
          .join(' ')
          .toLowerCase()

        return haystack.includes(search)
      })
    },
    requestStats() {
      const list = Array.isArray(this.requests) ? this.requests : []
      return {
        total: list.length,
        pending: list.filter((item) => String(item.status || '').toLowerCase() === 'pending').length,
        approved: list.filter((item) => String(item.status || '').toLowerCase() === 'approved').length,
        rejected: list.filter((item) => String(item.status || '').toLowerCase() === 'rejected').length
      }
    },
    selectedRequestImages() {
      return this.getRequestImages(this.selected)
    }
  },
  mounted() {
    this.fetchRequests()
    this.fetchCategories()
  },
  methods: {
    async fetchRequests() {
      this.loading = true
      this.error = ''
      try {
        const res = await api.get('/admin/product-requests')
        const payload = res?.data
        this.requests = Array.isArray(payload) ? payload : Array.isArray(payload?.data) ? payload.data : []
      } catch (e) {
        console.error('Failed to load product requests', e)
        this.error = e?.response?.data?.message || 'Failed to load product requests.'
      } finally {
        this.loading = false
      }
    },
    async fetchCategories() {
      try {
        const res = await api.get('/admin/taxonomy/categories')
        this.categories = Array.isArray(res?.data) ? res.data : []
      } catch (e) {
        console.error('Failed to load categories', e)
      }
    },
    openModal(req) {
      this.selected = { ...req }
      this.selectedImageIndex = 0
      this.adminComment = req.admin_comment || ''
      this.overrideCategoryId = null
      this.overrideSubcategoryId = null
      this.showModal = true
    },
    closeModal() {
      this.showModal = false
      this.selected = {}
      this.selectedImageIndex = 0
      this.adminComment = ''
      this.overrideCategoryId = null
      this.overrideSubcategoryId = null
    },
    onOverrideCategoryChange() {
      this.overrideSubcategoryId = null
    },
    async updateStatus(status) {
      if (!confirm(`Are you sure you want to ${status} this request?`)) return

      this.actionLoading = true
      this.error = ''
      try {
        const payload = { status, admin_comment: this.adminComment }
        if (status === 'approved' && this.overrideCategoryId) {
          payload.category_id = this.overrideCategoryId
          if (this.overrideSubcategoryId) payload.subcategory_id = this.overrideSubcategoryId
        }
        await api.put(`/admin/product-requests/${this.selected.id}/status`, payload)

        this.closeModal()
        await this.fetchRequests()
      } catch (e) {
        console.error('Failed to update request status', e)
        this.error = e?.response?.data?.message || 'Something went wrong while updating the request.'
      } finally {
        this.actionLoading = false
      }
    },
    imageUrl(path) {
      if (!path) return ''
      return path.startsWith('http') ? path : `${import.meta.env.VITE_API_URL.replace('/api', '')}/storage/${path}`
    },
    extractImageList(source) {
      if (!source) return []

      if (Array.isArray(source)) {
        return source
          .map((item) => String(item || '').trim())
          .filter(Boolean)
      }

      if (typeof source === 'object') {
        const nested = source.url || source.path || source.src || ''
        return nested ? [String(nested).trim()].filter(Boolean) : []
      }

      if (typeof source === 'string') {
        const text = source.trim()
        if (!text) return []

        if (text.startsWith('[') && text.endsWith(']')) {
          try {
            const parsed = JSON.parse(text)
            return Array.isArray(parsed)
              ? parsed.map((item) => String(item || '').trim()).filter(Boolean)
              : []
          } catch {
            // Fall back to split parsing.
          }
        }

        if (text.includes(',')) {
          return text.split(',').map((item) => item.trim()).filter(Boolean)
        }

        return [text]
      }

      return []
    },
    imageIdentity(value) {
      const raw = String(value || '').trim()
      if (!raw) return ''

      let normalized = raw
      if (/^https?:\/\//i.test(normalized)) {
        try {
          const parsed = new URL(normalized)
          normalized = `${parsed.pathname}${parsed.search}`
        } catch {
          normalized = normalized.replace(/^https?:\/\/[^/]+/i, '')
        }
      }

      return normalized
        .replace(/^\/?storage\//i, '')
        .replace(/^\//, '')
        .toLowerCase()
    },
    galleryFromSpecifications(specs) {
      if (!specs) return []

      if (typeof specs === 'string') {
        try {
          return this.galleryFromSpecifications(JSON.parse(specs))
        } catch {
          return []
        }
      }

      if (Array.isArray(specs)) {
        const galleryRow = specs.find((item) => {
          if (!item || typeof item !== 'object') return false
          const key = String(item.key || '').toLowerCase()
          return ['gallery_images', '__gallery_images'].includes(key)
        })
        return galleryRow ? this.extractImageList(galleryRow.value) : []
      }

      if (typeof specs === 'object') {
        return this.extractImageList(specs.gallery_images || specs.__gallery_images)
      }

      return []
    },
    getRequestImages(request) {
      const galleryList = this.extractImageList(request?.gallery)
      const sourceList = galleryList.length
        ? galleryList
        : [
            ...this.extractImageList(request?.image),
            ...this.galleryFromSpecifications(request?.specifications),
          ]

      const unique = []
      const seen = new Set()

      sourceList.forEach((item) => {
        const key = this.imageIdentity(item)
        if (!key || seen.has(key)) return
        seen.add(key)
        unique.push(item)
      })

      return unique
    },
    prevSelectedImage() {
      const total = this.selectedRequestImages.length
      if (total <= 1) return
      this.selectedImageIndex = (this.selectedImageIndex - 1 + total) % total
    },
    nextSelectedImage() {
      const total = this.selectedRequestImages.length
      if (total <= 1) return
      this.selectedImageIndex = (this.selectedImageIndex + 1) % total
    },
    normalizedSpecs(specs) {
      if (!specs) return []

      if (Array.isArray(specs)) {
        return specs
          .map((spec) => {
            if (spec && typeof spec === 'object') {
              return {
                key: String(spec.key || 'Spec').trim(),
                value: String(spec.value ?? '').trim()
              }
            }

            return { key: 'Spec', value: String(spec).trim() }
          })
          .filter((spec) => !['gallery_images', 'images', 'thumbnails', 'gallery', '__gallery_images'].includes(String(spec.key || '').toLowerCase()))
          .filter((spec) => spec.key || spec.value)
      }

      if (typeof specs === 'object') {
        return Object.entries(specs)
          .filter(([key]) => !['gallery_images', 'images', 'thumbnails', 'gallery', '__gallery_images'].includes(String(key).toLowerCase()))
          .map(([key, value]) => ({
            key,
            value: Array.isArray(value) ? value.join(', ') : String(value ?? '').trim()
          }))
      }

      if (typeof specs === 'string') {
        try {
          return this.normalizedSpecs(JSON.parse(specs))
        } catch {
          return []
        }
      }

      return []
    },
    formatDate(date) {
      if (!date) return '—'
      const parsed = new Date(date)
      if (Number.isNaN(parsed.getTime())) return '—'
      return parsed.toLocaleDateString('en-IN', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
      })
    },
    formatPrice(value) {
      return (Number(value) || 0).toLocaleString('en-IN')
    },
    formatStatus(status) {
      const value = String(status || 'pending').trim().toLowerCase()
      return value ? value.charAt(0).toUpperCase() + value.slice(1) : 'Pending'
    },
    statusClass(status) {
      const value = String(status || '').toLowerCase()
      if (value === 'approved') return 'approved'
      if (value === 'rejected') return 'rejected'
      return 'pending'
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
.filter-select,
.modal textarea {
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 0.85rem;
  padding: 0.75rem 0.9rem;
  font-size: 0.92rem;
  background: #fff;
}

.search-input:focus,
.filter-select:focus,
.modal textarea:focus {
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

.stat-card.rose strong {
  color: #be123c;
}

.alert.error {
  border: 1px solid #fecaca;
  background: #fff1f2;
  color: #be123c;
  border-radius: 0.9rem;
  padding: 0.8rem 1rem;
  font-size: 0.92rem;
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

.w-36 { width: 9rem; }
.w-24 { width: 6rem; margin-top: 0.55rem; }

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

.request-table {
  width: 100%;
  min-width: 1000px;
  border-collapse: collapse;
}

.request-table th,
.request-table td {
  padding: 0.85rem 0.95rem;
  border-bottom: 1px solid #edf2f7;
  text-align: left;
  vertical-align: top;
}

.request-table th {
  position: sticky;
  top: 0;
  background: #f8fafc;
  color: #475569;
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  z-index: 1;
}

.request-table tbody tr:hover {
  background: #f8fafc;
}

.product-cell,
.seller-cell {
  display: grid;
  gap: 0.2rem;
}

.product-cell strong,
.seller-cell strong {
  color: #0f172a;
}

.muted,
.seller-cell span,
.linked {
  color: #64748b;
  font-size: 0.82rem;
}

.linked {
  display: block;
}

.badge {
  display: inline-flex;
  align-items: center;
  padding: 0.35rem 0.7rem;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}

.badge.pending {
  background: #fff3cd;
  color: #856404;
}

.badge.approved {
  background: #dcfce7;
  color: #166534;
}

.badge.rejected {
  background: #fee2e2;
  color: #991b1b;
}

.btn {
  border: none;
  border-radius: 0.75rem;
  padding: 0.58rem 0.9rem;
  cursor: pointer;
  font-weight: 700;
  font-size: 0.85rem;
  transition: transform 0.18s ease, opacity 0.18s ease;
}

.btn:hover {
  transform: translateY(-1px);
}

.btn-view {
  background: #0f172a;
  color: #fff;
}

.empty-state {
  border: 1px dashed #cbd5e1;
  border-radius: 1rem;
  background: rgba(255, 255, 255, 0.8);
  padding: 2rem 1rem;
  text-align: center;
}

.empty-state h3,
.modal-header h3 {
  margin: 0;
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
  max-width: 780px;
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
  padding: 1rem 1.1rem 1.15rem;
}

.preview-wrap {
  position: relative;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #f8fafc;
  margin-bottom: 0.9rem;
  padding: 0.35rem;
}

.preview-img {
  width: 100%;
  height: clamp(220px, 36vh, 340px);
  object-fit: contain;
  border-radius: 1rem;
  border: 1px solid #dbeafe;
  background: #fff;
  display: block;
}

.preview-img-empty {
  width: 100%;
  min-height: clamp(220px, 36vh, 340px);
  border-radius: 1rem;
  border: 1px solid #e2e8f0;
  background: linear-gradient(180deg, #f8fafc, #f1f5f9);
  display: grid;
  place-items: center;
  color: #94a3b8;
  font-weight: 600;
}

.preview-nav {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  width: 2rem;
  height: 2rem;
  border: 1px solid rgba(203, 213, 225, 0.9);
  border-radius: 999px;
  background: rgba(15, 23, 42, 0.72);
  color: #fff;
  font-size: 1.3rem;
  line-height: 1;
  display: grid;
  place-items: center;
  cursor: pointer;
}

.preview-nav.prev {
  left: 0.6rem;
}

.preview-nav.next {
  right: 0.6rem;
}

.preview-nav:hover {
  background: rgba(15, 23, 42, 0.9);
}

.preview-index {
  position: absolute;
  right: 1rem;
  bottom: 0.95rem;
  padding: 0.2rem 0.5rem;
  border-radius: 999px;
  background: rgba(15, 23, 42, 0.72);
  color: #f8fafc;
  font-size: 0.72rem;
  font-weight: 700;
}

.detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem;
}

.detail-card,
.info-block {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #f8fafc;
  padding: 0.9rem;
}

.detail-card span,
.info-block span {
  display: block;
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #64748b;
}

.detail-card strong,
.info-block p {
  display: block;
  margin-top: 0.3rem;
  color: #0f172a;
}

.info-block {
  margin-top: 0.8rem;
}

.category-override-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.5rem;
  margin-top: 0.4rem;
}

.category-override-grid select {
  padding: 0.4rem 0.6rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 0.88rem;
  color: #0f172a;
  background: #fff;
}

.category-override-grid select:disabled {
  background: #f1f5f9;
  color: #94a3b8;
}

.spec-list {
  list-style: none;
  padding: 0;
  margin: 0.45rem 0 0;
  display: grid;
  gap: 0.35rem;
}

.spec-list li {
  color: #0f172a;
  font-size: 0.9rem;
}

.modal textarea {
  min-height: 90px;
  margin-top: 0.5rem;
  resize: vertical;
}

.actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.7rem;
  margin-top: 1rem;
}

.btn-success {
  background: #16a34a;
  color: #fff;
}

.btn-danger {
  background: #dc2626;
  color: #fff;
}

.btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
  transform: none;
}

@media (max-width: 900px) {
  .page-shell,
  .main-content {
    padding: 1rem;
  }

  .stats-grid,
  .detail-grid {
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
