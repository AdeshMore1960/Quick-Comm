<template>
  <div class="admin-layout">
    <AdminSidebar />

    <div class="main-content">
      <AdminHeader title="Manage Users" subtitle="Review accounts, update roles, and handle bans from one place." />

      <div class="page-shell">
        <section class="hero-card">
          <div>
            <p class="eyebrow">User administration</p>
            <h2>Users</h2>
            <p class="hero-copy">Search the user base, filter by role or status, and open a profile panel before editing.</p>
          </div>

          <div class="hero-actions">
            <input v-model.trim="searchTerm" type="search" class="search-input" placeholder="Search name, email, phone, city" />
            <select v-model="roleFilter" class="filter-select">
              <option value="all">All roles</option>
              <option value="user">User</option>
              <option value="admin">Admin</option>
              <option value="seller">Seller</option>
            </select>
            <select v-model="statusFilter" class="filter-select">
              <option value="all">All status</option>
              <option value="active">Active</option>
              <option value="banned">Banned</option>
            </select>
          </div>
        </section>

        <section class="stats-grid">
          <article class="stat-card">
            <span>Total Users</span>
            <strong>{{ userStats.total }}</strong>
          </article>
          <article class="stat-card emerald">
            <span>Active</span>
            <strong>{{ userStats.active }}</strong>
          </article>
          <article class="stat-card rose">
            <span>Banned</span>
            <strong>{{ userStats.banned }}</strong>
          </article>
          <article class="stat-card amber">
            <span>Admins</span>
            <strong>{{ userStats.admins }}</strong>
          </article>
        </section>

        <div v-if="error" class="alert error">{{ error }}</div>

        <div v-if="loading" class="loading-card">
          <div class="loading-line w-36"></div>
          <div class="loading-line w-24"></div>
          <div class="loading-block"></div>
        </div>

        <div v-else-if="filteredUsers.length" class="table-wrap">
          <table class="users-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>User</th>
                <th>Contact</th>
                <th>Location</th>
                <th>Role</th>
                <th>Status</th>
                <th>Joined</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="user in filteredUsers" :key="user.id">
                <td>#{{ user.id }}</td>
                <td>
                  <div class="user-cell">
                    <strong>{{ user.name }}</strong>
                    <span>{{ user.email }}</span>
                  </div>
                </td>
                <td>
                  <div class="muted-grid">
                    <span>{{ user.phone || 'No phone' }}</span>
                    <small v-if="user.gender || user.dob">{{ user.gender || 'Gender n/a' }}<template v-if="user.gender && user.dob"> · </template>{{ user.dob ? formatDate(user.dob) : '' }}</small>
                  </div>
                </td>
                <td>
                  <div class="muted-grid">
                    <span>{{ formatLocation(user) }}</span>
                    <small>{{ user.postal_code || 'Postal code n/a' }}</small>
                  </div>
                </td>
                <td><span class="badge" :class="user.role === 'admin' ? 'badge-admin' : user.role === 'seller' ? 'badge-seller' : 'badge-user'">{{ user.role }}</span></td>
                <td><span class="status" :class="user.is_banned ? 'inactive' : 'active'">{{ user.is_banned ? 'Banned' : 'Active' }}</span></td>
                <td>{{ formatDate(user.created_at) }}</td>
                <td>
                  <div class="row-actions">
                    <button class="btn btn-view" @click="openProfile(user)">View</button>
                    <button class="btn btn-edit" @click="editUser(user)">Edit</button>
                    <button class="btn btn-danger" @click="deleteUser(user.id)">Delete</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <section v-else class="empty-state">
          <h3>No users found</h3>
          <p>Try clearing the filters or search by a different field.</p>
        </section>
      </div>

      <div v-if="showModal" class="overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <div>
              <p class="eyebrow">{{ modalMode === 'edit' ? 'Edit user' : 'User profile' }}</p>
              <h3>{{ selectedUser?.name || 'User details' }}</h3>
              <p class="modal-copy">{{ selectedUser?.email || 'No email available' }}</p>
            </div>
            <button class="close-btn" type="button" @click="closeModal">&times;</button>
          </div>

          <div class="modal-body" v-if="selectedUser">
            <div class="profile-grid">
              <div class="profile-card">
                <span>Role</span>
                <strong>{{ selectedUser.role }}</strong>
              </div>
              <div class="profile-card">
                <span>Status</span>
                <strong>{{ selectedUser.is_banned ? 'Banned' : 'Active' }}</strong>
              </div>
              <div class="profile-card">
                <span>Joined</span>
                <strong>{{ formatDate(selectedUser.created_at) }}</strong>
              </div>
              <div class="profile-card">
                <span>Banned At</span>
                <strong>{{ selectedUser.banned_at ? formatDate(selectedUser.banned_at) : '—' }}</strong>
              </div>
            </div>

            <div class="detail-block">
              <span>Contact</span>
              <p>{{ selectedUser.phone || 'No phone provided' }}</p>
            </div>
            <div class="detail-block">
              <span>Address</span>
              <p>{{ formatAddress(selectedUser) }}</p>
            </div>

            <form v-if="modalMode === 'edit'" class="edit-form" @submit.prevent="updateUser">
              <div class="field-grid">
                <div>
                  <label>Name</label>
                  <input v-model.trim="selectedUser.name" type="text" required />
                </div>
                <div>
                  <label>Email</label>
                  <input v-model.trim="selectedUser.email" type="email" required />
                </div>
              </div>

              <div class="field-grid">
                <div>
                  <label>Phone</label>
                  <input v-model.trim="selectedUser.phone" type="text" />
                </div>
                <div>
                  <label>Role</label>
                  <select v-model="selectedUser.role">
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                    <option value="seller">Seller</option>
                  </select>
                </div>
              </div>

              <div class="field-grid">
                <div>
                  <label>Gender</label>
                  <select v-model="selectedUser.gender">
                    <option value="">Select gender</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="other">Other</option>
                  </select>
                </div>
                <div>
                  <label>DOB</label>
                  <input v-model="selectedUser.dob" type="date" />
                </div>
              </div>

              <label>Address</label>
              <input v-model.trim="selectedUser.address" type="text" />

              <div class="field-grid">
                <div>
                  <label>City</label>
                  <input v-model.trim="selectedUser.city" type="text" />
                </div>
                <div>
                  <label>State</label>
                  <input v-model.trim="selectedUser.state" type="text" />
                </div>
              </div>

              <div class="field-grid">
                <div>
                  <label>Country</label>
                  <input v-model.trim="selectedUser.country" type="text" />
                </div>
                <div>
                  <label>Postal Code</label>
                  <input v-model.trim="selectedUser.postal_code" type="text" />
                </div>
              </div>

              <div class="modal-actions">
                <button type="button" class="btn btn-secondary" @click="closeModal">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Saving...' : 'Save changes' }}</button>
              </div>
            </form>

            <div v-else class="modal-actions modal-actions-end">
              <button type="button" class="btn btn-secondary" @click="closeModal">Close</button>
              <button v-if="selectedUser.is_banned" type="button" class="btn btn-success" :disabled="saving" @click="unbanUser(selectedUser.id)">
                {{ saving ? 'Processing...' : 'Unban user' }}
              </button>
              <button v-else type="button" class="btn btn-warning" :disabled="saving" @click="banUser(selectedUser.id)">
                {{ saving ? 'Processing...' : 'Ban user' }}
              </button>
              <button type="button" class="btn btn-edit" @click="startEditFromProfile">Edit profile</button>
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
import api from '../../axios'

export default {
  components: { AdminSidebar, AdminHeader },
  data() {
    return {
      users: [],
      loading: false,
      saving: false,
      error: '',
      searchTerm: '',
      roleFilter: 'all',
      statusFilter: 'all',
      showModal: false,
      modalMode: 'profile',
      selectedUser: null
    }
  },
  computed: {
    filteredUsers() {
      const search = String(this.searchTerm || '').toLowerCase().trim()
      const roleFilter = String(this.roleFilter || 'all').toLowerCase()
      const statusFilter = String(this.statusFilter || 'all').toLowerCase()

      return this.users.filter((user) => {
        const role = String(user.role || '').toLowerCase()
        const matchesRole = roleFilter === 'all' || role === roleFilter
        const matchesStatus =
          statusFilter === 'all' ||
          (statusFilter === 'active' && !user.is_banned) ||
          (statusFilter === 'banned' && !!user.is_banned)

        if (!matchesRole || !matchesStatus) return false
        if (!search) return true

        const haystack = [
          user.name,
          user.email,
          user.phone,
          user.address,
          user.city,
          user.state,
          user.country,
          user.postal_code
        ]
          .filter(Boolean)
          .join(' ')
          .toLowerCase()

        return haystack.includes(search)
      })
    },
    userStats() {
      const list = Array.isArray(this.users) ? this.users : []
      return {
        total: list.length,
        active: list.filter((user) => !user.is_banned).length,
        banned: list.filter((user) => !!user.is_banned).length,
        admins: list.filter((user) => String(user.role || '').toLowerCase() === 'admin').length
      }
    }
  },
  mounted() {
    this.fetchUsers()
  },
  methods: {
    async fetchUsers() {
      this.loading = true
      this.error = ''
      try {
        const res = await api.get('/admin/users', {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` }
        })
        const payload = res?.data
        this.users = Array.isArray(payload) ? payload : Array.isArray(payload?.data) ? payload.data : []
      } catch (err) {
        console.error('Failed to load users', err)
        this.error = err?.response?.data?.message || err.message || 'Unable to load users right now.'
      } finally {
        this.loading = false
      }
    },
    async openProfile(user) {
      this.error = ''
      try {
        const res = await api.get(`/admin/users/${user.id}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` }
        })
        this.selectedUser = res?.data || { ...user }
      } catch (err) {
        console.error('Failed to load user profile', err)
        this.selectedUser = { ...user }
      }
      this.modalMode = 'profile'
      this.showModal = true
    },
    async editUser(user) {
      this.error = ''
      this.modalMode = 'edit'
      this.selectedUser = { ...user }
      this.showModal = true
      try {
        const res = await api.get(`/admin/users/${user.id}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` }
        })
        this.selectedUser = { ...this.selectedUser, ...(res?.data || {}) }
      } catch (err) {
        console.error('Failed to load editable user', err)
      }
    },
    startEditFromProfile() {
      if (!this.selectedUser) return
      this.modalMode = 'edit'
    },
    closeModal() {
      this.showModal = false
      this.modalMode = 'profile'
      this.selectedUser = null
      this.saving = false
    },
    async deleteUser(id) {
      if (!confirm('Are you sure you want to delete this user?')) return
      this.error = ''
      try {
        await api.delete(`/admin/users/${id}`, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` }
        })
        await this.fetchUsers()
        if (this.selectedUser?.id === id) this.closeModal()
      } catch (err) {
        console.error('Delete user failed', err)
        this.error = err?.response?.data?.message || 'Failed to delete user.'
      }
    },
    async banUser(id) {
      if (!confirm('Ban this user?')) return
      this.saving = true
      this.error = ''
      try {
        await api.post(`/admin/users/${id}/ban`, {}, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` }
        })
        await this.fetchUsers()
        if (this.selectedUser?.id === id) {
          this.selectedUser = { ...this.selectedUser, is_banned: true }
          if (this.modalMode === 'profile') this.selectedUser.is_banned = true
        }
      } catch (err) {
        console.error('Ban user failed', err)
        this.error = err?.response?.data?.message || 'Failed to ban user.'
      } finally {
        this.saving = false
      }
    },
    async unbanUser(id) {
      if (!confirm('Unban this user?')) return
      this.saving = true
      this.error = ''
      try {
        await api.post(`/admin/users/${id}/unban`, {}, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` }
        })
        await this.fetchUsers()
        if (this.selectedUser?.id === id) {
          this.selectedUser = { ...this.selectedUser, is_banned: false, banned_at: null }
        }
      } catch (err) {
        console.error('Unban user failed', err)
        this.error = err?.response?.data?.message || 'Failed to unban user.'
      } finally {
        this.saving = false
      }
    },
    async updateUser() {
      if (!this.selectedUser?.id) return
      this.saving = true
      this.error = ''
      try {
        const payload = {
          name: this.selectedUser.name,
          email: this.selectedUser.email,
          phone: this.selectedUser.phone,
          role: this.selectedUser.role,
          gender: this.selectedUser.gender,
          dob: this.selectedUser.dob,
          address: this.selectedUser.address,
          city: this.selectedUser.city,
          state: this.selectedUser.state,
          country: this.selectedUser.country,
          postal_code: this.selectedUser.postal_code
        }

        const res = await api.put(`/admin/users/${this.selectedUser.id}`, payload, {
          headers: { Authorization: `Bearer ${localStorage.getItem('token')}` }
        })

        alert(res.data.message || 'User updated successfully')
        await this.fetchUsers()
        this.closeModal()
      } catch (err) {
        console.error('Update user failed', err)
        this.error = err?.response?.data?.message || err.message || 'Failed to update user.'
      } finally {
        this.saving = false
      }
    },
    formatDate(value) {
      if (!value) return '—'
      const parsed = new Date(value)
      if (Number.isNaN(parsed.getTime())) return '—'
      return parsed.toLocaleDateString('en-IN', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
      })
    },
    formatLocation(user) {
      const parts = [user.city, user.state, user.country].filter(Boolean)
      return parts.length ? parts.join(', ') : 'Location n/a'
    },
    formatAddress(user) {
      const parts = [user.address, user.city, user.state, user.country, user.postal_code].filter(Boolean)
      return parts.length ? parts.join(', ') : 'Address not available'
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

.hero-card h2,
.modal-header h3 {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 900;
  color: #0f172a;
}

.hero-copy,
.modal-copy {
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
.edit-form input,
.edit-form select,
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
.edit-form input:focus,
.edit-form select:focus,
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

.stat-card.emerald strong {
  color: #15803d;
}

.stat-card.rose strong {
  color: #be123c;
}

.stat-card.amber strong {
  color: #b45309;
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

.users-table {
  width: 100%;
  min-width: 1100px;
  border-collapse: collapse;
}

.users-table th,
.users-table td {
  padding: 0.85rem 0.95rem;
  border-bottom: 1px solid #edf2f7;
  text-align: left;
  vertical-align: top;
}

.users-table th {
  position: sticky;
  top: 0;
  background: #f8fafc;
  color: #475569;
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  z-index: 1;
}

.users-table tbody tr:hover {
  background: #f8fafc;
}

.user-cell,
.muted-grid {
  display: grid;
  gap: 0.2rem;
}

.user-cell strong,
.muted-grid span {
  color: #0f172a;
}

.muted-grid small,
.muted {
  color: #64748b;
  font-size: 0.82rem;
}

.badge,
.status {
  display: inline-flex;
  align-items: center;
  padding: 0.35rem 0.7rem;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}

.badge-admin {
  background: #fef3c7;
  color: #92400e;
}

.badge-user {
  background: #dcfce7;
  color: #166534;
}

.badge-seller {
  background: #e0f2fe;
  color: #0369a1;
}

.status.active {
  background: #dcfce7;
  color: #166534;
}

.status.inactive {
  background: #fee2e2;
  color: #991b1b;
}

.row-actions {
  display: flex;
  gap: 0.45rem;
  flex-wrap: wrap;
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

.btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
  transform: none;
}

.btn-view {
  background: #0f172a;
  color: #fff;
}

.btn-edit {
  background: #eff6ff;
  color: #1d4ed8;
}

.btn-danger {
  background: #fee2e2;
  color: #991b1b;
}

.btn-warning {
  background: #ffedd5;
  color: #9a3412;
}

.btn-success {
  background: #dcfce7;
  color: #166534;
}

.empty-state {
  border: 1px dashed #cbd5e1;
  border-radius: 1rem;
  background: rgba(255, 255, 255, 0.8);
  padding: 2rem 1rem;
  text-align: center;
}

.empty-state h3 {
  margin: 0;
  font-size: 1.1rem;
  color: #0f172a;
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
  max-width: 860px;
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

.profile-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem;
}

.profile-card,
.detail-block {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #f8fafc;
  padding: 0.9rem;
}

.profile-card span,
.detail-block span,
.edit-form label {
  display: block;
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #64748b;
}

.profile-card strong,
.detail-block p {
  display: block;
  margin-top: 0.3rem;
  color: #0f172a;
}

.detail-block {
  margin-top: 0.8rem;
}

.edit-form {
  margin-top: 0.95rem;
  display: grid;
  gap: 0.85rem;
}

.field-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.7rem;
  margin-top: 0.25rem;
  flex-wrap: wrap;
}

.modal-actions-end {
  padding-top: 0.5rem;
}

@media (max-width: 1024px) {
  .field-grid,
  .profile-grid {
    grid-template-columns: 1fr;
  }

  .hero-actions {
    min-width: 100%;
  }
}

@media (max-width: 900px) {
  .page-shell,
  .main-content {
    padding: 1rem;
  }

  .stats-grid {
    grid-template-columns: 1fr;
  }

  .row-actions {
    min-width: 220px;
  }
}
</style>
