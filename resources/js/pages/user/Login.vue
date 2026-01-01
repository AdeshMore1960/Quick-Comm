<template>
  <div class="login-page">
    <div class="login-container">
      <h2>Login to Quick<span>Comm</span></h2>
      <form @submit.prevent="handleLogin">
        <label for="email">Email</label>
        <input type="email" id="email" v-model="email" required />

        <label for="password">Password</label>
        <input type="password" id="password" v-model="password" required />

        <button type="submit">Login</button>

        <p class="forgot-password">
          <router-link to="/forgot-password">Forgot your password?</router-link>
        </p>

        <p class="register-link">
          New to QuickComm? <router-link to="/register">Create an account</router-link>
        </p>
      </form>
    </div>
  </div>
</template>

<style scoped>
.login-page {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 75vh;
  background: linear-gradient(135deg, #fff 60%, #ffe6e6 100%);
  padding: 40px 16px;
}

.login-container {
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
  font-size: 28px;
}

h2 span {
  color: #333;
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

.register-link {
  text-align: center;
  margin-top: 20px;
  font-size: 14px;
}

.register-link a {
  color: #ff4d4f;
  text-decoration: none;
  font-weight: 500;
}

.register-link a:hover {
  text-decoration: underline;
}

.forgot-password {
  text-align: center;
  margin-top: 12px;
}

.forgot-password a {
  color: #555;
  font-size: 13px;
  text-decoration: none;
}

.forgot-password a:hover {
  text-decoration: underline;
  color: #ff4d4f;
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

<script>
import api from "../../axios";

export default {
  name: "Login",
  data() {
    return {
      email: "",
      password: "",
      loading: false,
      error: ""
    };
  },
  methods: {
    async handleLogin() {
      this.loading = true;
      this.error = "";

      try {
        const response = await api.post("/login", {
          email: this.email,
          password: this.password
        });

        const { token, user } = response.data; // backend should send { token, user }

        // Save token + user in localStorage
        localStorage.setItem("token", token);
        localStorage.setItem("user", JSON.stringify(user));

        // Redirect based on role
        if (user.role === "admin") {
          this.$router.push("/admin/dashboard");
        } 
         else if (user.role === "seller") {
          this.$router.push("/seller/dashboard");
        } else {
          this.$router.push("/products");
        }
      } catch (err) {
        if (err.response?.data?.message) {
          this.error = err.response.data.message;
        } else {
          this.error = "Login failed. Please try again.";
        }
      } finally {
        this.loading = false;
      }
    }
  }
};
</script>
