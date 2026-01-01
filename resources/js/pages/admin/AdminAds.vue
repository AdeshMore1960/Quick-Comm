<template>
  <div class="admin-layout">
    <AdminSidebar />
    <div class="main-content">
      <AdminHeader title="Manage Ads" />

      <div class="actions">
        <button class="btn btn-primary" @click="openForm()">+ New Ad</button>
      </div>

      <div v-if="loading" class="loading">Loading ads...</div>

      <div v-else class="ad-list">
        <table class="ads-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Type</th>
              <th>Title</th>
              <th>Product</th>
              <th>Image</th>
              <th>Bid</th>
              <th>Priority</th>
              <th>Tagline</th>
              <th>Offer Price</th>
              <th>Starts At</th>
              <th>Ends At</th>
              <th>Active</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="ad in ads" :key="ad.id">
              <td>{{ ad.id }}</td>
              <td>{{ ad.type }}</td>
              <td>{{ ad.title }}</td>
              <td>{{ ad.product?.name || '-' }}</td>
              <td>
                <img v-if="ad.image" :src="ad.image" class="thumb" />
              </td>
              <td>₹{{ ad.bid }}</td>
              <td>{{ ad.priority }}</td>
              <td>{{ ad.tagline || '-' }}</td>
              <td>₹{{ ad.offer_price || '-' }}</td>
              <td>{{ ad.starts_at ? new Date(ad.starts_at).toLocaleString() : '-' }}</td>
              <td>{{ ad.ends_at ? new Date(ad.ends_at).toLocaleString() : '-' }}</td>
              <td>
                <input type="checkbox" :checked="ad.is_active" @change="toggleActive(ad)" />
              </td>
              <td class="actions">
                <button @click="edit(ad)">Edit</button>
                <button @click="destroy(ad.id)">Delete</button>
              </td>
            </tr>
          </tbody>
        </table>

        <div v-if="ads.length === 0" class="no-ads">No ads yet.</div>
      </div>

      <!-- modal -->
      <div v-if="showForm" class="overlay">
        <div class="modal">
          <h3>{{ form.id ? 'Edit Ad' : 'Create Ad' }}</h3>
          <form @submit.prevent="submit">
            <label>Type</label>
            <select v-model="form.type">
              <option value="banner">Banner</option>
              <option value="product">Product</option>
            </select>

            <label>Title</label>
            <input v-model="form.title" />

            <label>Product ID (optional)</label>
            <input type="number" v-model.number="form.product_id" />

            <label>Image URL</label>
            <input v-model="form.image" placeholder="https://..." />

            <label>Target URL</label>
            <input v-model="form.target_url" placeholder="https://..." />

            <label>Bid (₹)</label>
            <input type="number" step="0.01" v-model.number="form.bid" />

            <label>Priority (higher shows first)</label>
            <input type="number" v-model.number="form.priority" />

            <label>Tagline</label>
            <input v-model="form.tagline" placeholder="Short tagline" />

            <label>Offer Price (₹)</label>
            <input type="number" step="0.01" v-model.number="form.offer_price" />

            <label>Start At</label>
            <input type="datetime-local" v-model="form.starts_at" />

            <label>End At</label>
            <input type="datetime-local" v-model="form.ends_at" />

            <label>Active</label>
            <input type="checkbox" v-model="form.is_active" />

            <div class="modal-actions">
              <button type="button" @click="closeForm">Cancel</button>
              <button type="submit" class="btn btn-primary">{{ form.id ? 'Update' : 'Create' }}</button>
            </div>
          </form>
        </div>
      </div>

    </div>
  </div>
</template>

<script>
import AdminSidebar from '@/components/AdminSidebar.vue'
import AdminHeader from "@/components/AdminHeader.vue";
import api from "../../axios";

export default {
  name: 'AdminAds',
  components: { AdminSidebar, AdminHeader },
  data() {
    return {
      ads: [],
      loading: false,
      showForm: false,
      form: {
        id: null,
        type: 'banner',
        title: '',
        tagline: '', 
        product_id: null,
        image: '',
        target_url: '',
        bid: 0,
        priority: 0,
        offer_price: 0,
        starts_at: '',
        ends_at: '',
        is_active: false,
      }
    };
  },
  mounted() {
    this.fetch();
  },
  methods: {
    getHeaders() {
      return { Authorization: `Bearer ${localStorage.getItem('token')}` };
    },
    async fetch() {
      this.loading = true;
      try {
        const res = await api.get('/admin/ads', { headers: this.getHeaders() });
        this.ads = res.data || [];
      } catch (err) {
        console.error('Failed to load ads', err);
      } finally {
        this.loading = false;
      }
    },
    openForm() {
      this.resetForm();
      this.showForm = true;
    },
    closeForm() {
      this.showForm = false;
    },
    resetForm() {
      this.form = {
        id: null,
        type: 'banner',
        title: '',
        tagline: '', 
        product_id: null,
        image: '',
        target_url: '',
        bid: 0,
        priority: 0,
        offer_price: 0,
        starts_at: '',
        ends_at: '',
        is_active: false,
      };
    },
    // helper: convert a server datetime into a datetime-local value (YYYY-MM-DDTHH:MM)
    toLocalDateTimeInput(dt) {
      if (!dt) return '';
      const d = new Date(dt);
      if (isNaN(d)) return '';
      const pad = (n) => String(n).padStart(2, '0');
      return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
    },
    edit(ad) {
      this.form = {
        ...this.form,
        id: ad.id,
        type: ad.type,
        title: ad.title,
        tagline: ad.tagline || '',  
        product_id: ad.product_id,
        image: ad.image,
        target_url: ad.target_url,
        bid: ad.bid,
        offer_price: ad.offer_price || 0,
        priority: ad.priority,
        starts_at: this.toLocalDateTimeInput(ad.starts_at),
        ends_at: this.toLocalDateTimeInput(ad.ends_at),
        is_active: !!ad.is_active,
      };
      this.showForm = true;
    },
    async submit() {
      try {
        const formatDateTime = dt => dt ? dt.replace('T', ' ') : null;

        // Auto-fill required fields
        let payload = {
          type: this.form.type || 'banner',
          title: this.form.title?.trim() || 'Untitled Ad',
          tagline: this.form.tagline?.trim() || null,  
          product_id: this.form.product_id || null,
          image: this.form.image?.trim() || null,
          target_url: this.form.target_url?.trim() || null,
          bid: this.form.bid || 0,
          offer_price: this.form.offer_price || null,   
          priority: this.form.priority || 0,
          starts_at: formatDateTime(this.form.starts_at),
          ends_at: formatDateTime(this.form.ends_at),
          is_active: !!this.form.is_active,
        };


        // Ensure required fields for product ads
        if (payload.type === 'product') {
          if (!payload.product_id) {
            alert('Product ads must have a valid Product ID.');
            return;
          }
        }

        // Ensure required fields for banner ads
        if (payload.type === 'banner') {
          if (!payload.image && !payload.target_url) {
            alert('Banner ads must have at least an Image URL or a Target URL.');
            return;
          }
        }

        let res;
        if (this.form.id) {
          res = await api.put(`/admin/ads/${this.form.id}`, payload, { headers: this.getHeaders() });
        } else {
          res = await api.post(`/admin/ads`, payload, { headers: this.getHeaders() });
        }

        await this.fetch();
        this.closeForm();

      } catch (err) {
        if (err.response && err.response.status === 422) {
          console.log('Full validation response:', err.response.data);
          const messages = Object.values(err.response.data.errors).flat().join('\n');
          alert('Validation failed:\n' + messages);
        } else {
          console.error('Save failed', err);
          alert('Failed to save ad');
        }
      }
    }

    ,
    async destroy(id) {
      if (!confirm('Delete this ad?')) return;
      try {
        await api.delete(`/admin/ads/${id}`, { headers: this.getHeaders() });
        await this.fetch();
      } catch (err) {
        console.error('Delete failed', err);
      }
    },
    async toggleActive(ad) {
      try {
        if (ad.is_active) {
          await api.post(`/admin/ads/${ad.id}/deactivate`, {}, { headers: this.getHeaders() });
        } else {
          await api.post(`/admin/ads/${ad.id}/activate`, {}, { headers: this.getHeaders() });
        }
        await this.fetch();
      } catch (err) {
        console.error('Toggle active failed', err);
      }
    },
  },
};
</script>


<style scoped>
.admin-layout {
  display: flex;
}

.main-content {
  flex: 1;
  background: #f9f9f9;
  min-height: 100vh;
}

.actions {
  display: flex;
  justify-content: flex-end;
  padding: 12px 20px;
}

.btn {
  padding: 8px 12px;
  border-radius: 8px;
  background: #ff4d4f;
  color: white;
  border: none;
}

.ads-table {
  width: 100%;
  border-collapse: collapse;
}

.ads-table th,
.ads-table td {
  padding: 10px;
  border-bottom: 1px solid #eee;
  text-align: left;
  vertical-align: middle;
}

.thumb {
  width: 80px;
  height: 48px;
  object-fit: cover;
  border-radius: 6px;
}

.overlay {
  position: fixed;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 0, 0, 0.5);
  z-index: 1000;
}

.modal {
  background: white;
  padding: 18px;
  border-radius: 10px;
  width: 100%;
  max-width: 680px;
  max-height: 90vh; 
  overflow-y: auto; 
}

.modal input,
.modal select {
  width: 100%;
  padding: 8px 10px;
  margin-bottom: 8px;
  border-radius: 6px;
  border: 1px solid #ddd;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

.no-ads {
  padding: 20px;
  text-align: center;
  color: #666;
}

.loading {
  padding: 16px;
}
</style>
