<!-- AdminProducts.vue -->
<template>
  <div class="admin-layout">
    <AdminSidebar />
    <div class="main-content">
      <AdminHeader title="Manage Products" />
      <div class="product-actions">
        <button @click="openForm()">+ Add New Product</button>
      </div>

      <table class="product-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Image</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="product in products" :key="product.id">
            <td>{{ product.id }}</td>
            <td>{{ product.name }}</td>
            <td><img :src="product.image" alt="Product" class="product-image" /></td>
            <td>₹{{ product.price }}</td>
            <td>{{ product.stock }}</td>
            <td>
              <button @click="openForm(product)">Edit</button>
              <button @click="deleteProduct(product.id)">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Floating Form Modal -->
      <div class="overlay" v-if="showForm">
        <div class="form-modal">
          <h3>{{ form.id ? 'Edit Product' : 'Add Product' }}</h3>
          <form @submit.prevent="submitForm">
            <input type="text" v-model="form.name" placeholder="Product Name" required />
            <input type="text" v-model="form.image" placeholder="Image URL" required />
            <textarea v-model="form.description" placeholder="Description"></textarea>
            <input type="number" v-model="form.price" placeholder="Price" required />
            <input type="number" v-model="form.stock" placeholder="Stock" required />
            <input type="text" v-model="form.category" placeholder="Category" />
            <input type="text" v-model="form.subcategory" placeholder="Subcategory" />

            <div class="form-actions">
              <button type="submit">{{ form.id ? 'Update' : 'Add' }}</button>
              <button type="button" @click="closeForm">Cancel</button>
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
  components: {
    AdminSidebar,
    AdminHeader
  },
  data() {
    return {
      products: [],
      showForm: false,
      form: {
        id: null,
        name: '',
        image: '',
        description: '',
        price: '',
        stock: '',
        category: '',
        subcategory: ''
      }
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
        });
        if (!res.ok) throw new Error('Failed to fetch products');
        this.products = await res.json();
      } catch (err) {
        console.error(err);
      }
    },
    openForm(product = null) {
      this.form = product
        ? { ...product }
        : {
            id: null,
            name: '',
            image: '',
            description: '',
            price: '',
            stock: '',
            category: '',
            subcategory: ''
          };
      this.showForm = true;
    },
    closeForm() {
      this.showForm = false;
    },
    async submitForm() {
        try {
            const method = this.form.id ? 'PUT' : 'POST';
            const url = this.form.id
            ? `/api/admin/products/${this.form.id}`
            : '/api/admin/products';

            const res = await fetch(url, {
            method,
            headers: {
                ...this.getAuthHeaders(),
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(this.form)
            });

            const result = await res.json();
            console.log('Server response:', result);

            if (!res.ok) {
            throw new Error(result.message || 'Failed to save product');
            }

            await this.fetchProducts();
            this.closeForm();
        } catch (err) {
            console.error('Submit error:', err.message);
        }
        },
    async deleteProduct(id) {
      if (!confirm('Are you sure you want to delete this product?')) return;

      try {
        const res = await fetch(`/api/admin/products/${id}`, {
          method: 'DELETE',
          headers: this.getAuthHeaders()
        });

        if (!res.ok) throw new Error('Failed to delete product');
        await this.fetchProducts();
      } catch (err) {
        console.error(err);
      }
    },
    getAuthHeaders() {
      const token = localStorage.getItem('token'); // or sessionStorage
      return {
        Authorization: `Bearer ${token}`
      };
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
.product-actions button {
  background-color: #ff4d4f;
  color: white;
  padding: 10px 16px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-weight: bold;
  margin-top: 10px;
}

/* Table styling */
.product-table {
  width: 100%;
  border-collapse: collapse;
  background: #fff;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}
.product-table th,
.product-table td {
  padding: 12px;
  border: 1px solid #eee;
  text-align: left;
}
.product-image {
  width: 60px;
  border-radius: 4px;
  object-fit: cover;
}
.product-table tr:hover {
  background-color: #fdfdfd;
}
button {
  padding: 8px 12px;
  margin-right: 6px;
  border-radius: 5px;
  border: none;
  cursor: pointer;
}
button:last-child {
  background-color: #dc3545;
  color: white;
}
button:hover {
  opacity: 0.9;
}

/* Floating form modal */
.overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0,0,0,0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.form-modal {
  background: white;
  padding: 30px;
  width: 400px;
  border-radius: 10px;
  box-shadow: 0 0 20px rgba(0,0,0,0.2);
}

.form-modal h3 {
  margin-bottom: 20px;
  color: #333;
  font-size: 20px;
}

.form-modal form input,
.form-modal form textarea {
  width: 100%;
  padding: 10px;
  margin-bottom: 12px;
  border: 1px solid #ccc;
  border-radius: 6px;
}

.form-actions {
  display: flex;
  justify-content: space-between;
}
.form-actions button {
  flex: 1;
  margin-right: 10px;
  padding: 10px;
}
.form-actions button:last-child {
  background-color: #777;
}

</style>