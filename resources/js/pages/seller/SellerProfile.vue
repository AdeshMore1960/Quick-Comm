<template>
  <div class="seller-dashboard">
    <SellerSidebar />

    <div class="main">
      <div class="content">
        <section class="hero-card">
          <div>
            <p class="eyebrow">Seller workspace</p>
            <h2>Store Profile</h2>
            <p class="hero-copy">Keep your storefront information complete and up to date for better trust.</p>
          </div>

          <button class="btn btn-ghost" :disabled="loading || saving" @click="fetchSellerProfile">
            {{ loading ? 'Refreshing...' : 'Refresh' }}
          </button>
        </section>

        <p v-if="error" class="alert error">{{ error }}</p>
        <p v-if="success" class="alert success">{{ success }}</p>

        <div v-if="loading" class="state-panel">Loading seller profile...</div>

        <form v-else class="profile-grid" @submit.prevent="updateProfile">
          <aside class="profile-summary">
            <div class="logo-wrap">
              <img :src="previewLogo || getImageUrl(form.store_logo)" alt="Store logo" class="store-logo" />
            </div>

            <label class="upload-btn" for="store-logo-input">Upload Logo</label>
            <input id="store-logo-input" class="visually-hidden" type="file" @change="handleLogoUpload" accept="image/*" />

            <div class="summary-meta">
              <h3>{{ form.store_name || 'Your Store Name' }}</h3>
              <p>{{ form.seller_name || 'Seller Name' }}</p>
              <p>{{ form.email || 'No email' }}</p>
            </div>
          </aside>

          <section class="profile-form-card">
            <div class="section-head">
              <h3>Business Details</h3>
              <p>These details help customers and admins identify your store.</p>
            </div>

            <div class="form-grid">
              <div class="form-group">
                <label>Store Name</label>
                <input v-model.trim="form.store_name" type="text" required />
              </div>

              <div class="form-group">
                <label>Seller Name</label>
                <input v-model.trim="form.seller_name" type="text" required />
              </div>

              <div class="form-group">
                <label>Business Email</label>
                <input v-model="form.email" type="email" disabled />
              </div>

              <div class="form-group">
                <label>Phone Number</label>
                <input v-model.trim="form.phone" type="text" placeholder="Enter contact number" />
              </div>

              <div class="form-group">
                <label>GST / Business ID</label>
                <input v-model.trim="form.gst_number" type="text" placeholder="Enter GSTIN or business ID" />
              </div>

              <div class="form-group full">
                <label>Store Address</label>
                <textarea v-model.trim="form.address" rows="2" placeholder="Enter full business address"></textarea>
              </div>

              <div class="form-group full">
                <label>About Store</label>
                <textarea v-model.trim="form.description" rows="4" placeholder="Tell customers about your store"></textarea>
              </div>
            </div>

            <div class="form-actions">
              <button type="button" class="btn btn-secondary" :disabled="saving" @click="fetchSellerProfile">Reset</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">
                {{ saving ? 'Saving...' : 'Save Profile' }}
              </button>
            </div>
          </section>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import SellerSidebar from '@/components/SellerSidebar.vue'
import api from '../../axios'

const loading = ref(true)
const saving = ref(false)
const previewLogo = ref('')
const error = ref('')
const success = ref('')

const form = ref({
  store_name: '',
  seller_name: '',
  email: '',
  phone: '',
  gst_number: '',
  address: '',
  description: '',
  store_logo: ''
})

const getAuthHeaders = () => {
  const token = localStorage.getItem('token') || localStorage.getItem('sellerToken')
  return token ? { Authorization: `Bearer ${token}` } : {}
}

const getImageUrl = (path) => {
  if (!path) return 'https://via.placeholder.com/120x120?text=Store'
  if (path.startsWith('blob:') || path.startsWith('http')) return path
  return `${import.meta.env.VITE_API_URL.replace('/api', '')}/storage/${path}`
}

const clearAlerts = () => {
  error.value = ''
  success.value = ''
}

const handleLogoUpload = (e) => {
  const file = e.target.files?.[0]
  if (!file) return

  if (previewLogo.value) {
    URL.revokeObjectURL(previewLogo.value)
  }

  previewLogo.value = URL.createObjectURL(file)
  form.value.store_logo = file
}

const fetchSellerProfile = async () => {
  loading.value = true
  clearAlerts()

  try {
    const res = await api.get('/seller/profile', { headers: getAuthHeaders() })
    const payload = res?.data || {}

    form.value = {
      store_name: payload.store_name || '',
      seller_name: payload.seller_name || '',
      email: payload.email || '',
      phone: payload.phone || '',
      gst_number: payload.gst_number || '',
      address: payload.address || '',
      description: payload.description || '',
      store_logo: payload.store_logo || ''
    }

    if (previewLogo.value) {
      URL.revokeObjectURL(previewLogo.value)
      previewLogo.value = ''
    }
  } catch (err) {
    console.error(err)
    error.value = err?.response?.data?.message || 'Failed to load seller profile.'
  } finally {
    loading.value = false
  }
}

const updateProfile = async () => {
  saving.value = true
  clearAlerts()

  try {
    const formData = new FormData()
    const allowedFields = ['store_name', 'seller_name', 'phone', 'gst_number', 'address', 'description']

    allowedFields.forEach((key) => {
      formData.append(key, form.value[key] || '')
    })

    if (form.value.store_logo instanceof File) {
      formData.append('store_logo', form.value.store_logo)
    }

    await api.post('/seller/update-profile', formData, {
      headers: {
        ...getAuthHeaders(),
        'Content-Type': 'multipart/form-data'
      }
    })

    success.value = 'Seller profile updated successfully.'
    await fetchSellerProfile()
  } catch (err) {
    console.error(err)
    if (err?.response?.data?.errors) {
      const firstError = Object.values(err.response.data.errors)?.[0]?.[0]
      error.value = firstError || 'Failed to update seller profile.'
    } else {
      error.value = err?.response?.data?.message || 'Failed to update seller profile.'
    }
  } finally {
    saving.value = false
  }
}

onMounted(fetchSellerProfile)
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
  align-items: center;
  gap: 0.9rem;
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: rgba(255, 255, 255, 0.92);
  padding: 1rem 1.1rem;
  box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06);
}

.eyebrow {
  margin: 0 0 0.2rem;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  font-size: 0.72rem;
  font-weight: 800;
  color: #0284c7;
}

.hero-card h2 {
  margin: 0;
  color: #0f172a;
  font-size: 1.45rem;
}

.hero-copy {
  margin: 0.3rem 0 0;
  color: #64748b;
  font-size: 0.92rem;
}

.btn {
  border: none;
  border-radius: 0.8rem;
  padding: 0.62rem 0.95rem;
  font-size: 0.86rem;
  font-weight: 700;
  cursor: pointer;
}

.btn-ghost {
  background: #fff;
  color: #0f172a;
  border: 1px solid #cbd5e1;
}

.btn-ghost:disabled,
.btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.btn-primary {
  background: #0f172a;
  color: #fff;
}

.btn-primary:hover {
  background: #1e293b;
}

.btn-secondary {
  background: #fff;
  color: #334155;
  border: 1px solid #cbd5e1;
}

.alert {
  border-radius: 0.85rem;
  padding: 0.75rem 0.9rem;
  font-size: 0.9rem;
}

.alert.error {
  border: 1px solid #fecdd3;
  background: #fff1f2;
  color: #9f1239;
}

.alert.success {
  border: 1px solid #bbf7d0;
  background: #f0fdf4;
  color: #166534;
}

.state-panel {
  border: 1px dashed #cbd5e1;
  background: rgba(255, 255, 255, 0.8);
  color: #64748b;
  border-radius: 1rem;
  text-align: center;
  padding: 1.2rem;
}

.profile-grid {
  display: grid;
  grid-template-columns: minmax(230px, 0.7fr) minmax(0, 1.6fr);
  gap: 1rem;
  min-height: 0;
}

.profile-summary,
.profile-form-card {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
  box-shadow: 0 10px 26px rgba(15, 23, 42, 0.05);
}

.profile-summary {
  padding: 1rem;
  display: grid;
  gap: 0.8rem;
  align-content: start;
}

.logo-wrap {
  width: 132px;
  height: 132px;
  margin: 0 auto;
  border-radius: 50%;
  overflow: hidden;
  border: 4px solid #f1f5f9;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.14);
}

.store-logo {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.upload-btn {
  display: inline-flex;
  justify-content: center;
  align-items: center;
  border-radius: 0.75rem;
  border: 1px solid #cbd5e1;
  padding: 0.58rem 0.85rem;
  font-size: 0.85rem;
  font-weight: 700;
  color: #334155;
  cursor: pointer;
  background: #fff;
}

.upload-btn:hover {
  background: #f8fafc;
}

.visually-hidden {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

.summary-meta {
  text-align: center;
  color: #475569;
}

.summary-meta h3 {
  margin: 0;
  color: #0f172a;
  font-size: 1.06rem;
}

.summary-meta p {
  margin: 0.25rem 0 0;
  font-size: 0.86rem;
}

.profile-form-card {
  padding: 1rem;
}

.section-head h3 {
  margin: 0;
  color: #0f172a;
  font-size: 1.12rem;
}

.section-head p {
  margin: 0.3rem 0 0;
  color: #64748b;
  font-size: 0.86rem;
}

.form-grid {
  margin-top: 0.9rem;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.9rem;
}

.form-group {
  display: grid;
  gap: 0.38rem;
}

.form-group.full {
  grid-column: span 2;
}

.form-group label {
  color: #334155;
  font-size: 0.82rem;
  font-weight: 700;
}

.form-group input,
.form-group textarea {
  border: 1px solid #cbd5e1;
  border-radius: 0.75rem;
  background: #fff;
  color: #334155;
  padding: 0.68rem 0.8rem;
  font-size: 0.9rem;
}

.form-group input:focus,
.form-group textarea:focus {
  outline: none;
  border-color: #38bdf8;
  box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15);
}

.form-group input:disabled {
  background: #f8fafc;
  color: #64748b;
}

.form-actions {
  margin-top: 1rem;
  display: flex;
  justify-content: flex-end;
  gap: 0.6rem;
}

@media (max-width: 980px) {
  .content {
    padding: 0.95rem;
  }

  .profile-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .form-grid {
    grid-template-columns: 1fr;
  }

  .form-group.full {
    grid-column: span 1;
  }

  .form-actions {
    flex-direction: column;
  }

  .form-actions .btn {
    width: 100%;
  }
}
</style>
