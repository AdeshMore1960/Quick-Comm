<template>
  <div class="reset-page">
    <div class="reset-container">
      <h2>Reset Your Password</h2>

      <form @submit.prevent="handleReset">
        <label for="password">New Password</label>
        <input
          type="password"
          id="password"
          v-model="password"
          required
          minlength="6"
        />

        <label for="confirm">Confirm Password</label>
        <input
          type="password"
          id="confirm"
          v-model="confirmPassword"
          required
          minlength="6"
        />

        <button type="submit" :disabled="loading">
          {{ loading ? "Resetting..." : "Reset Password" }}
        </button>

        <p v-if="message" class="message success">{{ message }}</p>
        <p v-if="error" class="message error">{{ error }}</p>
      </form>
    </div>
  </div>
</template>

<script>
import axios from "axios";

export default {
  name: "ResetPassword",
  data() {
    return {
      password: "",
      confirmPassword: "",
      loading: false,
      message: "",
      error: "",
    };
  },
  methods: {
    async handleReset() {
      this.error = "";
      this.message = "";
      this.loading = true;

      try {
        const token = this.$route.params.token; // token from URL
        await axios.post(`http://localhost:8000/api/reset-password/${token}`, {
          password: this.password,
          password_confirmation: this.confirmPassword,
        });

        this.message = "Password reset successful! Redirecting to login...";
        setTimeout(() => {
          this.$router.push("/login");
        }, 2000);
      } catch (err) {
        this.error =
          err.response?.data?.message || "Password reset failed. Try again.";
      } finally {
        this.loading = false;
      }
    },
  },
};
</script>

<style scoped>
.reset-page {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 75vh;
  background: linear-gradient(135deg, #fff 60%, #ffe6e6 100%);
  padding: 40px 16px;
}

.reset-container {
  background: #fff;
  padding: 40px;
  border-radius: 16px;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
  max-width: 400px;
  width: 100%;
  animation: fadeIn 0.7s ease-in-out;
}

h2 {
  margin-bottom: 24px;
  color: #ff4d4f;
  text-align: center;
  font-size: 26px;
}

form {
  display: flex;
  flex-direction: column;
}

label {
  margin-top: 12px;
  margin-bottom: 4px;
  font-weight: 500;
  color: #444;
}

input {
  padding: 10px 14px;
  border: 1px solid #ddd;
  border-radius: 8px;
  font-size: 15px;
  transition: 0.3s ease;
}

input:focus {
  border-color: #ff4d4f;
  outline: none;
  box-shadow: 0 0 0 2px rgba(255, 77, 79, 0.2);
}

button {
  margin-top: 20px;
  padding: 12px;
  background-color: #ff4d4f;
  color: #fff;
  border: none;
  border-radius: 10px;
  font-size: 16px;
  font-weight: bold;
  cursor: pointer;
  transition: 0.3s ease;
}

button:hover {
  background-color: #e04345;
}

.message {
  margin-top: 15px;
  text-align: center;
  font-size: 14px;
}

.message.success {
  color: #2f9e44;
}

.message.error {
  color: #d32f2f;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style>
