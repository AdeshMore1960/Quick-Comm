<template>
  <div class="admin-dashboard">
    <AdminSidebar />

    <div class="admin-content">
      <h1 class="page-title">Manage Users</h1>

      <div v-if="loading" class="loading">Loading users...</div>
      <div v-else class="table-container">
        <table class="users-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Address</th>
              <th>City</th>
              <th>State</th>
              <th>Country</th>
              <th>Postal Code</th>
              <th>Role</th>
              <th>Status</th>
              <th class="actions-col">Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr v-for="user in users" :key="user.id">
              <td>{{ user.id }}</td>
              <td>{{ user.name }}</td>
              <td>{{ user.email }}</td>
              <td>{{ user.phone || '-' }}</td>
              <td>{{ user.address || '-' }}</td>
              <td>{{ user.city || '-' }}</td>
              <td>{{ user.state || '-' }}</td>
              <td>{{ user.country || '-' }}</td>
              <td>{{ user.postal_code || '-' }}</td>
              <td>
                <span :class="['badge', user.role === 'admin' ? 'badge-admin' : 'badge-user']">
                  {{ user.role }}
                </span>
              </td>
              <td>
                <span :class="['status', user.is_banned ? 'inactive' : 'active']">
                  {{ user.is_banned ? 'Banned' : 'Active' }}
                </span>
              </td>
              <td class="actions">
                <button class="btn-edit" @click="editUser(user)">✏️</button>
                <button class="btn-delete" @click="deleteUser(user.id)">🗑️</button>
                <button class="btn-ban" v-if="!user.is_banned" @click="banUser(user.id)">🚫</button>
                <button class="btn-unban" v-else @click="unbanUser(user.id)">✅</button>
              </td>
            </tr>
          </tbody>

        </table>

        <!-- Edit User Modal -->
        <div v-if="showModal" class="modal-backdrop">
          <div class="modal">
            <h3>Edit User</h3>
            <form @submit.prevent="updateUser">
              <label>Name:</label>
              <input v-model="selectedUser.name" type="text" />

              <label class="full">Email:</label>
              <input v-model="selectedUser.email" type="email" class="full" />

              <label>Phone:</label>
              <input v-model="selectedUser.phone" type="text" />

              <label>Role:</label>
              <select v-model="selectedUser.role">
                <option value="user">User</option>
                <option value="admin">Admin</option>
              </select>

              <label>Gender:</label>
              <select v-model="selectedUser.gender">
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="other">Other</option>
              </select>

              <label>DOB:</label>
              <input v-model="selectedUser.dob" type="date" />

              <label class="full">Address:</label>
              <input v-model="selectedUser.address" type="text" class="full" />


              <label>City:</label>
              <input v-model="selectedUser.city" type="text" />

              <label>State:</label>
              <input v-model="selectedUser.state" type="text" />

              <label>Country:</label>
              <input v-model="selectedUser.country" type="text" />

              <label>Postal Code:</label>
              <input v-model="selectedUser.postal_code" type="text" />

              <div class="modal-buttons">
                <button type="button" @click="showModal = false">Cancel</button>
                <button type="submit">Save</button>
              </div>
            </form>
          </div>

        </div>
      </div>

      <div v-if="error" class="error">{{ error }}</div>
    </div>
  </div>
</template>

<script>
import AdminSidebar from "@/components/AdminSidebar.vue";

export default {
  components: { AdminSidebar },
  data() {
    return {
      users: [],
      loading: false,
      error: null,
      showModal: false,
      selectedUser: null
    };
  },
  mounted() {
    this.fetchUsers();
  },
  methods: {
    async fetchUsers() {
      this.loading = true;
      this.error = null;
      try {
        const token = localStorage.getItem("token");
        const res = await fetch("http://localhost:8000/api/admin/users", {
          headers: { Authorization: `Bearer ${token}` }
        });
        if (!res.ok) throw new Error("Failed to fetch users");
        this.users = await res.json();
      } catch (err) {
        this.error = err.message;
      } finally {
        this.loading = false;
      }
    },
    editUser(user) {
      this.selectedUser = { ...user }; // clone user so table doesn’t update live
      this.showModal = true;
    },
    async deleteUser(id) {
      if (!confirm("Are you sure you want to delete this user?")) return;
      const token = localStorage.getItem("token");
      await fetch(`http://localhost:8000/api/admin/users/${id}`, {
        method: "DELETE",
        headers: { Authorization: `Bearer ${token}` }
      });
      this.fetchUsers();
    },
    async banUser(id) {
      const token = localStorage.getItem("token");
      await fetch(`http://localhost:8000/api/admin/users/${id}/ban`, {
        method: "POST",
        headers: { Authorization: `Bearer ${token}` }
      });
      this.fetchUsers();
    },
    async unbanUser(id) {
      const token = localStorage.getItem("token");
      await fetch(`http://localhost:8000/api/admin/users/${id}/unban`, {
        method: "POST",
        headers: { Authorization: `Bearer ${token}` }
      });
      this.fetchUsers();
    },
    async updateUser() {
      try {
        const token = localStorage.getItem("token");
        const res = await fetch(`http://localhost:8000/api/admin/users/${this.selectedUser.id}`, {
          method: "PUT",
          headers: {
            "Content-Type": "application/json",
            Authorization: `Bearer ${token}`
          },
          body: JSON.stringify(this.selectedUser)
        });

        if (!res.ok) throw new Error("Failed to update user");

        const data = await res.json();
        alert(data.message);
        this.showModal = false; // close modal
        this.fetchUsers();      // refresh users
      } catch (err) {
        this.error = err.message;
      }
    }


  }
};
</script>

<style scoped>
.admin-dashboard {
  display: flex;
  background: #f4f6f8;
  min-height: 100vh;
}

.admin-content {
  flex: 1;
  padding: 20px;
}

.page-title {
  font-size: 24px;
  font-weight: bold;
  margin-bottom: 20px;
}

.table-container {
  background: white;
  padding: 15px;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  overflow-x: auto;
}

.users-table {
  width: 100%;
  border-collapse: collapse;
}

.users-table th,
.users-table td {
  padding: 12px;
  text-align: left;
}

.users-table th {
  background-color: #ff4d4f;
  color: white;
}

.users-table tr {
  border-bottom: 1px solid #f0f0f0;
}

.users-table tr:hover {
  background-color: #fff4f4;
}

.badge {
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: bold;
  text-transform: capitalize;
}

.badge-admin {
  background: #ffe58f;
  color: #ad6800;
}

.badge-user {
  background: #d6f5d6;
  color: #135200;
}

.status {
  padding: 4px 8px;
  border-radius: 12px;
  font-size: 12px;
  font-weight: 600;
}

.status.active {
  background: #e6ffed;
  color: #08981f;
}

.status.inactive {
  background: #fff2e8;
  color: #d4380d;
}

.actions-col {
  text-align: center;
}

.actions button {
  border: none;
  background: transparent;
  cursor: pointer;
  font-size: 16px;
  margin: 0 4px;
}

.btn-edit:hover {
  color: #1890ff;
}

.btn-delete:hover {
  color: red;
}

.btn-ban:hover {
  color: orange;
}

.btn-unban:hover {
  color: green;
}

.loading {
  font-size: 16px;
  color: #888;
}

.error {
  color: red;
  margin-top: 15px;
}

/* === Modal Backdrop === */
.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.55);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 20px;
}

/* === Modal Box === */
.modal {
  background: #fff;
  border-radius: 12px;
  width: 100%;
  max-width: 700px;
  padding: 25px 30px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
  animation: fadeIn 0.25s ease-in-out;
}

/* Title */
.modal h3 {
  margin-bottom: 20px;
  font-size: 22px;
  font-weight: 700;
  color: #222;
  border-bottom: 1px solid #eee;
  padding-bottom: 10px;
}

/* === Form Grid === */
.modal form {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.modal form label {
  font-size: 13px;
  font-weight: 600;
  color: #444;
  margin-bottom: 6px;
  display: block;
}

.modal form input,
.modal form select {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #ddd;
  border-radius: 8px;
  font-size: 14px;
  background: #fff;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.modal form input:focus,
.modal form select:focus {
  border-color: #ff4d4f;
  box-shadow: 0 0 0 3px rgba(255, 77, 79, 0.15);
  outline: none;
}

/* Make some inputs span full width */
.modal form .full {
  grid-column: span 2;
}

/* === Buttons === */
.modal-buttons {
  grid-column: span 2;
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  margin-top: 10px;
}

.modal-buttons button {
  padding: 10px 18px;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  border: none;
  transition: background 0.2s ease-in-out;
}

/* Cancel button */
.modal-buttons button[type="button"] {
  background: #f5f5f5;
  color: #444;
  border: 1px solid #ddd;
}
.modal-buttons button[type="button"]:hover {
  background: #ebebeb;
}

/* Save button */
.modal-buttons button[type="submit"] {
  background: linear-gradient(90deg, #ff4d4f, #ff7875);
  color: #fff;
}
.modal-buttons button[type="submit"]:hover {
  background: linear-gradient(90deg, #e5393d, #ff4d4f);
}

/* === Animation === */
@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

</style>
