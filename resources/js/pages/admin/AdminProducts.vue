<!-- AdminProducts.vue -->
<template>
  <div class="admin-layout">
    <AdminSidebar />
    <div class="main-content">
      <AdminHeader title="Manage Products" subtitle="Create, update, and organize your product catalog." />

      <div class="page-body">
        <div v-if="error" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
          {{ error }}
        </div>

        <div class="toolbar">
          <button class="btn btn-primary" @click="openForm()">+ Add New Product</button>
          <button class="btn btn-ghost" :disabled="loading" @click="fetchProducts">
            {{ loading ? 'Refreshing...' : 'Refresh' }}
          </button>
        </div>

        <div class="table-wrap">
          <table class="product-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Image</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Rating</th>
                <th>Category</th>
                <th>Subcategory</th>
                <th>Specifications</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody v-if="!loading && products.length">
              <tr v-for="product in products" :key="product.id">
                <td>{{ product.id }}</td>
                <td class="font-medium text-slate-800">{{ product.name }}</td>
                <td>
                  <img v-if="product.image" :src="product.image" alt="Product" class="product-image" />
                </td>
                <td>₹{{ formatPrice(product.price) }}</td>
                <td>{{ product.stock }}</td>
                <td>{{ Number(product.rating || 0).toFixed(1) }}</td>
                <td>{{ getCategoryName(product.categoryId) }}</td>
                <td>{{ getSubcategoryName(product.categoryId, product.subcategoryId) }}</td>
                <td class="spec-col">
                  <div v-if="product.specifications" class="spec-grid">
                    <span v-for="([key, val], idx) in getDisplaySpecs(product.specifications)" :key="`${product.id}-${key}`" class="spec-chip">
                      {{ key }}: {{ val }}
                    </span>
                    <span
                      v-if="getDisplaySpecs(product.specifications).length === 0"
                      class="spec-chip"
                    >
                      No display specs
                    </span>
                  </div>
                </td>
                <td>
                  <div class="action-group">
                    <button class="btn btn-edit" @click="openForm(product)">Edit</button>
                    <button class="btn btn-delete" @click="deleteProduct(product.id)">Delete</button>
                  </div>
                </td>
              </tr>
            </tbody>

            <tbody v-else-if="loading">
              <tr>
                <td colspan="10" class="state-cell">Loading products...</td>
              </tr>
            </tbody>

            <tbody v-else>
              <tr>
                <td colspan="10" class="state-cell">No products found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="overlay" v-if="showForm" @click.self="closeForm">
        <div class="form-modal">
          <div class="modal-header">
            <div>
              <h3>{{ form.id ? 'Edit Product' : 'Add Product' }}</h3>
              <p class="modal-subtitle">Fill the core details first, then add category-specific specifications.</p>
            </div>
            <button class="close-btn" @click="closeForm">&times;</button>
          </div>

          <form @submit.prevent="submitForm" class="form-content">
            <div class="form-grid">
              <div class="form-stack">
                <section class="spec-section">
                  <h4>Basic Details</h4>
                  <div class="field-stack">
                    <input type="text" v-model.trim="form.name" placeholder="Product Name" required />
                    <textarea v-model.trim="form.description" placeholder="Product description" rows="4"></textarea>
                  </div>
                </section>

                <section class="spec-section">
                  <h4>Media</h4>
                  <div class="spec-header">
                    <div>
                      <p class="field-help">Add up to 10 image URLs. The first URL is used as the main image.</p>
                    </div>
                    <button
                      type="button"
                      class="btn btn-ghost btn-small"
                      @click="addImageUrl"
                      :disabled="form.image_urls.length >= 10"
                    >
                      + Add Image URL
                    </button>
                  </div>
                  <div class="spec-list">
                    <div v-for="(imageUrl, idx) in form.image_urls" :key="`admin-image-${idx}`" class="image-row-editor">
                      <input
                        type="url"
                        v-model.trim="form.image_urls[idx]"
                        placeholder="https://example.com/image.jpg"
                        required
                      />
                      <button
                        type="button"
                        class="btn btn-delete btn-icon"
                        @click="removeImageUrl(idx)"
                        :disabled="form.image_urls.length <= 1"
                        title="Remove image URL"
                      >
                        ×
                      </button>
                    </div>
                  </div>
                </section>

                <section class="spec-section">
                  <h4>Pricing & Inventory</h4>
                  <div class="field-grid compact-grid">
                    <input type="number" v-model.number="form.price" placeholder="Price" required min="0" />
                    <input type="number" v-model.number="form.stock" placeholder="Stock" required min="0" />
                    <div class="rating-readonly-wrap">
                      <input type="number" step="0.1" min="0" max="5" :value="Number(form.rating || 0).toFixed(1)" readonly title="Rating is automatically computed from user reviews" style="background:#f8fafc;cursor:default;" />
                      <span class="rating-badge">Auto (user reviews)</span>
                    </div>
                  </div>
                </section>

                <section class="spec-section">
                  <h4>Category</h4>
                  <div class="field-grid compact-grid">
                    <select v-model.number="form.categoryId" @change="onCategoryChange" required>
                      <option value="" disabled>Select Category</option>
                      <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                        {{ cat.name }}
                      </option>
                    </select>

                    <select v-model.number="form.subcategoryId" @change="onSubcategoryChange" required>
                      <option value="" disabled>Select Subcategory</option>
                      <option v-for="sub in selectedCategory?.subcategories || []" :key="sub.id" :value="sub.id">
                        {{ sub.name }}
                      </option>
                    </select>
                  </div>
                </section>
              </div>

              <aside class="preview-panel">
                <div class="preview-card">
                  <div class="preview-image-wrap">
                    <img
                      v-if="currentPreviewImage"
                      :src="currentPreviewImage"
                      alt="Product preview"
                      class="preview-image"
                    />
                    <div v-else class="preview-empty">Image preview</div>

                    <template v-if="galleryPreview.length > 1">
                      <button type="button" class="preview-nav prev" @click="prevPreviewImage" aria-label="Previous image">&#8249;</button>
                      <button type="button" class="preview-nav next" @click="nextPreviewImage" aria-label="Next image">&#8250;</button>
                      <div class="preview-index">{{ selectedPreviewIndex + 1 }} / {{ galleryPreview.length }}</div>
                    </template>
                  </div>

                  <div class="preview-meta">
                    <p class="preview-label">Live Preview</p>
                    <h4 class="preview-title">{{ form.name || 'Product Name' }}</h4>
                    <p class="preview-text">{{ form.description || 'Product description will appear here.' }}</p>

                    <div class="preview-row">
                      <span>Price</span>
                      <strong>₹{{ formatPrice(form.price) }}</strong>
                    </div>
                    <div class="preview-row">
                      <span>Stock</span>
                      <strong>{{ form.stock || 0 }}</strong>
                    </div>
                    <div class="preview-row">
                      <span>Rating</span>
                      <strong>{{ Number(form.rating || 0).toFixed(1) }}/5</strong>
                    </div>
                    <div class="preview-row">
                      <span>Category</span>
                      <strong>{{ selectedCategory?.name || 'Not selected' }}</strong>
                    </div>
                    <div class="preview-row">
                      <span>Subcategory</span>
                      <strong>{{ selectedSubcategory?.name || 'Not selected' }}</strong>
                    </div>
                  </div>
                </div>
              </aside>
            </div>

            <section v-if="selectedSubcategory" class="spec-section spec-fields">
              <div class="spec-header">
                <div>
                  <h4>Specifications</h4>
                  <p class="field-help">Rename any spec, remove it, or add more rows for the product.</p>
                </div>
                <button type="button" class="btn btn-ghost btn-small" @click="addSpecRow">+ Add Spec</button>
              </div>

              <div class="spec-list">
                <div v-for="(spec, index) in form.specRows" :key="`${index}-${spec.key}`" class="spec-row-editor">
                  <input
                    type="text"
                    v-model.trim="spec.key"
                    placeholder="Specification name"
                    class="spec-name-input"
                  />
                  <input
                    type="text"
                    v-model.trim="spec.value"
                    :placeholder="spec.key || 'Specification value'"
                    class="spec-value-input"
                  />
                  <button
                    v-if="form.specRows.length > 1"
                    type="button"
                    class="btn btn-delete btn-icon"
                    @click="removeSpecRow(index)"
                    title="Remove specification"
                  >
                    ×
                  </button>
                </div>
              </div>
            </section>

            <div class="form-actions">
              <button type="button" class="btn btn-secondary" :disabled="saving" @click="closeForm">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">
                {{ saving ? (form.id ? 'Updating...' : 'Adding...') : (form.id ? 'Update Product' : 'Add Product') }}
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
import api from "../../axios";

export default {
  name: 'AdminProducts',
  components: { AdminSidebar, AdminHeader },
  data() {
    return {
      products: [],
      showForm: false,
      loading: true,
      saving: false,
      error: '',
      selectedPreviewIndex: 0,
      categories: [],
      form: {
        id: null,
        name: '',
        image: '',
        image_urls: [''],
        description: '',
        price: '',
        stock: '',
        categoryId: '',
        subcategoryId: '',
        specifications: {},
        specRows: [],
        rating: ''
      }
    }
  },
  computed: {
    selectedCategory() {
      return this.categories.find(cat => cat.id === this.form.categoryId) || null
    },
    selectedSubcategory() {
      return this.selectedCategory?.subcategories.find(sub => sub.id === this.form.subcategoryId) || null
    },
    galleryPreview() {
      const urls = Array.isArray(this.form.image_urls)
        ? this.form.image_urls.map((item) => String(item || '').trim()).filter(Boolean)
        : []
      return urls.length ? urls : (this.form.image ? [this.form.image] : [])
    },
    currentPreviewImage() {
      if (!this.galleryPreview.length) return ''
      return this.galleryPreview[this.selectedPreviewIndex] || this.galleryPreview[0]
    }
  },
  watch: {
    galleryPreview(newList) {
      if (!Array.isArray(newList) || !newList.length) {
        this.selectedPreviewIndex = 0
        this.form.image = ''
        return
      }

      if (this.selectedPreviewIndex >= newList.length) {
        this.selectedPreviewIndex = 0
      }

      this.form.image = newList[0]
    }
  },
  mounted() {
    this.fetchTaxonomy()
    this.fetchProducts()
  },
  methods: {
    async fetchTaxonomy() {
      try {
        const res = await api.get('/taxonomies/categories')
        this.categories = Array.isArray(res.data) ? res.data : []
      } catch (err) {
        console.error('Failed to load taxonomy:', err)
        this.categories = []
      }
    },
    async fetchProducts() {
      this.loading = true
      this.error = ''
      try {
        const res = await api.get("/admin/products", {
          headers: this.getAuthHeaders(),
        });
        const data = res?.data;
        const rows = Array.isArray(data) ? data : Array.isArray(data?.data) ? data.data : []

        // Map API snake_case -> camelCase and normalize specifications payload.
        // IMPORTANT: extract gallery from raw specs BEFORE normalization strips gallery keys.
        this.products = rows.map(p => ({
          ...p,
          categoryId: p.category_id,
          subcategoryId: p.subcategory_id,
          _rawGallery: this.extractRawGallery(p.specifications, p.gallery, p.image),
          specifications: this.normalizeSpecifications(p.specifications)
        }))
      } catch (err) {
        console.error(err)
        this.error = err?.response?.data?.message || 'Unable to load products.'
      } finally {
        this.loading = false
      }
    },
    openForm(product = null) {
      if (product) {
        const galleryImages = this.normalizeGalleryImages(product)
        const categoryId = Number(product.categoryId) || Number(product.category_id) || ''
        const subcategoryId = Number(product.subcategoryId) || Number(product.subcategory_id) || ''
        const specRows = this.buildSpecRows(
          this.getSelectedSpecKeys(categoryId, subcategoryId),
          this.normalizeSpecifications(product.specifications)
        )
        this.form = {
          id: product.id,
          name: product.name,
          image: galleryImages[0] || product.image,
          image_urls: (() => {
            const list = galleryImages.length
              ? galleryImages
              : [String(product.image || '').trim()].filter(Boolean)
            return list.length ? list : ['']
          })(),
          description: product.description || '',
          price: product.price,
          stock: product.stock,
          categoryId,
          subcategoryId,
          specifications: this.normalizeSpecifications(product.specifications),
          specRows,
          rating: product.rating ?? ''
        }
      } else {
        this.form = {
          id: null,
          name: '',
          image: '',
          image_urls: [''],
          description: '',
          price: '',
          stock: '',
          categoryId: '',
          subcategoryId: '',
          specifications: {},
          specRows: [],
          rating: ''
        }
      }
      this.selectedPreviewIndex = 0
      this.showForm = true
    },
    closeForm() {
      this.showForm = false
    },
    async submitForm() {
      this.saving = true
      try {
        const galleryImages = (this.form.image_urls || [])
          .map((item) => String(item || '').trim())
          .filter(Boolean)
          .slice(0, 10)
        const mainImage = galleryImages[0] || this.form.image

        if (!mainImage) {
          this.error = 'Please add at least one valid image URL.'
          this.saving = false
          return
        }

        const specifications = this.syncSpecificationsObject()
        const url = this.form.id
          ? `/admin/products/${this.form.id}`
          : "/admin/products";
        const payload = {
          name: this.form.name,
          image: mainImage,
          description: this.form.description,
          price: this.form.price,
          stock: this.form.stock,
          rating: this.form.rating === '' ? 0 : this.form.rating,
          specifications: {
            ...specifications,
            gallery_images: galleryImages.length ? galleryImages : [mainImage].filter(Boolean),
          },
          category_id: this.form.categoryId,
          subcategory_id: this.form.subcategoryId,
        };
        this.error = ''
        this.form.id
          ? await api.put(url, payload, { headers: this.getAuthHeaders() })
          : await api.post(url, payload, { headers: this.getAuthHeaders() });

        await this.fetchProducts()
        this.closeForm()
      } catch (err) {
        console.error('Submit error:', err)
        this.error = err?.response?.data?.message || err.message || 'Failed to save product.'
      } finally {
        this.saving = false
      }
    },
    async deleteProduct(id) {
      if (!confirm('Are you sure you want to delete this product?')) return

      try {
        await api.delete(`/admin/products/${id}`, {
          headers: this.getAuthHeaders(),
        });

        await this.fetchProducts()
      } catch (err) {
        console.error(err)
        this.error = err?.response?.data?.message || 'Failed to delete product.'
      }
    },
    getAuthHeaders() {
      const token = localStorage.getItem('token')
      return { Authorization: `Bearer ${token}` }
    },
    onCategoryChange() {
      this.form.subcategoryId = ''
      this.form.specifications = {}
      this.form.specRows = []
    },
    onSubcategoryChange() {
      if (this.selectedSubcategory) {
        this.form.specRows = this.buildSpecRows(this.selectedSubcategory.specifications, {})
        this.syncSpecificationsObject()
      }
    },
    getCategoryName(categoryId) {
      const category = this.categories.find(cat => cat.id === categoryId)
      return category ? category.name : '-'
    },
    getSubcategoryName(categoryId, subcategoryId) {
      const category = this.categories.find(cat => cat.id === categoryId)
      const sub = category?.subcategories.find(s => s.id === subcategoryId)
      return sub ? sub.name : '-'
    },
    formatPrice(v) {
      return (Number(v) || 0).toLocaleString('en-IN')
    },
    // Extract gallery images from raw (un-normalized) specifications or backend-appended gallery.
    // Must be called BEFORE normalizeSpecifications strips the gallery keys.
    extractRawGallery(rawSpecs, backendGallery, primaryImage) {
      const primary = String(primaryImage || '').trim()

      const resolve = (list) => {
        const items = (Array.isArray(list) ? list : []).map((v) => String(v || '').trim()).filter(Boolean)
        const merged = primary ? [primary, ...items] : items
        return Array.from(new Set(merged))
      }

      // Array-format specs: [{key:'__gallery_images', value:'["url"]'}, ...]
      if (Array.isArray(rawSpecs)) {
        const galleryItem = rawSpecs.find((item) =>
          ['gallery_images', '__gallery_images'].includes(String(item?.key || '').toLowerCase())
        )
        if (galleryItem?.value) {
          try {
            const parsed = typeof galleryItem.value === 'string'
              ? JSON.parse(galleryItem.value)
              : galleryItem.value
            if (Array.isArray(parsed) && parsed.length) return resolve(parsed)
          } catch {}
        }
      }

      // Object-format specs: {gallery_images: [...], ...}
      if (rawSpecs && typeof rawSpecs === 'object' && !Array.isArray(rawSpecs)) {
        const gallery = rawSpecs.gallery_images || rawSpecs.__gallery_images || []
        if (Array.isArray(gallery) && gallery.length) return resolve(gallery)
        if (typeof gallery === 'string') {
          try {
            const parsed = JSON.parse(gallery)
            if (Array.isArray(parsed) && parsed.length) return resolve(parsed)
          } catch {}
        }
      }

      // Fallback to backend-appended gallery attribute
      if (Array.isArray(backendGallery) && backendGallery.length) return resolve(backendGallery)

      return primary ? [primary] : []
    },
    normalizeGalleryImages(product) {
      // Prefer pre-extracted raw gallery (set in fetchProducts before normalization stripped keys).
      if (Array.isArray(product?._rawGallery) && product._rawGallery.length) {
        return product._rawGallery
      }
      // Fallback: re-extract from whatever data is still available
      return this.extractRawGallery(
        product?.specifications,
        product?.gallery || product?.images,
        product?.image
      )
    },
    addImageUrl() {
      if (!Array.isArray(this.form.image_urls)) {
        this.form.image_urls = ['']
      }
      if (this.form.image_urls.length >= 10) return
      this.form.image_urls.push('')
    },
    removeImageUrl(index) {
      if (!Array.isArray(this.form.image_urls)) {
        this.form.image_urls = ['']
        return
      }
      if (this.form.image_urls.length <= 1) return
      this.form.image_urls.splice(index, 1)
    },
    prevPreviewImage() {
      const total = this.galleryPreview.length
      if (total <= 1) return
      this.selectedPreviewIndex = (this.selectedPreviewIndex - 1 + total) % total
    },
    nextPreviewImage() {
      const total = this.galleryPreview.length
      if (total <= 1) return
      this.selectedPreviewIndex = (this.selectedPreviewIndex + 1) % total
    },
    getSelectedSpecKeys(categoryId, subcategoryId) {
      const category = this.categories.find(cat => Number(cat.id) === Number(categoryId))
      const sub = category?.subcategories.find(item => Number(item.id) === Number(subcategoryId))
      return sub?.specifications || []
    },
    buildSpecRows(specKeys = [], existingSpecs = {}) {
      const existing = existingSpecs && typeof existingSpecs === 'object' ? existingSpecs : {}
      const hiddenKeys = new Set(['gallery_images', '__gallery_images', 'images', 'thumbnails', 'gallery'])

      const rows = specKeys.map((spec) => ({
        key: spec,
        value: existing?.[spec] ?? ''
      }))

      const knownKeys = new Set(specKeys.map((item) => String(item || '').trim().toLowerCase()))
      Object.entries(existing).forEach(([key, value]) => {
        const normalizedKey = String(key || '').trim()
        if (!normalizedKey) return
        if (hiddenKeys.has(normalizedKey.toLowerCase())) return
        if (knownKeys.has(normalizedKey.toLowerCase())) return

        rows.push({
          key: normalizedKey,
          value: value == null ? '' : String(value)
        })
      })

      if (!rows.length) {
        rows.push({ key: '', value: '' })
      }

      return rows
    },
    addSpecRow() {
      if (!Array.isArray(this.form.specRows)) {
        this.form.specRows = []
      }
      this.form.specRows.push({ key: '', value: '' })
    },
    removeSpecRow(index) {
      this.form.specRows.splice(index, 1)
      if (!this.form.specRows.length) {
        this.form.specRows.push({ key: '', value: '' })
      }
      this.syncSpecificationsObject()
    },
    syncSpecificationsObject() {
      const specs = {}
      ;(this.form.specRows || []).forEach((row) => {
        const key = String(row.key || '').trim()
        if (!key) return
        specs[key] = String(row.value || '').trim()
      })
      this.form.specifications = specs
      return specs
    },
    getDisplaySpecs(specs) {
      const entries = Object.entries(this.normalizeSpecifications(specs));

      // Skip very noisy internal/media keys in table view.
      const filtered = entries.filter(([key]) => {
        const k = String(key).toLowerCase();
        return !['gallery_images', '__gallery_images', 'images', 'thumbnails', 'gallery'].includes(k);
      });

      // Keep table readable by limiting very long values and total chips shown.
      return filtered.slice(0, 8).map(([key, value]) => {
        let text = Array.isArray(value)
          ? value.join(', ')
          : value && typeof value === 'object'
          ? JSON.stringify(value)
          : String(value ?? '');

        if (text.length > 64) {
          text = `${text.slice(0, 61)}...`;
        }

        return [key, text];
      });
    },
    specPreviewCount() {
      return this.selectedSubcategory?.specifications?.length || 0;
    },
    normalizeSpecifications(specs) {
      if (!specs) return {}

      const toSpecObject = (input) => {
        if (!input) return {}

        if (Array.isArray(input)) {
          const result = {}
          input.forEach((item) => {
            if (!item || typeof item !== 'object') return
            const key = String(item.key || '').trim()
            if (!key) return
            const lower = key.toLowerCase()
            if (['gallery_images', '__gallery_images', 'images', 'thumbnails', 'gallery'].includes(lower)) return

            result[key] = item.value == null ? '' : String(item.value)
          })
          return result
        }

        if (typeof input === 'object') {
          return { ...input }
        }

        return {}
      }

      if (typeof specs === 'string') {
        try {
          const parsed = JSON.parse(specs)
          return toSpecObject(parsed)
        } catch {
          return {}
        }
      }

      return toSpecObject(specs)
    }
  }
}
</script>

<style scoped>
.admin-layout {
  display: flex;
  min-height: 100vh;
}

.main-content {
  flex: 1;
  background: #f8fafc;
  min-width: 0;
  min-height: 100vh;
}

.page-body {
  padding: 1rem 1.25rem 1.25rem;
}

.toolbar {
  display: flex;
  justify-content: flex-end;
  gap: 0.65rem;
  margin-bottom: 0.9rem;
}

.btn {
  padding: 0.58rem 0.9rem;
  border: none;
  border-radius: 0.7rem;
  cursor: pointer;
  font-weight: 700;
  font-size: 0.85rem;
}

.close-btn {
  height: fit-content;
  width: fit-content;
  font-size: 20px;
  background: transparent;
  border: none;
  cursor: pointer;
}

.btn-primary {
  background: #0f172a;
  color: white;
}

.btn-primary:hover {
  background: #1e293b;
}

.btn-ghost {
  background: white;
  border: 1px solid #cbd5e1;
  color: #334155;
}

.btn-ghost:hover {
  background: #f8fafc;
}

.btn-secondary {
  background: #64748b;
  color: white;
}

.btn-edit {
  background: #e0f2fe;
  color: #0369a1;
}

.btn-delete {
  background: #ffe4e6;
  color: #be123c;
}

.btn:hover {
  opacity: 0.9;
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
  box-shadow: 0 6px 18px rgba(15, 23, 42, 0.05);
}

.product-table {
  width: 100%;
  border-collapse: collapse;
}

.product-table th,
.product-table td {
  padding: 0.72rem 0.72rem;
  border-bottom: 1px solid #f1f5f9;
  text-align: left;
  vertical-align: top;
  font-size: 0.85rem;
  color: #475569;
  white-space: nowrap;
}

.product-table th {
  position: sticky;
  top: 0;
  background: #f8fafc;
  color: #334155;
  font-size: 0.76rem;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  font-weight: 800;
  z-index: 2;
}

.product-image {
  width: 3.5rem;
  height: 3.5rem;
  border-radius: 0.5rem;
  border: 1px solid #e2e8f0;
  object-fit: cover;
}

.spec-col {
  min-width: 280px;
  max-width: 380px;
  white-space: normal;
}

.spec-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
}

.spec-chip {
  display: inline-flex;
  align-items: center;
  max-width: 100%;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 0.55rem;
  padding: 0.2rem 0.45rem;
  font-size: 0.72rem;
  color: #475569;
  overflow-wrap: anywhere;
  word-break: break-word;
}

.state-cell {
  text-align: center;
  padding: 1.2rem;
  color: #64748b;
}

.action-group {
  display: flex;
  gap: 0.4rem;
}

.overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 1rem;
}

.form-modal {
  background: white;
  padding: 1rem;
  width: 100%;
  max-width: 1020px;
  max-height: 90vh;
  overflow-y: auto;
  border-radius: 1rem;
  box-shadow: 0 14px 40px rgba(15, 23, 42, 0.28);
  animation: scaleIn 0.25s ease;
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid #e2e8f0;
}

.modal-subtitle {
  margin: 0.25rem 0 0;
  font-size: 0.82rem;
  color: #64748b;
}

@keyframes scaleIn {
  from {
    transform: scale(0.95);
    opacity: 0;
  }

  to {
    transform: scale(1);
    opacity: 1;
  }
}

.form-content input,
.form-content textarea,
.form-content select {
  width: 100%;
  padding: 0.7rem 0.9rem;
  margin-bottom: 0;
  border: 1px solid #cbd5e1;
  border-radius: 0.75rem;
  transition: border 0.2s, box-shadow 0.2s;
  font-size: 0.92rem;
  color: #0f172a;
  background: #fff;
}

.form-content textarea {
  resize: vertical;
  min-height: 90px;
}

.form-content input:focus,
.form-content textarea:focus,
.form-content select:focus {
  border-color: #0ea5e9;
  box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.12);
  outline: none;
}

.field-grid {
  display: grid;
  grid-template-columns: repeat(1, minmax(0, 1fr));
  gap: 0.65rem;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1rem;
  margin-top: 1rem;
}

.form-stack {
  display: grid;
  gap: 1rem;
}

.field-stack {
  display: grid;
  gap: 0.75rem;
}

.compact-grid {
  grid-template-columns: repeat(1, minmax(0, 1fr));
}

.field-help {
  margin: 0.2rem 0 0;
  font-size: 0.78rem;
  color: #64748b;
}

.spec-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  margin-bottom: 0.65rem;
}

.spec-header h4 {
  margin: 0 0 0.2rem;
}

.spec-list {
  display: grid;
  gap: 0.65rem;
}

.spec-row-editor {
  display: grid;
  grid-template-columns: 1fr 1.15fr auto;
  gap: 0.55rem;
  align-items: start;
}

.image-row-editor {
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 0.55rem;
  align-items: start;
}

.spec-name-input,
.spec-value-input {
  width: 100%;
  padding: 0.65rem 0.75rem;
  border: 1px solid #cbd5e1;
  border-radius: 0.7rem;
  background: white;
}

.btn-small {
  padding: 0.45rem 0.7rem;
  font-size: 0.78rem;
}

.btn-icon {
  width: 2rem;
  height: 2rem;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  border-radius: 999px;
  line-height: 1;
}

.rating-readonly-wrap {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.rating-badge {
  font-size: 0.68rem;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  padding: 0 0.2rem;
}

.preview-panel {
  min-width: 0;
}

.preview-card {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: linear-gradient(180deg, #f8fafc, #ffffff);
  overflow: hidden;
  position: sticky;
  top: 0.5rem;
}

.preview-image-wrap {
  position: relative;
  aspect-ratio: 4 / 3;
  background: #f1f5f9;
  display: flex;
  flex-direction: column;
  align-items: stretch;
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
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.preview-nav {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  width: 2rem;
  height: 2rem;
  border-radius: 999px;
  border: 1px solid rgba(203, 213, 225, 0.9);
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
  right: 0.65rem;
  bottom: 0.65rem;
  padding: 0.2rem 0.5rem;
  border-radius: 999px;
  background: rgba(15, 23, 42, 0.72);
  color: #f8fafc;
  font-size: 0.72rem;
  font-weight: 700;
}

.preview-meta {
  padding: 0.9rem;
}

.preview-label {
  margin: 0;
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #0ea5e9;
}

.preview-title {
  margin: 0.35rem 0 0.45rem;
  font-size: 1.05rem;
  font-weight: 900;
  color: #0f172a;
}

.preview-text {
  margin: 0 0 0.75rem;
  font-size: 0.82rem;
  line-height: 1.5;
  color: #475569;
}

.preview-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  border-top: 1px solid #e2e8f0;
  padding: 0.55rem 0;
  font-size: 0.82rem;
  color: #475569;
}

.preview-row strong {
  color: #0f172a;
}

.spec-fields {
  margin-top: 1rem;
}

.spec-grid-form {
  grid-template-columns: repeat(1, minmax(0, 1fr));
}

.spec-input-wrap {
  display: grid;
  gap: 0.35rem;
}

.spec-label {
  font-size: 0.76rem;
  font-weight: 800;
  color: #475569;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.spec-section {
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  border-radius: 0.8rem;
  padding: 0.85rem;
  margin-bottom: 0.7rem;
}

.spec-section h4 {
  margin: 0 0 0.65rem;
  font-size: 0.85rem;
  color: #0f172a;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.55rem;
  margin-top: 0.45rem;
  padding-top: 0.25rem;
}

@media (min-width: 760px) {
  .page-body {
    padding: 1.2rem 1.45rem 1.4rem;
  }

  .field-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .compact-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .form-grid {
    grid-template-columns: minmax(0, 1.15fr) minmax(300px, 0.85fr);
    align-items: start;
  }

  .spec-grid-form {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .spec-row-editor {
    grid-template-columns: 0.95fr 1.25fr auto;
  }
}

@media (min-width: 1100px) {
  .spec-grid-form {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
</style>
