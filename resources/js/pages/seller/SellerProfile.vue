<template>
  <div class="seller-dashboard">
    <SellerSidebar />

    <div class="main">
      <div class="content">
        <div class="header">
          <div class="header-left">
            <h2>🏪 Seller Profile</h2>
            <p class="subtitle">Manage your business details and store information</p>
          </div>

          <button class="logout-btn" @click="logout">
            🚪 Logout
          </button>
        </div>

        <div v-if="loading" class="loading">Loading seller details...</div>

        <form v-else class="profile-form" @submit.prevent="updateProfile">
          <div class="logo-section">
            <img :src="previewLogo || getImageUrl(form.store_logo)" alt="Store Logo" class="store-logo" />
            <div class="upload-group">
              <label class="upload-label">Store Logo</label>
              <input type="file" @change="handleLogoUpload" accept="image/*" />
            </div>
          </div>

          <div class="form-grid">
            <div class="form-group">
              <label>Store Name</label>
              <input v-model="form.store_name" type="text" required />
            </div>

            <div class="form-group">
              <label>Seller Name</label>
              <input v-model="form.seller_name" type="text" required />
            </div>

            <div class="form-group">
              <label>Business Email</label>
              <input v-model="form.email" type="email" disabled />
            </div>

            <div class="form-group">
              <label>Phone Number</label>
              <input v-model="form.phone" type="text" placeholder="Enter contact number" />
            </div>

            <div class="form-group">
              <label>GST / Business ID</label>
              <input v-model="form.gst_number" type="text" placeholder="Enter GSTIN or ID" />
            </div>

            <div class="form-group full">
              <label>Store Address</label>
              <textarea v-model="form.address" rows="2" placeholder="Enter full business address"></textarea>
            </div>

            <div class="form-group full">
              <label>About Store</label>
              <textarea v-model="form.description" rows="3" placeholder="Tell customers about your store..."></textarea>
            </div>

            <div class="form-group">
              <label>New Password</label>
              <input v-model="form.password" type="password" placeholder="Leave blank to keep same" />
            </div>

            <div class="form-group">
              <label>Confirm Password</label>
              <input v-model="form.password_confirmation" type="password" placeholder="Confirm new password" />
            </div>
          </div>

          <button type="submit" class="save-btn">💾 Save Profile</button>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { useRouter } from 'vue-router'
import SellerSidebar from '@/components/SellerSidebar.vue'

const loading = ref(true)
const previewLogo = ref(null)
const router = useRouter()

const form = ref({
  store_name: '',
  seller_name: '',
  email: '',
  phone: '',
  gst_number: '',
  address: '',
  description: '',
  store_logo: '',
  password: '',
  password_confirmation: ''
})

const getImageUrl = (path) => {
  if (!path) return 'https://via.placeholder.com/120x120?text=Store'
  if (path.startsWith('http')) return path
  return `${import.meta.env.VITE_API_URL.replace('/api', '')}/storage/${path}`
}

const handleLogoUpload = (e) => {
  const file = e.target.files[0]
  if (file) {
    previewLogo.value = URL.createObjectURL(file)
    form.value.store_logo = file
  }
}

const fetchSellerProfile = async () => {
  try {
    const token = localStorage.getItem('token')
    const res = await axios.get(`${import.meta.env.VITE_API_URL}/seller/profile`, {
      headers: { Authorization: `Bearer ${token}` }
    })
    form.value = { ...res.data, password: '', password_confirmation: '' }
  } catch (err) {
    console.error(err)
    alert('❌ Failed to load profile.')
  } finally {
    loading.value = false
  }
}

const updateProfile = async () => {
  try {
    const token = localStorage.getItem('token')
    const formData = new FormData()
    for (const key in form.value) {
      if (form.value[key]) formData.append(key, form.value[key])
    }

    await axios.post(`${import.meta.env.VITE_API_URL}/seller/update-profile`, formData, {
      headers: {
        Authorization: `Bearer ${token}`,
        'Content-Type': 'multipart/form-data'
      }
    })

    alert('✅ Seller profile updated successfully!')
    fetchSellerProfile()
  } catch (err) {
    console.error(err)
    alert('❌ Failed to update profile.')
  }
}

const logout = () => {
    if (confirm('Are you sure you want to logout?')) {
      localStorage.removeItem("token");
      localStorage.removeItem("role");
      localStorage.removeItem("user");

      router.push("/login");
  }      
}


onMounted(fetchSellerProfile)
</script>

<style scoped>
.seller-dashboard {
  display: flex;
  background: #f8fafc;
  min-height: 100vh;
}

.main {
  flex: 1;
  padding: 2rem;
}

.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #fff;
  padding: 1.2rem 1.5rem;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
  margin-bottom: 1.5rem;
}

.header-left {
  display: flex;
  flex-direction: column;
}

.logout-btn {
  background: #ff4d4f;
  color: #fff;
  border: none;
  padding: 0.6rem 1.2rem;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: 0.3s;
}

.logout-btn:hover {
  background: #e53935;
  transform: translateY(-2px);
}

.header-left h2 {
  margin: 0;
  font-size: 1.4rem;
  font-weight: 700;
  color: #333;
}

.subtitle {
  font-size: 0.9rem;
  color: #666;
  margin-top: 4px;
}

.profile-form {
  background: #fff;
  padding: 2rem;
  border-radius: 12px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
  max-width: 95%;
}

.logo-section {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.store-logo {
  width: 100px;
  height: 100px;
  border-radius: 50%;
  object-fit: cover;
  box-shadow: 0 0 6px rgba(0, 0, 0, 0.1);
}

.upload-group {
  display: flex;
  flex-direction: column;
}

.upload-label {
  font-weight: 600;
  color: #444;
  margin-bottom: 0.3rem;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.2rem 1.5rem;
}

.form-group {
  display: flex;
  flex-direction: column;
}

.form-group.full {
  grid-column: span 2;
}

label {
  font-weight: 600;
  color: #333;
  margin-bottom: 0.4rem;
}

input,
textarea {
  width: 100%;
  border: 1px solid #ddd;
  border-radius: 8px;
  padding: 0.7rem;
  font-size: 0.95rem;
  transition: border 0.3s;
}

input:focus,
textarea:focus {
  border-color: #ff4d4f;
  box-shadow: 0 0 5px rgba(255, 77, 79, 0.3);
}

.save-btn {
  margin-top: 1.5rem;
  background: #4caf50;
  color: #fff;
  padding: 0.9rem 1.5rem;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: 0.3s;
}

.save-btn:hover {
  background: #43a047;
  transform: translateY(-2px);
}

.loading {
  text-align: center;
  color: #555;
}
</style>
