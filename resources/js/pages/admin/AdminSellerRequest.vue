<template>
  <div class="admin-layout">
    <AdminSidebar />

    <div class="main-content">
      <AdminHeader title="Seller Product Requests" />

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
            <th>Action</th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="(req, index) in requests" :key="req.id">
            <td>{{ index + 1 }}</td>

            <td>
              <strong>{{ req.name }}</strong>
              <p class="muted">{{ req.description || '—' }}</p>

              <small v-if="req.product_id" class="linked">
                Linked Product ID: {{ req.product_id }}
              </small>
            </td>

            <td>
              {{ req.seller?.name || `Seller #${req.seller_id}` }}
            </td>

            <td>₹{{ req.price }}</td>
            <td>{{ req.stock }}</td>

            <td>
              <span class="badge" :class="req.status">
                {{ req.status }}
              </span>
            </td>

            <td>{{ formatDate(req.created_at) }}</td>

            <td>
              <button class="btn btn-view" @click="openModal(req)">
                Review
              </button>
            </td>
          </tr>

          <tr v-if="!requests.length">
            <td colspan="8" class="empty">No seller requests found</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- REVIEW MODAL -->
    <div v-if="showModal" class="overlay">
      <div class="modal">
        <header class="modal-header">
          <h3>Review Product Request</h3>
          <button class="close-btn" @click="closeModal">✕</button>
        </header>

        <div class="modal-body">
          <img
            v-if="selected.image"
            :src="imageUrl(selected.image)"
            @error="$event.target.style.display='none'"
            class="preview-img"
          />

          <p><strong>Name:</strong> {{ selected.name }}</p>
          <p><strong>Description:</strong> {{ selected.description }}</p>
          <p><strong>Price:</strong> ₹{{ selected.price }}</p>
          <p><strong>Stock:</strong> {{ selected.stock }}</p>

          <p v-if="selected.product_id" class="warning">
            ⚠ This request is already linked to a product.
            Approving again will update the existing product.
          </p>

          <h4>Specifications</h4>
          <ul v-if="hasSpecs">
            <li v-for="(spec, index) in selected.specifications" :key="index">
              <strong>{{ spec.key || 'Spec' }}:</strong>
              {{ spec.value || spec }}
            </li>
          </ul>

          <p v-else class="muted">No specifications provided</p>

          <textarea
            v-model="adminComment"
            placeholder="Admin comment (optional)"
          />

          <div class="actions">
            <button
              class="btn btn-success"
              :disabled="loading || selected.status === 'approved'"
              @click="updateStatus('approved')"
            >
              {{ selected.product_id ? 'Update Product' : 'Approve & Create Product' }}
            </button>

            <button
              class="btn btn-danger"
              :disabled="loading || selected.status === 'rejected'"
              @click="updateStatus('rejected')"
            >
              Reject
            </button>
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
      showModal: false,
      selected: {},
      adminComment: '',
      loading: false,
    }
  },

  computed: {
    hasSpecs() {
      return (
        Array.isArray(this.selected.specifications) &&
        this.selected.specifications.length > 0
      )
    }
  },

  mounted() {
    this.fetchRequests()
  },

  methods: {
    async fetchRequests() {
      try {
        const res = await api.get('/admin/product-requests')
        this.requests = res.data
      } catch (e) {
        alert('Failed to load product requests')
      }
    },

    openModal(req) {
      this.selected = { ...req }
      this.adminComment = req.admin_comment || ''
      this.showModal = true
    },

    closeModal() {
      this.showModal = false
      this.selected = {}
      this.adminComment = ''
    },

    async updateStatus(status) {
      if (!confirm(`Are you sure you want to ${status} this request?`)) return

      this.loading = true
      try {
        await api.put(`/admin/product-requests/${this.selected.id}/status`, {
          status,
          admin_comment: this.adminComment
        })

        alert(`Request ${status} successfully`)
        this.closeModal()
        await this.fetchRequests()
      } catch (e) {
        alert('Something went wrong while updating status')
      } finally {
        this.loading = false
      }
    },

    imageUrl(path) {
      if (!path) return ''
      return path.startsWith('http')
        ? path
        : `${import.meta.env.VITE_API_URL}/storage/${path}`
    },

    formatDate(date) {
      return new Date(date).toLocaleDateString('en-IN')
    }
  }
}
</script>

<style scoped>
.admin-layout {
  display: flex;
}

.main-content {
  flex: 1;
  background: #f5f6fa;
  padding: 30px;
}

.request-table {
  width: 100%;
  background: #fff;
  border-collapse: collapse;
  border-radius: 10px;
  overflow: hidden;
}

.request-table th {
  background: #f1f3f5;
  text-transform: uppercase;
  font-size: 12px;
}

.request-table th,
.request-table td {
  padding: 14px;
  border-bottom: 1px solid #eee;
}

.request-table tr:hover {
  background: #fafafa;
}

.muted {
  font-size: 13px;
  color: #777;
}

.linked {
  display: block;
  margin-top: 4px;
  font-size: 12px;
  color: #007bff;
}

.badge {
  padding: 5px 12px;
  border-radius: 20px;
  font-size: 12px;
  text-transform: capitalize;
}

.badge.pending { background: #fff3cd; color: #856404; }
.badge.approved { background: #d4edda; color: #155724; }
.badge.rejected { background: #f8d7da; color: #721c24; }

.btn {
  padding: 7px 14px;
  border-radius: 6px;
  border: none;
  font-weight: 600;
  cursor: pointer;
}

.btn-view { background: #007bff; color: #fff; }
.btn-success { background: #28a745; color: #fff; }
.btn-danger { background: #dc3545; color: #fff; }

.overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.6);
  display: flex;
  align-items: center;
  justify-content: center;
}

.modal {
  background: #fff;
  width: 540px;
  max-height: 90vh;
  overflow-y: auto;
  border-radius: 14px;
  padding: 20px;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.close-btn {
  background: transparent;
  border: none;
  font-size: 18px;
  cursor: pointer;
}

.preview-img {
  width: 100%;
  max-height: 220px;
  object-fit: cover;
  border-radius: 10px;
  margin-bottom: 12px;
}

.warning {
  background: #fff3cd;
  padding: 10px;
  border-radius: 8px;
  margin: 10px 0;
  font-size: 13px;
}

textarea {
  width: 100%;
  min-height: 80px;
  margin-top: 10px;
  padding: 10px;
}

.actions {
  display: flex;
  justify-content: space-between;
  margin-top: 15px;
}

.empty {
  text-align: center;
  padding: 20px;
  color: #999;
}
</style>
