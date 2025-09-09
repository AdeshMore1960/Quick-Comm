<template>
  <div class="forgot-page">
    <div class="forgot-container">
      <h2>Forgot Password</h2>
      <p class="subtitle">Enter your email address and we’ll send you a reset link.</p>

      <form @submit.prevent="handleForgot" class="forgot-form">
        <div class="input-group">
          <label for="email">Email Address</label>
          <input type="email" v-model="email" placeholder="Enter your email" required />
        </div>

        <button type="submit" class="btn">Send Reset Link</button>

        <p v-if="message" class="success">{{ message }}</p>
        <p v-if="error" class="error">{{ error }}</p>
      </form>
    </div>
  </div>
</template>

<script>
import axios from "axios";

export default {
  name: "ForgotPassword",
  data() {
    return {
      email: "",
      message: "",
      error: ""
    };
  },
  methods: {
    async handleForgot() {
      this.message = "";
      this.error = "";

      try {
        const res = await axios.post("http://localhost:8000/api/forgot-password", {
          email: this.email,
        });
        this.message = res.data.message;
      } catch (err) {
        this.error = err.response?.data?.message || "Something went wrong.";
      }
    },
  },
};
</script>

<style scoped>
.forgot-page {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 80vh;
  background: #f9f9f9;
  padding: 20px;
}

.forgot-container {
  background: #fff;
  padding: 40px 35px;
  border-radius: 16px;
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
  max-width: 420px;
  width: 100%;
  text-align: center;
  transition: transform 0.2s ease;
}

.forgot-container:hover {
  transform: translateY(-2px);
}

h2 {
  color: #ff4d4f;
  margin-bottom: 10px;
  font-size: 1.8rem;
}

.subtitle {
  font-size: 0.95rem;
  color: #666;
  margin-bottom: 25px;
}

.forgot-form {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.input-group {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
}

label {
  font-size: 0.9rem;
  color: #333;
  margin-bottom: 6px;
}

input {
  width: 100%;
  padding: 12px 14px;
  border: 1px solid #ddd;
  border-radius: 10px;
  font-size: 0.95rem;
  transition: border 0.2s ease, box-shadow 0.2s ease;
}

input:focus {
  outline: none;
  border-color: #ff4d4f;
  box-shadow: 0 0 6px rgba(255, 77, 79, 0.3);
}

.btn {
  background: #ff4d4f;
  color: #fff;
  padding: 12px;
  font-size: 1rem;
  border: none;
  border-radius: 10px;
  cursor: pointer;
  transition: background 0.2s ease, transform 0.1s ease;
}

.btn:hover {
  background: #e84345;
  transform: translateY(-1px);
}

.success {
  margin-top: 12px;
  color: green;
  font-size: 0.9rem;
}

.error {
  margin-top: 12px;
  color: red;
  font-size: 0.9rem;
}
</style>
