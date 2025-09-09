<template>
  <div class="admin-layout">
    <AdminSidebar />
    <div class="main-content">
      <div class="orders-container">
        <h2>All Orders</h2>

        <div v-if="loading" class="loading">Loading orders...</div>
        <div v-else>
          <table class="orders-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Customer</th>
                <th>User Email</th>
                <th>Total Amount</th>
                <th>Payment Method</th>
                <th>Status</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in orders" :key="order.id">
                <td>{{ order.id }}</td>
                <td>{{ order.customer_name }}</td>
                <td>{{ order.user?.email || 'Guest' }}</td>
                <td>₹{{ order.total_amount }}</td>
                <td>{{ order.payment_method }}</td>
                <td>
                  <span :class="['status', order.payment_status]">
                    {{ order.payment_status }}
                  </span>
                </td>
                <td>{{ new Date(order.created_at).toLocaleString() }}</td>
              </tr>
            </tbody>
          </table>

          <div v-if="orders.length === 0" class="no-orders">
            No orders found.
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from "axios";
import AdminSidebar from "@/components/AdminSidebar.vue";
import AdminHeader from "@/components/AdminHeader.vue";

export default {
  components: {
    AdminSidebar,
    AdminHeader
  },
  data() {
    return {
      orders: [],
      loading: true
    };
  },
  async mounted() {
    try {
      const res = await axios.get("http://localhost:8000/api/admin/orders", {
        headers: {
          Authorization: `Bearer ${localStorage.getItem("token")}`
        }
      });
      this.orders = res.data;
    } catch (error) {
      console.error("Error fetching orders:", error);
    } finally {
      this.loading = false;
    }
  }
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
  padding: 20px;
}
.orders-container {
  background: #fff;
  padding: 20px;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}
.orders-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 15px;
}
.orders-table th, .orders-table td {
  padding: 12px;
  border-bottom: 1px solid #eee;
  text-align: left;
}
.orders-table th {
  background: #fafafa;
}
.status {
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 13px;
  text-transform: capitalize;
}
.status.paid {
  background: #e6ffed;
  color: #007d3c;
}
.status.pending {
  background: #fff3cd;
  color: #856404;
}
.status.failed {
  background: #f8d7da;
  color: #721c24;
}
.loading {
  font-size: 16px;
  padding: 10px;
}
.no-orders {
  padding: 20px;
  text-align: center;
  color: #666;
}
</style>
