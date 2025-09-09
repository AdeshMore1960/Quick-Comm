<template>
  <div class="checkout-page">
    <h2>Checkout</h2>

    <div class="checkout-container">
      <!-- Billing Details -->
      <div class="billing-section">
        <h3>Billing Information</h3>
        <form @submit.prevent="submitOrder">
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" v-model="form.fullName" required />
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" v-model="form.email" required />
          </div>
          <div class="form-group">
            <label>Phone Number</label>
            <input type="tel" v-model="form.phone" required />
          </div>
          <div class="form-group">
            <label>Shipping Address</label>
            <textarea v-model="form.address" rows="3" required></textarea>
          </div>
          <button type="submit" class="place-order-btn">Place Order</button>
        </form>
      </div>

      <!-- Order Summary -->
      <div class="summary-section">
        <h3>Order Summary</h3>
        <div v-for="(item, index) in cartItems" :key="index" class="summary-item">
          <span>{{ item.product.name }} × {{ item.quantity }}</span>
          <span>₹{{ item.product.price * item.quantity }}</span>
        </div>
        <div class="summary-total">
          <strong>Total:</strong>
          <strong>₹{{ totalAmount }}</strong>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from "axios";

export default {
  name: "Checkout",
  data() {
    return {
      form: {
        fullName: "",
        email: "",
        phone: "",
        address: "",
      },
      cartItems: [],
    };
  },
  computed: {
    totalAmount() {
      return this.cartItems.reduce(
        (sum, item) => sum + item.product.price * item.quantity,
        0
      );
    },
  },
  methods: {
    async fetchCart() {
      try {
        const res = await axios.get("/api/cart", {
          headers: { Authorization: `Bearer ${localStorage.getItem("token")}` },
        });
        this.cartItems = res.data.items;
      } catch (err) {
        console.error("❌ Failed to load cart:", err);
      }
    },
    async submitOrder() {
  try {
    const res = await axios.post(
      "/api/checkout",
      this.form,
      { headers: { Authorization: `Bearer ${localStorage.getItem("token")}` } }
    );

    const orderId = res.data.order.id;
    this.$router.push({ path: "/payment", query: { orderId } });
  } catch (err) {
    console.error("❌ Checkout failed:", err.response?.data || err.message);
    alert("Failed to place order. Try again.");
  }
}

    ,
  },
  mounted() {
    this.fetchCart();
  },
};
</script>


<style scoped>
.checkout-page {
  padding: 40px 16px;
  max-width: 1200px;
  margin: auto;
}

h2 {
  text-align: center;
  margin-bottom: 30px;
  color: #ff4d4f;
}

.checkout-container {
  display: flex;
  flex-wrap: wrap;
  gap: 40px;
  justify-content: space-between;
}

.billing-section,
.summary-section {
  flex: 1 1 45%;
  background-color: white;
  padding: 30px;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
}

h3 {
  margin-bottom: 20px;
  color: #333;
}

.form-group {
  margin-bottom: 16px;
  display: flex;
  flex-direction: column;
}

label {
  margin-bottom: 6px;
  font-weight: 500;
  color: #555;
}

input,
textarea {
  padding: 10px 14px;
  border: 1px solid #ddd;
  border-radius: 8px;
  font-size: 15px;
}

.summary-item {
  display: flex;
  justify-content: space-between;
  margin-bottom: 10px;
  font-size: 15px;
}

.summary-total {
  display: flex;
  justify-content: space-between;
  font-size: 17px;
  margin-top: 15px;
  padding-top: 10px;
  border-top: 1px solid #eee;
}

.place-order-btn {
  margin-top: 20px;
  width: 100%;
  background-color: #ff4d4f;
  color: white;
  padding: 12px;
  border: none;
  font-weight: bold;
  font-size: 16px;
  border-radius: 8px;
  cursor: pointer;
  transition: background 0.3s ease;
}

.place-order-btn:hover {
  background-color: #e04345;
}

@media (max-width: 768px) {
  .checkout-container {
    flex-direction: column;
  }

  .billing-section,
  .summary-section {
    flex: 1 1 100%;
  }
}
</style>
