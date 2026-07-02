<template>
  <div class="seller-dashboard">
    <SellerSidebar />

    <div class="main">
      <div class="content">
        <div class="header">
          <div>
            <p class="eyebrow">Seller workspace</p>
            <h2>Product Requests</h2>
            <p class="header-copy">Draft and track product ideas for admin review.</p>
          </div>
          <button class="add-btn" @click="toggleRequestForm">
            {{ showForm ? 'Close form' : (isEditing ? '✏️ Edit Product Request' : '➕ Add Product Request') }}
          </button>
        </div>

        <div class="stats-grid">
          <article class="stat-card">
            <span>Total</span>
            <strong>{{ requestStats.total }}</strong>
          </article>
          <article class="stat-card pending">
            <span>Pending</span>
            <strong>{{ requestStats.pending }}</strong>
          </article>
          <article class="stat-card approved">
            <span>Approved</span>
            <strong>{{ requestStats.approved }}</strong>
          </article>
          <article class="stat-card rejected">
            <span>Rejected</span>
            <strong>{{ requestStats.rejected }}</strong>
          </article>
        </div>

        <section class="hero-card">
          <div>
            <p class="hero-label">Requests overview</p>
            <h3>Track and manage submissions</h3>
            <p class="hero-copy small">Search by request name or seller notes, and filter by request status.</p>
          </div>

          <div class="hero-actions">
            <input v-model.trim="searchTerm" type="search" class="search-input" placeholder="Search requests..." />
            <select v-model="statusFilter" class="filter-select">
              <option value="all">All statuses</option>
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="rejected">Rejected</option>
            </select>
          </div>
        </section>

        <!-- ✅ Add Request Form Popup -->
        <div v-if="showForm" class="overlay" @click.self="closeForm">
          <div class="form-modal">
            <div class="modal-header">
              <div>
                <h3>{{ isEditing ? 'Edit Product Request' : 'New Product Request' }}</h3>
                <p class="modal-subtitle">{{ isEditing ? 'Update and resubmit your request for admin review.' : 'Submit product details for admin review.' }}</p>
              </div>
              <button type="button" class="close-btn" @click="closeForm">&times;</button>
            </div>

            <form class="product-form" @submit.prevent="submitRequest">
              <div class="form-shell">
                <div class="form-stack">
                  <section class="spec-section">
                    <h4>Basic Details</h4>
                    <div class="field-stack">
                      <div class="form-row">
                        <label>Name</label>
                        <input v-model="form.name" type="text" placeholder="Product name" required />
                      </div>

                      <div class="form-row">
                        <label>Description</label>
                        <textarea v-model="form.description" placeholder="Product description"></textarea>
                      </div>
                    </div>
                  </section>

                  <section class="spec-section">
                    <h4>Pricing & Inventory</h4>
                    <div class="field-grid compact-grid">
                      <div class="form-row">
                        <label>Price (₹)</label>
                        <input v-model.number="form.price" type="number" min="0" required />
                      </div>
                      <div class="form-row">
                        <label>Stock</label>
                        <input v-model.number="form.stock" type="number" min="1" required />
                      </div>
                    </div>
                  </section>

                  <section class="spec-section">
                    <h4>Category</h4>
                    <div class="field-grid compact-grid">
                      <div class="form-row">
                        <label>Category</label>
                        <select v-model.number="form.category_id" @change="onCategoryChange" required>
                          <option value="">Select category</option>
                          <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                            {{ cat.name }}
                          </option>
                        </select>
                      </div>

                      <div class="form-row">
                        <label>Subcategory</label>
                        <select v-model.number="form.subcategory_id" :disabled="!filteredSubcategories.length" required>
                          <option value="">Select subcategory</option>
                          <option v-for="sub in filteredSubcategories" :key="sub.id" :value="sub.id">
                            {{ sub.name }}
                          </option>
                        </select>
                      </div>
                    </div>
                  </section>

                  <section class="spec-section spec-fields">
                    <div class="spec-header">
                      <div>
                        <h4>Images</h4>
                        <p class="field-help">Add up to 10 image links for one product request.</p>
                      </div>
                      <button
                        type="button"
                        class="add-spec"
                        @click="addImageUrl"
                        :disabled="form.image_urls.length >= 10"
                      >
                        + Add Image URL
                      </button>
                    </div>

                    <div class="spec-list-editor">
                      <div class="spec-row-editor" v-for="(imageUrl, i) in form.image_urls" :key="`image-url-${i}`">
                        <input
                          v-model.trim="form.image_urls[i]"
                          type="url"
                          placeholder="https://example.com/image.jpg"
                          class="spec-name-input"
                        />
                        <button
                          type="button"
                          class="remove"
                          @click="removeImageUrl(i)"
                          :disabled="form.image_urls.length <= 1"
                          title="Remove image URL"
                        >
                          ×
                        </button>
                      </div>
                    </div>
                  </section>

                  <section class="spec-section spec-fields">
                    <div class="spec-header">
                      <div>
                        <h4>Specifications</h4>
                        <p class="field-help">Use key-value specs like the admin product form. Add or remove rows as needed.</p>
                      </div>
                      <button type="button" class="add-spec" @click="addSpec">+ Add Spec</button>
                    </div>

                    <div class="spec-list-editor">
                      <div class="spec-row-editor" v-for="(spec, i) in form.specifications" :key="i">
                        <input v-model="spec.key" type="text" placeholder="Specification name" class="spec-name-input" />
                        <input v-model="spec.value" type="text" :placeholder="spec.key || 'Specification value'" class="spec-value-input" />
                        <button type="button" class="remove" @click="removeSpec(i)" title="Remove specification">×</button>
                      </div>
                    </div>
                  </section>
                </div>

                <aside class="preview-panel">
                  <div class="preview-card">
                    <div class="preview-image-wrap">
                      <img v-if="previewImageUrls.length" :src="previewImageUrls[activePreviewIndex]" alt="Request preview" class="preview-image" />
                      <template v-if="previewImageUrls.length > 1">
                        <button type="button" class="preview-nav prev" @click="prevPreviewImage" aria-label="Previous image">&#8249;</button>
                        <button type="button" class="preview-nav next" @click="nextPreviewImage" aria-label="Next image">&#8250;</button>
                        <div class="preview-index">{{ activePreviewIndex + 1 }} / {{ previewImageUrls.length }}</div>
                      </template>
                      <div v-else class="preview-empty">Image preview</div>
                    </div>

                    <div class="preview-meta">
                      <p class="preview-label">Request Preview</p>
                      <h4 class="preview-title">{{ form.name || 'Product name' }}</h4>
                      <p class="preview-text">{{ form.description || 'Request description will appear here.' }}</p>

                      <div class="preview-row">
                        <span>Price</span>
                        <strong>₹{{ Number(form.price || 0).toLocaleString('en-IN') }}</strong>
                      </div>
                      <div class="preview-row">
                        <span>Stock</span>
                        <strong>{{ form.stock || 0 }}</strong>
                      </div>
                      <div class="preview-row">
                        <span>Category</span>
                        <strong>{{ categories.find(c => c.id === Number(form.category_id))?.name || 'Not selected' }}</strong>
                      </div>
                      <div class="preview-row">
                        <span>Subcategory</span>
                        <strong>{{ filteredSubcategories.find(s => s.id === Number(form.subcategory_id))?.name || 'Not selected' }}</strong>
                      </div>
                    </div>
                  </div>
                </aside>
              </div>

              <div class="form-actions">
                <button type="button" class="btn-secondary" :disabled="submitting" @click="closeForm">Cancel</button>
                <button type="submit" class="submit-btn" :disabled="submitting">
                  {{ submitting ? (isEditing ? 'Updating...' : 'Submitting...') : (isEditing ? 'Update Request' : 'Submit Request') }}
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- 🧾 Product Requests Table -->
        <div v-if="loading" class="state-panel">Loading requests...</div>
        <div v-else-if="filteredRequests.length" class="requests-table">
          <table>
            <thead>
              <tr>
                <th>Image</th>
                <th>Name</th>
                <th>Category</th>
                <th>Subcategory</th>
                <th>Specifications</th>
                <th>Status</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Admin Comment</th>
                <th>Submitted On</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in filteredRequests" :key="r.id">
                <td>
                  <img v-if="getRequestImages(r).length" :src="getImageUrl(getRequestImages(r)[0])" class="thumb" alt="Product image" />
                  <small v-if="getRequestImages(r).length > 1" class="image-count">+{{ getRequestImages(r).length - 1 }} more</small>
                  <span v-else>—</span>
                </td>

                <td>{{ r.name }}</td>

                <td>
                  {{
                    categories.find(c => c.id === r.category_id)?.name || '-'
                  }}
                </td>
                <td>
                  {{
                    categories
                      .find(c => c.id === r.category_id)
                      ?.subcategories.find(s => s.id === r.subcategory_id)?.name || '-'
                  }}
                </td>


                <td>
                  <ul v-if="normalizeSpecs(r.specifications).length" class="spec-list">
                    <li v-for="(spec, i) in normalizeSpecs(r.specifications)" :key="i">
                      <strong>{{ spec.key }}:</strong> {{ spec.value }}
                    </li>
                  </ul>
                  <span v-else>—</span>
                </td>

                <td>
                  <span :class="['status', String(r.status || '').toLowerCase()]">{{ formatStatus(r.status) }}</span>
                </td>

                <td>₹{{ r.price }}</td>
                <td>{{ r.stock }}</td>
                <td>{{ r.admin_comment || '—' }}</td>
                <td>{{ new Date(r.created_at).toLocaleDateString() }}</td>
                <td>
                  <div class="table-actions">
                    <button type="button" class="row-btn edit" :disabled="!canModifyRequest(r)" @click="startEditRequest(r)">Edit</button>
                    <button type="button" class="row-btn delete" :disabled="!canModifyRequest(r)" @click="deleteRequest(r)">Delete</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>

        </div>

        <p v-else class="empty">No product requests match your filters.</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed, watch, nextTick } from 'vue'
import axios from 'axios'
import SellerSidebar from '@/components/SellerSidebar.vue'

const showForm = ref(false)
const editingRequestId = ref(null)
const suppressSpecAutofill = ref(false)
const requests = ref([])
const loading = ref(false)
const submitting = ref(false)
const searchTerm = ref('')
const statusFilter = ref('all')
const previewImageUrls = ref([])
const activePreviewIndex = ref(0)

const categories = ref([])
const isEditing = computed(() => Boolean(editingRequestId.value))

// 🧩 Form data
const form = ref({
  name: '',
  description: '',
  price: '',
  stock: '',
  image_urls: [''],
  category_id: '',
  subcategory_id: '',
  specifications: []
})

// 📦 Filter subcategories dynamically based on selected category
const filteredSubcategories = computed(() => {
  const cat = categories.value.find(c => c.id === parseInt(form.value.category_id))
  return cat ? cat.subcategories : []
})

const requestStats = computed(() => {
  const list = Array.isArray(requests.value) ? requests.value : []
  return {
    total: list.length,
    pending: list.filter(item => String(item.status || '').toLowerCase() === 'pending').length,
    approved: list.filter(item => String(item.status || '').toLowerCase() === 'approved').length,
    rejected: list.filter(item => String(item.status || '').toLowerCase() === 'rejected').length
  }
})

const filteredRequests = computed(() => {
  const search = String(searchTerm.value || '').toLowerCase().trim()
  const status = String(statusFilter.value || 'all').toLowerCase()

  return requests.value.filter((request) => {
    const matchesStatus = status === 'all' || String(request.status || '').toLowerCase() === status
    if (!matchesStatus) return false
    if (!search) return true

    const haystack = [
      request.name,
      request.description,
      request.admin_comment,
      request.image,
      categories.value.find(c => c.id === request.category_id)?.name,
      categories.value
        .find(c => c.id === request.category_id)
        ?.subcategories.find(s => s.id === request.subcategory_id)?.name
    ]
      .filter(Boolean)
      .join(' ')
      .toLowerCase()

    return haystack.includes(search)
  })
})

// ⚡ Auto-generate specification keys when subcategory changes
watch(() => form.value.subcategory_id, (newVal) => {
  if (suppressSpecAutofill.value) return
  if (!newVal) {
    form.value.specifications = []
    return
  }
  const sub = filteredSubcategories.value.find(s => s.id === parseInt(newVal))
  if (sub && sub.specifications) {
    form.value.specifications = sub.specifications.map(key => ({ key, value: '' }))
  }
})

watch(() => form.value.image_urls, (urls) => {
  if (previewImageUrls.value.length) {
    previewImageUrls.value = []
  }

  const nextUrls = Array.isArray(urls) ? urls : []
  previewImageUrls.value = nextUrls
    .map((url) => String(url || '').trim())
    .filter(Boolean)

  activePreviewIndex.value = 0
}, { deep: true, immediate: true })

const onCategoryChange = () => {
  form.value.subcategory_id = ''
  form.value.specifications = []
}

const resetForm = () => {
  editingRequestId.value = null
  form.value = {
    name: '',
    description: '',
    price: '',
    stock: '',
    image_urls: [''],
    category_id: '',
    subcategory_id: '',
    specifications: []
  }
  previewImageUrls.value = []
  activePreviewIndex.value = 0
}

const closeForm = () => {
  showForm.value = false
  resetForm()
}

const toggleRequestForm = () => {
  if (showForm.value) {
    closeForm()
    return
  }

  resetForm()
  showForm.value = true
}

const canModifyRequest = (request) => {
  return String(request?.status || '').toLowerCase() !== 'approved'
}

const addImageUrl = () => {
  if (form.value.image_urls.length >= 10) return
  form.value.image_urls.push('')
}

const removeImageUrl = (index) => {
  if (form.value.image_urls.length <= 1) return
  form.value.image_urls.splice(index, 1)
}

const prevPreviewImage = () => {
  if (previewImageUrls.value.length <= 1) return
  activePreviewIndex.value = (activePreviewIndex.value - 1 + previewImageUrls.value.length) % previewImageUrls.value.length
}

const nextPreviewImage = () => {
  if (previewImageUrls.value.length <= 1) return
  activePreviewIndex.value = (activePreviewIndex.value + 1) % previewImageUrls.value.length
}

const addSpec = () => form.value.specifications.push({ key: '', value: '' })
const removeSpec = (i) => form.value.specifications.splice(i, 1)

const fetchTaxonomy = async () => {
  try {
    const res = await axios.get(`${import.meta.env.VITE_API_URL}/taxonomies/categories`)
    categories.value = Array.isArray(res.data) ? res.data : []
  } catch (err) {
    console.error(err)
    categories.value = []
  }
}


// 🧾 Fetch seller’s product requests
const fetchRequests = async () => {
  loading.value = true
  try {
    const token = localStorage.getItem('token')
    if (!token) return alert('❌ Token not found. Please login again.')

    const res = await axios.get(`${import.meta.env.VITE_API_URL}/seller/product-requests`, {
      headers: { Authorization: `Bearer ${token}` }
    })
    requests.value = Array.isArray(res.data) ? res.data : Array.isArray(res.data?.data) ? res.data.data : []
  } catch (err) {
    console.error(err)
    alert('❌ Failed to fetch product requests.')
  } finally {
    loading.value = false
  }
}

const normalizeSpecs = (specs) => {
  if (!specs) return []

  if (Array.isArray(specs)) {
    return specs
      .map((spec) => {
        if (spec && typeof spec === 'object') {
          return {
            key: String(spec.key || '').trim(),
            value: String(spec.value ?? '').trim()
          }
        }

        return { key: '', value: String(spec).trim() }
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
      return normalizeSpecs(JSON.parse(specs))
    } catch {
      return []
    }
  }

  return []
}

const formatStatus = (status) => {
  const value = String(status || 'pending').toLowerCase()
  return value.charAt(0).toUpperCase() + value.slice(1)
}

const getImageUrl = (path) => {
  if (!path) return ''
  if (path.startsWith('http')) return path
  return `${import.meta.env.VITE_API_URL.replace('/api', '')}/storage/${path}`
}

const getGalleryImagesFromSpecs = (specs) => {
  if (!specs) return []

  if (typeof specs === 'string') {
    try {
      return getGalleryImagesFromSpecs(JSON.parse(specs))
    } catch {
      return []
    }
  }

  if (Array.isArray(specs)) {
    const galleryRow = specs.find((item) => {
      if (!item || typeof item !== 'object') return false
      return ['gallery_images', '__gallery_images'].includes(String(item.key || '').toLowerCase())
    })

    if (!galleryRow) return []

    const rawValue = galleryRow.value
    if (Array.isArray(rawValue)) {
      return rawValue.map((item) => String(item).trim()).filter(Boolean)
    }

    if (typeof rawValue === 'string') {
      try {
        const parsed = JSON.parse(rawValue)
        return Array.isArray(parsed) ? parsed.map((item) => String(item).trim()).filter(Boolean) : []
      } catch {
        return rawValue.split(',').map((item) => item.trim()).filter(Boolean)
      }
    }

    return []
  }

  if (typeof specs === 'object') {
    const raw = specs.gallery_images || specs.__gallery_images || []
    if (Array.isArray(raw)) return raw.map((item) => String(item).trim()).filter(Boolean)
    if (typeof raw === 'string') {
      try {
        const parsed = JSON.parse(raw)
        return Array.isArray(parsed) ? parsed.map((item) => String(item).trim()).filter(Boolean) : []
      } catch {
        return raw.split(',').map((item) => item.trim()).filter(Boolean)
      }
    }
  }

  return []
}

const extractImageList = (source) => {
  if (!source) return []

  if (Array.isArray(source)) {
    return source.map((item) => String(item || '').trim()).filter(Boolean)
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
        // fall through to comma/single parsing
      }
    }

    if (text.includes(',')) {
      return text.split(',').map((item) => item.trim()).filter(Boolean)
    }

    return [text]
  }

  return []
}

const imageIdentity = (value) => {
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
}

const getRequestImages = (request) => {
  const galleryList = extractImageList(request?.gallery)
  const sourceList = galleryList.length
    ? galleryList
    : [
        ...extractImageList(request?.image),
        ...getGalleryImagesFromSpecs(request?.specifications)
      ]

  const unique = []
  const seen = new Set()

  sourceList.forEach((item) => {
    const key = imageIdentity(item)
    if (!key || seen.has(key)) return
    seen.add(key)
    unique.push(item)
  })

  return unique
}

const startEditRequest = async (request) => {
  if (!canModifyRequest(request)) return

  suppressSpecAutofill.value = true

  const existingSpecs = normalizeSpecs(request?.specifications)
  const existingImages = getRequestImages(request)

  form.value = {
    name: String(request?.name || ''),
    description: String(request?.description || ''),
    price: Number(request?.price || 0),
    stock: Number(request?.stock || 1),
    image_urls: existingImages.length ? [...existingImages] : [''],
    category_id: Number(request?.category_id || '') || '',
    subcategory_id: Number(request?.subcategory_id || '') || '',
    specifications: existingSpecs.length
      ? existingSpecs.map((item) => ({
          key: String(item.key || ''),
          value: String(item.value || ''),
        }))
      : []
  }

  editingRequestId.value = request.id
  showForm.value = true
  activePreviewIndex.value = 0

  await nextTick()
  suppressSpecAutofill.value = false
}

const deleteRequest = async (request) => {
  if (!canModifyRequest(request)) {
    alert('Approved requests cannot be deleted.')
    return
  }

  if (!confirm('Delete this product request? This action cannot be undone.')) return

  try {
    const token = localStorage.getItem('token')
    if (!token) return alert('❌ Token not found. Please login again.')

    const res = await axios.delete(
      `${import.meta.env.VITE_API_URL}/seller/product-request/${request.id}`,
      { headers: { Authorization: `Bearer ${token}` } }
    )

    alert(res?.data?.message || '✅ Product request deleted successfully!')
    await fetchRequests()

    if (editingRequestId.value === request.id) {
      closeForm()
    }
  } catch (err) {
    console.error(err)
    alert(err?.response?.data?.message || '❌ Failed to delete request.')
  }
}

// ➕ Submit new product request
const submitRequest = async () => {
  submitting.value = true
  try {
    const token = localStorage.getItem('token')
    if (!token) return alert('❌ Token not found. Please login again.')

    const formData = new FormData()

    formData.append('name', form.value.name)
    formData.append('description', form.value.description || '')
    formData.append('price', String(form.value.price || 0))
    formData.append('stock', String(form.value.stock || 0))
    formData.append('category_id', String(form.value.category_id || ''))
    formData.append('subcategory_id', String(form.value.subcategory_id || ''))

    const cleanedSpecs = (form.value.specifications || []).filter((spec) => {
      const key = String(spec?.key || '').trim().toLowerCase()
      return key && !['gallery_images', '__gallery_images'].includes(key)
    })
    formData.append('specifications', JSON.stringify(cleanedSpecs))

    const imageUrls = Array.isArray(form.value.image_urls)
      ? form.value.image_urls.map((url) => String(url || '').trim()).filter(Boolean).slice(0, 10)
      : []

    imageUrls.forEach((url, index) => {
      formData.append(`image_urls[${index}]`, url)
    })

    if (imageUrls.length) {
      formData.append('image', imageUrls[0])
    }

    const endpoint = editingRequestId.value
      ? `${import.meta.env.VITE_API_URL}/seller/product-request/${editingRequestId.value}`
      : `${import.meta.env.VITE_API_URL}/seller/product-request`

    if (editingRequestId.value) {
      // Use method spoofing so Laravel can parse multipart payload reliably.
      formData.append('_method', 'PUT')
    }

    const response = await axios.post(endpoint, formData, {
      headers: {
        Authorization: `Bearer ${token}`,
        'Content-Type': 'multipart/form-data'
      }
    })

    alert(
      response?.data?.message || (editingRequestId.value
        ? '✅ Product request updated successfully!'
        : '✅ Product request submitted successfully!')
    )

    closeForm()

    // Refresh requests
    await fetchRequests()
  } catch (err) {
    console.error(err)

    if (err.response?.data?.errors) {
      const errors = err.response.data.errors
      let msg = ''
      for (const key in errors) msg += `${errors[key].join(', ')}\n`
      alert('❌ Validation error:\n' + msg)
    } else if (err.response?.data?.message) {
      alert('❌ ' + err.response.data.message)
    } else {
      alert('❌ Failed to submit request. Please try again.')
    }
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchTaxonomy()
  fetchRequests()
})

</script>


<style scoped>
/* Layout */
.seller-dashboard {
  display: flex;
  min-height: 100vh;
  background:
    radial-gradient(circle at top left, rgba(56, 189, 248, 0.12), transparent 30%),
    radial-gradient(circle at bottom right, rgba(148, 163, 184, 0.14), transparent 34%),
    linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
  font-family: 'Inter', sans-serif;
}

.main {
  flex: 1;
  padding: 2rem;
  min-width: 0;
  display: flex;
  flex-direction: column;
}

/* Page Header */
.header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  background: rgba(255, 255, 255, 0.92);
  padding: 1.1rem 1.4rem;
  border-radius: 18px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06);
  margin-bottom: 1.5rem;
}

.header h2 {
  font-size: 1.5rem;
  font-weight: 700;
  color: #0f172a;
}

.content {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  min-height: 0;
}

.overlay {
  position: fixed;
  inset: 0;
  z-index: 70;
  background: rgba(15, 23, 42, 0.46);
  backdrop-filter: blur(3px);
  display: grid;
  place-items: center;
  padding: 1rem;
}

.form-modal {
  width: min(1120px, 100%);
  max-height: calc(100vh - 2rem);
  border-radius: 18px;
  border: 1px solid #cbd5e1;
  background: #f8fafc;
  box-shadow: 0 30px 60px rgba(15, 23, 42, 0.3);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  border-bottom: 1px solid #e2e8f0;
  background: #fff;
  padding: 1rem 1.15rem;
}

.modal-header h3 {
  margin: 0;
  color: #0f172a;
  font-size: 1.05rem;
  font-weight: 700;
}

.modal-subtitle {
  margin: 0.2rem 0 0;
  color: #64748b;
  font-size: 0.84rem;
}

.close-btn {
  border: 1px solid #cbd5e1;
  background: #fff;
  color: #334155;
  width: 2rem;
  height: 2rem;
  border-radius: 8px;
  font-size: 1.2rem;
  line-height: 1;
  cursor: pointer;
}

.close-btn:hover {
  background: #f1f5f9;
}

.eyebrow {
  margin: 0 0 0.25rem;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  font-size: 0.72rem;
  font-weight: 800;
  color: #0284c7;
}

.header-copy {
  margin: 0.35rem 0 0;
  color: #64748b;
  font-size: 0.92rem;
}

.add-btn {
  background: #0f172a;
  color: white;
  border: none;
  padding: 0.6rem 1.3rem;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.add-btn:hover {
  background: #1e293b;
  transform: translateY(-2px);
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem;
}

.hero-card {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  padding: 1rem 1.15rem;
  box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06);
}

.hero-card h3 {
  margin: 0.1rem 0 0;
  font-size: 1.05rem;
  color: #0f172a;
}

.hero-label {
  margin: 0;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  font-size: 0.72rem;
  font-weight: 800;
  color: #0284c7;
}

.hero-copy.small {
  margin-top: 0.35rem;
}


.hero-actions {
  display: grid;
  gap: 0.65rem;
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
  border-color: #38bdf8;
  box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.14);
}

.stat-card {
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  padding: 0.95rem 1rem;
  box-shadow: 0 10px 22px rgba(15, 23, 42, 0.05);
}

.stat-card span {
  display: block;
  font-size: 0.74rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #64748b;
}

.stat-card strong {
  display: block;
  margin-top: 0.35rem;
  font-size: 1.4rem;
  color: #0f172a;
}

.stat-card.pending strong {
  color: #b45309;
}

.stat-card.approved strong {
  color: #15803d;
}

.stat-card.rejected strong {
  color: #be123c;
}

/* Product Request Form */
.product-form {
  background: transparent;
  border: none;
  box-shadow: none;
  animation: fadeIn 0.3s ease;
  min-height: 0;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.form-shell {
  display: grid;
  grid-template-columns: minmax(0, 1.4fr) minmax(280px, 0.9fr);
  gap: 1rem;
  padding: 1.15rem;
  overflow: auto;
}

.form-stack {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.spec-section {
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  background: #fff;
  padding: 0.95rem;
}

.spec-section h4 {
  margin: 0;
  font-size: 0.96rem;
  font-weight: 700;
  color: #0f172a;
}

.field-stack,
.field-grid {
  margin-top: 0.75rem;
}

.field-stack {
  display: grid;
  gap: 0.7rem;
}

.field-grid {
  display: grid;
  gap: 0.75rem;
}

.compact-grid {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.field-help {
  margin: 0.28rem 0 0;
  font-size: 0.78rem;
  color: #64748b;
}

.spec-header {
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  align-items: flex-start;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(10px);
  }

  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.form-row,
.form-row-grid {
  margin-bottom: 0;
}

.form-row label {
  font-weight: 600;
  margin-bottom: 0.4rem;
  display: block;
  color: #334155;
}

.form-row input,
.form-row textarea,
.form-row select {
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 12px;
  padding: 0.7rem 0.9rem;
  font-size: 0.92rem;
  transition: border 0.3s, box-shadow 0.3s;
  background: #fff;
  color: #0f172a;
}

.form-row input:focus,
.form-row textarea:focus,
.form-row select:focus {
  border-color: #0ea5e9;
  box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.12);
  outline: none;
}

.form-row textarea {
  resize: none;
  min-height: 80px;
}

.form-row-grid {
  display: flex;
  gap: 1rem;
  flex-wrap: wrap;
}

.spec-list-editor {
  margin-top: 0.75rem;
  display: grid;
  gap: 0.55rem;
}

.spec-row-editor {
  display: grid;
  grid-template-columns: 1fr 1fr auto;
  gap: 0.5rem;
  align-items: center;
}

.spec-name-input,
.spec-value-input {
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  padding: 0.62rem 0.78rem;
  font-size: 0.9rem;
  background: #fff;
}

.spec-name-input:focus,
.spec-value-input:focus {
  outline: none;
  border-color: #38bdf8;
  box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.14);
}

.add-spec {
  background: #0f172a;
  color: #fff;
  border: none;
  padding: 0.5rem 1rem;
  border-radius: 6px;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.25s;
}

.add-spec:hover {
  background: #1e293b;
  transform: translateY(-1px);
}

.remove {
  background: #fff;
  border: 1px solid #cbd5e1;
  color: #334155;
  cursor: pointer;
  font-size: 1rem;
  padding: 0.2rem 0.5rem;
  border-radius: 6px;
  transition: all 0.2s;
}

.remove:hover {
  background: #e2e8f0;
  color: #0f172a;
}

.preview-panel {
  position: sticky;
  top: 0;
  align-self: start;
}

.preview-card {
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  background: #fff;
  overflow: hidden;
}

.preview-image-wrap {
  position: relative;
  background: linear-gradient(180deg, #f8fafc, #eef2f7);
  aspect-ratio: 16 / 10;
  display: grid;
  place-items: center;
}

.preview-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.preview-empty {
  color: #94a3b8;
  font-weight: 600;
  letter-spacing: 0.02em;
}

.preview-meta {
  padding: 0.9rem;
  display: grid;
  gap: 0.55rem;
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
  font-size: 1.35rem;
  line-height: 1;
  display: grid;
  place-items: center;
  cursor: pointer;
  z-index: 2;
}

.preview-nav.prev {
  left: 0.55rem;
}

.preview-nav.next {
  right: 0.55rem;
}

.preview-nav:hover {
  background: rgba(15, 23, 42, 0.9);
}

.preview-index {
  position: absolute;
  right: 0.6rem;
  bottom: 0.6rem;
  background: rgba(15, 23, 42, 0.72);
  color: #f8fafc;
  font-size: 0.72rem;
  font-weight: 700;
  padding: 0.2rem 0.45rem;
  border-radius: 999px;
  letter-spacing: 0.02em;
}

.preview-label {
  margin: 0;
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  font-weight: 800;
  color: #0284c7;
}

.preview-title {
  margin: 0;
  font-size: 1rem;
  color: #0f172a;
}

.preview-text {
  margin: 0;
  font-size: 0.85rem;
  color: #64748b;
}

.preview-row {
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  border-top: 1px dashed #e2e8f0;
  padding-top: 0.45rem;
  font-size: 0.84rem;
  color: #475569;
}

.preview-row strong {
  color: #0f172a;
}

.form-actions {
  border-top: 1px solid #e2e8f0;
  background: #fff;
  padding: 0.9rem 1.15rem;
  display: flex;
  justify-content: flex-end;
  gap: 0.55rem;
}

.btn-secondary {
  border: 1px solid #cbd5e1;
  background: #fff;
  color: #334155;
  border-radius: 8px;
  font-weight: 600;
  padding: 0.75rem 1.05rem;
  cursor: pointer;
}

.btn-secondary:hover {
  background: #f8fafc;
}

/* Submit Button */
.submit-btn {
  background: #0f172a;
  color: white;
  border: none;
  padding: 0.8rem 1.5rem;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.submit-btn:hover {
  background: #1e293b;
  transform: translateY(-2px);
}

.submit-btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
  transform: none;
}

/* Table Styles */
.requests-table {
  max-height: min(65vh, 700px);
  overflow-x: auto;
  overflow-y: auto;
  scrollbar-width: thin;
  scrollbar-color: #94a3b8 #e2e8f0;
  background: rgba(255, 255, 255, 0.94);
  border-radius: 18px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 16px 36px rgba(15, 23, 42, 0.06);
}

table {
  width: 100%;
  min-width: 1180px;
  border-collapse: collapse;
}

th {
  background: #f8fafc;
  font-weight: 600;
  color: #475569;
  text-align: left;
  padding: 0.9rem 1rem;
}

td {
  padding: 0.85rem 1rem;
  border-bottom: 1px solid #e2e8f0;
  color: #334155;
  font-size: 0.95rem;
}

tr:hover td {
  background: #f8fafc;
  transition: background 0.2s;
}

.spec-list {
  margin: 0;
  padding-left: 1rem;
}

.spec-list li {
  margin-bottom: 0.35rem;
}

.thumb {
  width: 60px;
  height: 60px;
  border-radius: 8px;
  object-fit: cover;
  box-shadow: 0 8px 20px rgba(15, 23, 42, 0.12);
}

.image-count {
  display: block;
  margin-top: 0.25rem;
  font-size: 0.72rem;
  font-weight: 700;
  color: #475569;
}

.table-actions {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
}

.row-btn {
  border: 1px solid transparent;
  border-radius: 0.55rem;
  padding: 0.3rem 0.55rem;
  font-size: 0.72rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.16s ease;
}

.row-btn.edit {
  background: #eff6ff;
  border-color: #bfdbfe;
  color: #1d4ed8;
}

.row-btn.delete {
  background: #fff1f2;
  border-color: #fecdd3;
  color: #be123c;
}

.row-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

/* Status Badges */
.status {
  padding: 0.3rem 0.7rem;
  border-radius: 20px;
  font-weight: 600;
  font-size: 0.85rem;
  text-transform: capitalize;
}

.status.pending {
  background: #fef3c7;
  color: #92400e;
}

.status.approved {
  background: #dcfce7;
  color: #166534;
}

.status.rejected {
  background: #fee2e2;
  color: #b91c1c;
}

.status {
  display: inline-flex;
  align-items: center;
}

/* Empty State */
.empty {
  text-align: center;
  margin-top: 3rem;
  color: #64748b;
  font-size: 1rem;
}

@media (max-width: 900px) {
  .main {
    padding: 1rem;
  }

  .stats-grid {
    grid-template-columns: 1fr;
  }

  .hero-actions {
    width: 100%;
  }

  .form-shell {
    grid-template-columns: 1fr;
  }

  .preview-panel {
    position: static;
  }

  .compact-grid,
  .spec-row-editor {
    grid-template-columns: 1fr;
  }

  .form-actions {
    justify-content: stretch;
  }

  .form-actions .btn-secondary,
  .form-actions .submit-btn {
    flex: 1;
  }
}

.state-panel {
  margin-top: 2rem;
  padding: 1rem 1.1rem;
  border-radius: 14px;
  border: 1px dashed #cbd5e1;
  background: rgba(255, 255, 255, 0.8);
  color: #64748b;
  text-align: center;
}

@media (max-width: 900px) {
  .header {
    flex-direction: column;
    align-items: flex-start;
  }

  .stats-grid,
  .form-row-grid {
    grid-template-columns: 1fr;
  }

  .form-row-grid {
    display: grid;
  }
}

.empty::before {
  content: "🛒";
  display: block;
  font-size: 2rem;
  margin-bottom: 0.5rem;
}
</style>
