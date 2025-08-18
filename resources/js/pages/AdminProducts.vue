<!-- AdminProducts.vue -->
<template>
  <div class="admin-layout">
    <AdminSidebar />
    <div class="main-content">
      <AdminHeader title="Manage Products" />

      <!-- Add Product Button -->
      <div class="product-actions">
        <button class="btn btn-primary" @click="openForm()">+ Add New Product</button>
      </div>

      <!-- Products Table -->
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
            <th>Sub Category</th>
            <th>Specifications</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="product in products" :key="product.id">
            <td>{{ product.id }}</td>
            <td>{{ product.name }}</td>
            <td>
              <img v-if="product.image" :src="product.image" alt="Product" class="product-image" />
            </td>
            <td>₹{{ product.price }}</td>
            <td>{{ product.stock }}</td>
            <td>{{ product.rating }}</td>
            <td>{{ getCategoryName(product.categoryId) }}</td>
            <td>{{ getSubcategoryName(product.categoryId, product.subcategoryId) }}</td>
            <td>
              <div v-if="product.specifications">
                <div v-for="(val, key) in product.specifications" :key="key">
                  <strong>{{ key }}:</strong> {{ val }}
                </div>
              </div>
            </td>
            <td>
              <button class="btn btn-edit" @click="openForm(product)">Edit</button>
              <button class="btn btn-delete" @click="deleteProduct(product.id)">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Floating Form Modal -->
      <div class="overlay" v-if="showForm">
        <div class="form-modal">
          <div class="modal-header">
            <h3>{{ form.id ? 'Edit Product' : 'Add Product' }}</h3>
            <button class="close-btn" @click="closeForm">&times;</button>
          </div>
          <form @submit.prevent="submitForm" class="form-content">
            <input type="text" v-model="form.name" placeholder="Product Name" required />
            <input type="text" v-model="form.image" placeholder="Image URL" required />
            <textarea v-model="form.description" placeholder="Description"></textarea>
            <input type="number" v-model.number="form.price" placeholder="Price" required />
            <input type="number" v-model.number="form.stock" placeholder="Stock" required />

            <!-- Category Selector -->
            <select v-model.number="form.categoryId" @change="onCategoryChange" required>
              <option value="" disabled>Select Category</option>
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                {{ cat.name }}
              </option>
            </select>

            <!-- Subcategory Selector -->
            <select v-model.number="form.subcategoryId" @change="onSubcategoryChange" required>
              <option value="" disabled>Select Subcategory</option>
              <option v-for="sub in selectedCategory?.subcategories || []" :key="sub.id" :value="sub.id">
                {{ sub.name }}
              </option>
            </select>

            <!-- Auto Specifications -->
            <div v-if="selectedSubcategory">
              <h4>Specifications</h4>
              <div v-for="spec in selectedSubcategory.specifications" :key="spec" class="spec-field">
                <input type="text" :placeholder="spec" v-model="form.specifications[spec]" />
              </div>
            </div>

            <input type="number" step="0.1" min="0" max="5" v-model.number="form.rating" placeholder="Rating (0-5)" />

            <div class="form-actions">
              <button type="submit" class="btn btn-primary">
                {{ form.id ? 'Update' : 'Add' }}
              </button>
              <button type="button" class="btn btn-secondary" @click="closeForm">Cancel</button>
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

export default {
  components: { AdminSidebar, AdminHeader },
  data() {
    return {
      products: [],
      showForm: false,
      categories: [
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
      ],
      form: {
        id: null,
        name: '',
        image: '',
        description: '',
        price: '',
        stock: '',
        categoryId: '',
        subcategoryId: '',
        specifications: {},
        rating: 0
      }
    }
  },
  computed: {
    selectedCategory() {
      return this.categories.find(cat => cat.id === this.form.categoryId) || null
    },
    selectedSubcategory() {
      return this.selectedCategory?.subcategories.find(sub => sub.id === this.form.subcategoryId) || null
    }
  },
  mounted() {
    this.fetchProducts()
  },
  methods: {
    async fetchProducts() {
      try {
        const res = await fetch('/api/admin/products', {
          headers: this.getAuthHeaders()
        })
        if (!res.ok) throw new Error('Failed to fetch products')

        const data = await res.json()

        // Map API snake_case → camelCase
        this.products = (data.data || []).map(p => ({
          ...p,
          categoryId: p.category_id,
          subcategoryId: p.subcategory_id
        }))
      } catch (err) {
        console.error(err)
      }
    }
    ,
    openForm(product = null) {
      if (product) {
        this.form = {
          id: product.id,
          name: product.name,
          image: product.image,
          description: product.description || '',
          price: product.price,
          stock: product.stock,
          categoryId: product.categoryId || '',
          subcategoryId: product.subcategoryId || '',
          specifications: product.specifications || {},
          rating: product.rating || 0
        }
      } else {
        this.form = {
          id: null,
          name: '',
          image: '',
          description: '',
          price: '',
          stock: '',
          categoryId: '',
          subcategoryId: '',
          specifications: {},
          rating: 0
        }
      }
      this.showForm = true
    },
    closeForm() {
      this.showForm = false
    },
    async submitForm() {
      try {
        const method = this.form.id ? 'PUT' : 'POST'
        const url = this.form.id
          ? `/api/admin/products/${this.form.id}`
          : '/api/admin/products'

        const payload = {
          ...this.form,
          category_id: this.form.categoryId,
          subcategory_id: this.form.subcategoryId
        }

        const res = await fetch(url, {
          method,
          headers: {
            ...this.getAuthHeaders(),
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify(payload)
        })

        const result = await res.json()
        if (!res.ok) throw new Error(result.message || 'Failed to save product')

        await this.fetchProducts()
        this.closeForm()
      } catch (err) {
        console.error('Submit error:', err)
        alert(err.message)
      }
    }
    ,
    async deleteProduct(id) {
      if (!confirm('Are you sure you want to delete this product?')) return

      try {
        const res = await fetch(`/api/admin/products/${id}`, {
          method: 'DELETE',
          headers: this.getAuthHeaders()
        })
        if (!res.ok) throw new Error('Failed to delete product')
        await this.fetchProducts()
      } catch (err) {
        console.error(err)
      }
    },
    getAuthHeaders() {
      const token = localStorage.getItem('token')
      return { Authorization: `Bearer ${token}` }
    },
    onCategoryChange() {
      this.form.subcategoryId = ''
      this.form.specifications = {}
    },
    onSubcategoryChange() {
      if (this.selectedSubcategory) {
        this.form.specifications = {}
        this.selectedSubcategory.specifications.forEach(spec => {
          this.form.specifications[spec] = ''
        })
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
  background: #f9f9f9;
  padding: 30px;
}

.product-actions {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 20px;
}

.btn {
  padding: 8px 14px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-weight: bold;
  margin: 5px;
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
  background: hsl(359, 100%, 65%);
  color: white;
}

.btn-secondary {
  background: #6c757d;
  color: white;
}

.btn-edit {
  background: #ffc107;
  color: black;
}

.btn-delete {
  background: #dc3545;
  color: white;
}

.btn:hover {
  opacity: 0.9;
}

/* Table styling */
.product-table {
  width: 100%;
  border-collapse: collapse;
  background: #fff;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.product-table th,
.product-table td {
  padding: 12px;
  border: 1px solid #eee;
  text-align: left;
  vertical-align: top;
}

.product-image {
  width: 60px;
  border-radius: 4px;
  object-fit: cover;
}

.product-table tr:hover {
  background-color: #fdfdfd;
}

/* Modal styling */
.overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.6);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.form-modal {
  background: white;
  padding: 24px;
  width: 100%;
  max-width: 550px;
  max-height: 90vh;
  overflow-y: auto;
  border-radius: 12px;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.25);
  animation: scaleIn 0.25s ease;
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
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
  padding: 10px 12px;
  margin-bottom: 14px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  transition: border 0.2s;
}

.form-content input:focus,
.form-content textarea:focus,
.form-content select:focus {
  border-color: #007bff;
  outline: none;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  margin-top: 10px;
}
</style>
