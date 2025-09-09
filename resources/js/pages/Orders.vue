<template>
  <div class="orders-page">
    <h2>My Orders</h2>

    <div v-if="loading" class="loading">Loading orders...</div>
    <div v-else>
      <div v-if="orders.length === 0" class="no-orders">
        <p>You haven’t placed any orders yet.</p>
        <router-link to="/products" class="shop-btn">Start Shopping</router-link>
      </div>

      <div v-else class="orders-list">
        <div v-for="order in orders" :key="order.id" class="order-card">
          <div class="order-header">
            <h3>Order #{{ order.id }}</h3>
            <span class="status" :class="order.payment_status">
              {{ order.payment_status.toUpperCase() }}
            </span>
          </div>

          <p><strong>Placed On:</strong> {{ formatDate(order.created_at) }}</p>
          <p><strong>Payment Method:</strong> {{ order.payment_method || '—' }}</p>
          <p><strong>Total:</strong> ₹{{ order.total_amount }}</p>
          <p><strong>Shipping:</strong> {{ order.shipping_address }}</p>

          <div class="order-items">
            <h4>Items</h4>
            <ul>
              <li v-for="(item, i) in order.items" :key="i">
                {{ item.name }} (x{{ item.quantity }}) — ₹{{ item.price * item.quantity }}
              </li>
            </ul>
          </div>

          
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from "axios";

export default {
  name: "Orders",
  data() {
    return {
      orders: [],
      loading: true,
    };
  },
  methods: {
    async fetchOrders() {
      try {
        const res = await axios.get("/api/orders", {
          headers: { Authorization: `Bearer ${localStorage.getItem("token")}` },
        });
        this.orders = res.data;
      } catch (err) {
        console.error("❌ Failed to load orders:", err.response?.data || err.message);
      } finally {
        this.loading = false;
      }
    },
    formatDate(date) {
      return new Date(date).toLocaleDateString("en-IN", {
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      });
    },
  },
  mounted() {
    this.fetchOrders();
  },
};
</script>

<style scoped>
.orders-page {
  padding: 40px 16px;
  max-width: 900px;
  margin: auto;
}

h2 {
  text-align: center;
  color: #ff4d4f;
  margin-bottom: 30px;
}

.loading {
  text-align: center;
  font-size: 16px;
}

.no-orders {
  text-align: center;
  font-size: 16px;
  color: #555;
}

.shop-btn {
  display: inline-block;
  margin-top: 15px;
  background: #ff4d4f;
  color: #fff;
  padding: 10px 16px;
  border-radius: 6px;
  text-decoration: none;
}

.orders-list {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.order-card {
  background: #fff;
  padding: 20px;
  border-radius: 12px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}

.order-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.status {
  font-size: 14px;
  font-weight: bold;
  padding: 4px 10px;
  border-radius: 6px;
}

.status.paid {
  background: #e6ffed;
  color: #2f9e44;
}

.status.pending {
  background: #fff8e1;
  color: #f59f00;
}

.order-items {
  margin-top: 15px;
}

.order-items ul {
  padding-left: 20px;
}

.order-items li {
  font-size: 15px;
  margin-bottom: 6px;
}
</style>
