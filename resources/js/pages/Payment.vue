<template>
  <div class="payment-page">
    <h2>Payment</h2>

    <div class="payment-container">
      <!-- Payment Options -->
      <div class="payment-methods">
        <h3>Select Payment Method</h3>
        <div class="method" v-for="method in paymentMethods" :key="method.value">
          <input type="radio" :id="method.value" :value="method.value" v-model="selectedMethod" />
          <label :for="method.value">{{ method.label }}</label>
        </div>

        <!-- Payment Form -->
        <div class="payment-form" v-if="selectedMethod === 'card'">
          <h4>Card Details</h4>
          <div class="form-group">
            <label>Cardholder Name</label>
            <input type="text" v-model="card.name" required />
          </div>
          <div class="form-group">
            <label>Card Number</label>
            <input type="text" maxlength="16" v-model="card.number" required />
          </div>
          <div class="form-group">
            <label>Expiry Date</label>
            <input type="text" placeholder="MM/YY" v-model="card.expiry" required />
          </div>
          <div class="form-group">
            <label>CVV</label>
            <input type="password" maxlength="3" v-model="card.cvv" required />
          </div>
        </div>

        <div class="payment-form" v-else-if="selectedMethod === 'upi'">
          <h4>Enter UPI ID</h4>
          <div class="form-group">
            <label>UPI ID</label>
            <input type="text" placeholder="example@upi" v-model="upi.id" required />
          </div>
        </div>

        <div v-else-if="selectedMethod === 'cod'" class="cod-info">
          <p><strong>Cash on Delivery</strong> — Pay at your doorstep.</p>
        </div>

        <!-- Pay Now Button -->
        <button @click="processPayment" class="pay-btn">Pay ₹{{ totalAmount }}</button>
      </div>
    </div>
  </div>
</template>

<script>
import axios from "axios";

export default {
  name: "Payment",
  data() {
    return {
      selectedMethod: "card",
      totalAmount: 0,
      orderId: null,
      paymentMethods: [
        { label: "Credit/Debit Card", value: "card" },
        { label: "UPI", value: "upi" },
        { label: "Cash on Delivery", value: "cod" },
      ],
      card: { name: "", number: "", expiry: "", cvv: "" },
      upi: { id: "" },
    };
  },
  methods: {
    async fetchOrder() {
      this.orderId = this.$route.query.orderId;
      if (!this.orderId) return this.$router.push("/checkout");

      try {
        const res = await axios.get(`/api/orders`, {
          headers: { Authorization: `Bearer ${localStorage.getItem("token")}` },
        });

        const order = res.data.find((o) => o.id == this.orderId);

        if (order) {
          this.totalAmount = order.total_amount;
        } else {
          alert("⚠️ Order not found.");
          this.$router.push("/checkout");
        }
      } catch (err) {
        console.error("❌ Failed to load order:", err.response?.data || err.message);
        alert("Unable to fetch order. Please login again.");
        this.$router.push("/login");
      }
    }
    ,
    async processPayment() {
      try {
        await axios.post(
          `/api/payment/${this.orderId}`,
          { method: this.selectedMethod },
          { headers: { Authorization: `Bearer ${localStorage.getItem("token")}` } }
        );
        alert("✅ Payment successful!");
        this.$router.push("/orders");
      } catch (err) {
        console.error("❌ Payment failed:", err.response?.data || err.message);
        alert("Payment failed. Try again.");
      }
    },
  },
  mounted() {
    this.fetchOrder();
  },
};

</script>

<style scoped>
.payment-page {
  padding: 40px 16px;
  max-width: 700px;
  margin: auto;
}

h2 {
  text-align: center;
  color: #ff4d4f;
  margin-bottom: 30px;
}

.payment-container {
  background: white;
  padding: 30px;
  border-radius: 12px;
  box-shadow: 0 5px 18px rgba(0, 0, 0, 0.08);
}

.payment-methods h3 {
  color: #333;
  margin-bottom: 20px;
}

.method {
  display: flex;
  align-items: center;
  margin-bottom: 10px;
}

.method input[type="radio"] {
  margin-right: 10px;
  accent-color: #ff4d4f;
}

.payment-form {
  margin-top: 20px;
  border-top: 1px solid #eee;
  padding-top: 20px;
}

.form-group {
  margin-bottom: 16px;
  display: flex;
  flex-direction: column;
}

label {
  font-weight: 500;
  margin-bottom: 6px;
  color: #555;
}

input {
  padding: 10px 14px;
  border-radius: 8px;
  border: 1px solid #ddd;
  font-size: 15px;
}

.cod-info {
  margin-top: 20px;
  background: #fff5f5;
  padding: 10px 14px;
  border-radius: 8px;
  border: 1px dashed #ff4d4f;
  font-size: 15px;
}

.pay-btn {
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

.pay-btn:hover {
  background-color: #e04345;
}

@media (max-width: 600px) {
  .payment-container {
    padding: 20px;
  }
}
</style>
