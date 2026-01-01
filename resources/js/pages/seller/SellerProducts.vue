<template>
  <div class="seller-dashboard">
    <SellerSidebar />

    <div class="main">
      <div class="content">
        <div class="header">
          <h2>📦 My Product Requests</h2>
          <button class="add-btn" @click="showForm = !showForm">
            {{ showForm ? 'Cancel' : '➕ Add Product Request' }}
          </button>
        </div>

        <!-- ✅ Add Request Form -->
        <form v-if="showForm" class="product-form" @submit.prevent="submitRequest">
          <div class="form-row">
            <label>Name</label>
            <input v-model="form.name" type="text" placeholder="Product name" required />
          </div>

          <div class="form-row">
            <label>Description</label>
            <textarea v-model="form.description" placeholder="Product description"></textarea>
          </div>

          <div class="form-row-grid">
            <div>
              <label>Price (₹)</label>
              <input v-model.number="form.price" type="number" min="0" required />
            </div>
            <div>
              <label>Stock</label>
              <input v-model.number="form.stock" type="number" min="1" required />

            </div>
          </div>

          <div class="form-row-grid">
            <div>
              <label>Category</label>
              <select v-model="form.category_id">
                <option value="">-- Select Category --</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                  {{ cat.name }}
                </option>
              </select>
            </div>

            <div>
              <label>Subcategory</label>
              <select v-model="form.subcategory_id">
                <option value="">-- Select Subcategory --</option>
                <option v-for="sub in filteredSubcategories" :key="sub.id" :value="sub.id">
                  {{ sub.name }}
                </option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <label>Specifications</label>
            <div class="specs">
              <div class="spec-item" v-for="(spec, i) in form.specifications" :key="i">
                <input v-model="spec.key" type="text" placeholder="Feature" style="width: 45%" />
                <input v-model="spec.value" type="text" placeholder="Detail" style="width: 45%" />
                <button type="button" class="remove" @click="removeSpec(i)">✖</button>
              </div>
              <button type="button" class="add-spec" @click="addSpec">
                ➕ Add Specification
              </button>
            </div>
          </div>

          <div class="form-row">
            <label>Image</label>
            <input type="file" @change="handleImageUpload" accept="image/*" />
          </div>

          <button type="submit" class="submit-btn">Submit Request</button>
        </form>

        <!-- 🧾 Product Requests Table -->
        <div v-if="requests.length" class="requests-table">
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
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in requests" :key="r.id">
                <td>
                  <img v-if="r.image" :src="getImageUrl(r.image)" class="thumb" alt="Product image" />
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
                  <ul v-if="r.specifications && r.specifications.length">
                    <li v-for="(spec, i) in r.specifications" :key="i">
                      <strong>{{ spec.key }}:</strong> {{ spec.value }}
                    </li>
                  </ul>
                  <span v-else>—</span>
                </td>

                <td>
                  <span :class="['status', r.status]">{{ r.status }}</span>
                </td>

                <td>₹{{ r.price }}</td>
                <td>{{ r.stock }}</td>
                <td>{{ r.admin_comment || '—' }}</td>
                <td>{{ new Date(r.created_at).toLocaleDateString() }}</td>
              </tr>
            </tbody>
          </table>

        </div>

        <p v-else class="empty">No product requests yet. Start by adding one!</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import axios from 'axios'
import SellerSidebar from '@/components/SellerSidebar.vue'

const showForm = ref(false)
const requests = ref([])

// ✅ Static categories + subcategories + specifications
const categories = ref([
  {
    id: 1,
    name: 'Electronics',
    subcategories: [
      { id: 101, name: 'Mobile Phones', specifications: ['Brand', 'RAM', 'Storage', 'Camera', 'Processor', 'Battery', 'Display Size'] },
      { id: 102, name: 'Computers', specifications: ['Brand', 'RAM', 'Storage', 'Processor', 'Graphics Card', 'Screen Size', 'Operating System'] },
      { id: 103, name: 'Smart Home Devices', specifications: ['Brand', 'Connectivity', 'Power Source', 'Compatibility', 'Voice Assistant Support'] },
      { id: 104, name: 'Televisions', specifications: ['Brand', 'Screen Size', 'Resolution', 'Smart TV', 'HDMI Ports'] },
      { id: 105, name: 'Cameras', specifications: ['Brand', 'Type', 'Resolution', 'Lens', 'Battery Life'] }
    ]
  },
  {
    id: 2,
    name: 'Fashion',
    subcategories: [
      { id: 201, name: 'Clothes', specifications: ['Gender', 'Size', 'Color', 'Material', 'Fit', 'Brand'] },
      { id: 202, name: 'Shoes', specifications: ['Gender', 'Size', 'Color', 'Material', 'Sole Type', 'Closure Type'] },
      { id: 203, name: 'Accessories', specifications: ['Type', 'Material', 'Color', 'Brand', 'Occasion'] },
      { id: 204, name: 'Watches', specifications: ['Brand', 'Display Type', 'Strap Material', 'Water Resistance'] }
    ]
  },
  {
    id: 3,
    name: 'Books',
    subcategories: [
      { id: 301, name: 'Fiction', specifications: ['Author', 'Publisher', 'Language', 'Pages', 'Genre'] },
      { id: 302, name: 'Non-fiction', specifications: ['Author', 'Publisher', 'Language', 'Pages', 'Subject'] },
      { id: 303, name: 'Educational', specifications: ['Subject', 'Grade Level', 'Author', 'Publisher'] }
    ]
  },
  {
    id: 4,
    name: 'Home & Kitchen',
    subcategories: [
      { id: 401, name: 'Furniture', specifications: ['Type', 'Material', 'Dimensions', 'Color', 'Assembly Required'] },
      { id: 402, name: 'Kitchen Appliances', specifications: ['Brand', 'Power Consumption', 'Capacity', 'Material'] },
      { id: 403, name: 'Home Decor', specifications: ['Type', 'Material', 'Color', 'Theme'] }
    ]
  },
  {
    id: 5,
    name: 'Beauty & Personal Care',
    subcategories: [
      { id: 501, name: 'Skincare', specifications: ['Skin Type', 'Ingredients', 'Form', 'Brand'] },
      { id: 502, name: 'Haircare', specifications: ['Hair Type', 'Ingredients', 'Form', 'Brand'] },
      { id: 503, name: 'Makeup', specifications: ['Type', 'Shade', 'Finish', 'Brand'] }
    ]
  },
  {
    id: 6,
    name: 'Sports & Outdoors',
    subcategories: [
      { id: 601, name: 'Fitness Equipment', specifications: ['Type', 'Material', 'Weight Capacity', 'Brand'] },
      { id: 602, name: 'Outdoor Gear', specifications: ['Type', 'Material', 'Weight Capacity', 'Brand'] }
    ]
  },
  {
    id: 7,
    name: 'Toys & Games',
    subcategories: [
      { id: 701, name: 'Educational Toys', specifications: ['Type', 'Material', 'Age Group', 'Brand'] },
      { id: 702, name: 'Board Games', specifications: ['Number of Players', 'Age Group', 'Game Duration'] },
      { id: 703, name: 'Action Figures', specifications: ['Character', 'Material', 'Height'] }
    ]
  }
])

// 🧩 Form data
const form = ref({
  name: '',
  description: '',
  price: '',
  stock: '',
  image_file: null,
  category_id: '',
  subcategory_id: '',
  specifications: []
})

// 📦 Filter subcategories dynamically based on selected category
const filteredSubcategories = computed(() => {
  const cat = categories.value.find(c => c.id === parseInt(form.value.category_id))
  return cat ? cat.subcategories : []
})

// ⚡ Auto-generate specification keys when subcategory changes
watch(() => form.value.subcategory_id, (newVal) => {
  if (!newVal) {
    form.value.specifications = []
    return
  }
  const sub = filteredSubcategories.value.find(s => s.id === parseInt(newVal))
  if (sub && sub.specifications) {
    form.value.specifications = sub.specifications.map(key => ({ key, value: '' }))
  }
})

// 📸 Handle image upload
const handleImageUpload = (e) => {
  form.value.image_file = e.target.files[0] || null
}

const addSpec = () => form.value.specifications.push({ key: '', value: '' })
const removeSpec = (i) => form.value.specifications.splice(i, 1)

// 🧾 Fetch seller’s product requests
const fetchRequests = async () => {
  try {
    const token = localStorage.getItem('token')
    if (!token) return alert('❌ Token not found. Please login again.')

    const res = await axios.get(`${import.meta.env.VITE_API_URL}/seller/product-requests`, {
      headers: { Authorization: `Bearer ${token}` }
    })
    requests.value = res.data
  } catch (err) {
    console.error(err)
    alert('❌ Failed to fetch product requests.')
  }
}

const getImageUrl = (path) => {
  if (!path) return ''
  if (path.startsWith('http')) return path
  return `${import.meta.env.VITE_API_URL.replace('/api', '')}/storage/${path}`
}

// ➕ Submit new product request
const submitRequest = async () => {
  try {
    const token = localStorage.getItem('token')
    if (!token) return alert('❌ Token not found. Please login again.')

    const formData = new FormData()

    // Append all fields safely
    for (const key in form.value) {
      if (key === 'specifications') {
        formData.append(key, JSON.stringify(form.value[key] || []))
      } else if (form.value[key] !== null && form.value[key] !== '') {
        formData.append(key, form.value[key])
      } else {
        formData.append(key, null) // ensures backend receives null instead of empty string
      }
    }

    const res = await axios.post(
      `${import.meta.env.VITE_API_URL}/seller/product-request`,
      formData,
      {
        headers: {
          Authorization: `Bearer ${token}`,
          'Content-Type': 'multipart/form-data'
        }
      }
    )

    alert(res.data.message || '✅ Product request submitted successfully!')

    // Reset form
    showForm.value = false
    form.value = {
      name: '',
      description: '',
      price: '',
      stock: '',
      image_file: null,
      category_id: '',
      subcategory_id: '',
      specifications: []
    }

    // Reset file input manually
    const fileInput = document.querySelector('input[type="file"]')
    if (fileInput) fileInput.value = ''

    // Refresh requests
    fetchRequests()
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
  }
}

onMounted(() => {
  fetchRequests()
})

</script>


<style scoped>
/* Layout */
.seller-dashboard {
  display: flex;
  min-height: 100vh;
  background: #f4f6f8;
  font-family: 'Inter', sans-serif;
}

.main {
  flex: 1;
  padding: 2rem;
}

/* Page Header */
.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #fff;
  padding: 1rem 1.5rem;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
  margin-bottom: 1.5rem;
}

.header h2 {
  font-size: 1.5rem;
  font-weight: 700;
  color: #222;
}

.add-btn {
  background: #ff4d4f;
  color: white;
  border: none;
  padding: 0.6rem 1.3rem;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.add-btn:hover {
  background: #e63946;
  transform: translateY(-2px);
}

/* Product Request Form */
.product-form {
  background: #fff;
  padding: 2rem;
  border-radius: 12px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
  animation: fadeIn 0.3s ease;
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
  margin-bottom: 1.2rem;
}

.form-row label {
  font-weight: 600;
  margin-bottom: 0.4rem;
  display: block;
  color: #333;
}

.form-row input,
.form-row textarea,
.form-row select {
  width: 100%;
  border: 1px solid #ddd;
  border-radius: 8px;
  padding: 0.7rem 0.9rem;
  font-size: 0.95rem;
  transition: border 0.3s, box-shadow 0.3s;
}

.form-row input:focus,
.form-row textarea:focus,
.form-row select:focus {
  border-color: #ff4d4f;
  box-shadow: 0 0 5px rgba(255, 77, 79, 0.3);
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

.specs {
  background: #f9f9f9;
  border: 1px solid #eee;
  padding: 1rem;
  border-radius: 8px;
}

.spec-item {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.6rem;
}

.spec-item input {
  flex: 1;
  border-radius: 6px;
  padding: 0.5rem;
  font-size: 0.9rem;
}

.add-spec {
  background: #ff4d4f;
  color: #fff;
  border: none;
  padding: 0.5rem 1rem;
  border-radius: 6px;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.25s;
}

.add-spec:hover {
  background: #e63946;
  transform: translateY(-1px);
}

.remove {
  background: #fff;
  border: 1px solid #ff4d4f;
  color: #ff4d4f;
  cursor: pointer;
  font-size: 1rem;
  padding: 0.2rem 0.5rem;
  border-radius: 6px;
  transition: all 0.2s;
}

.remove:hover {
  background: #ff4d4f;
  color: #fff;
}

/* Submit Button */
.submit-btn {
  background: #4caf50;
  color: white;
  border: none;
  padding: 0.8rem 1.5rem;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.submit-btn:hover {
  background: #43a047;
  transform: translateY(-2px);
}

/* Table Styles */
.requests-table {
  margin-top: 2rem;
  overflow-x: auto;
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
}

table {
  width: 100%;
  border-collapse: collapse;
}

th {
  background: #f8f8f8;
  font-weight: 600;
  color: #555;
  text-align: left;
  padding: 0.9rem 1rem;
}

td {
  padding: 0.85rem 1rem;
  border-bottom: 1px solid #eee;
  color: #333;
  font-size: 0.95rem;
}

tr:hover td {
  background: #fff0f0;
  transition: background 0.2s;
}

.thumb {
  width: 60px;
  height: 60px;
  border-radius: 8px;
  object-fit: cover;
  box-shadow: 0 0 6px rgba(0, 0, 0, 0.1);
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
  background: #fff5d1;
  color: #8a6d3b;
}

.status.approved {
  background: #d7f7d2;
  color: #1b5e20;
}

.status.rejected {
  background: #ffd4d4;
  color: #b71c1c;
}

/* Empty State */
.empty {
  text-align: center;
  margin-top: 3rem;
  color: #777;
  font-size: 1rem;
}

.empty::before {
  content: "🛒";
  display: block;
  font-size: 2rem;
  margin-bottom: 0.5rem;
}
</style>
