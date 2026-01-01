<template>
  <div class="register-page">
    <div class="register-container">
      <h2>Create Account on <span>QuickComm</span></h2>
      <form @submit.prevent="handleRegister">
        <label for="name">Full Name</label>
        <input type="text" id="name" v-model="name" />
        <p v-if="errors.name" class="error">{{ errors.name[0] }}</p>

        <label for="email">Email</label>
        <input type="email" id="email" v-model="email" />
        <p v-if="errors.email" class="error">{{ errors.email[0] }}</p>

        <label for="password">Password</label>
        <input type="password" id="password" v-model="password" />
        <p v-if="errors.password" class="error">{{ errors.password[0] }}</p>

        <label for="confirmPassword">Confirm Password</label>
        <input type="password" id="confirmPassword" v-model="confirmPassword" />
        <p v-if="errors.password_confirmation" class="error">{{ errors.password_confirmation[0] }}</p>

        <label>Register As:</label>
        <select v-model="role">
          <option value="user">User</option>
          <option value="seller">Seller</option>
        </select>

        <button type="submit">Register</button>

        <p class="login-link">
          Already have an account? <router-link to="/login">Login here</router-link>
        </p>
      </form>
    </div>
  </div>
</template>

<style scoped>
.register-page {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 85vh;
  background: linear-gradient(135deg, #fff 60%, #ffe6e6 100%);
  padding: 40px 16px;
}

.register-container {
  background: #fff;
  padding: 40px;
  border-radius: 16px;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
  max-width: 450px;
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

select{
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

.login-link {
  text-align: center;
  margin-top: 20px;
  font-size: 14px;
}

.login-link a {
  color: #ff4d4f;
  text-decoration: none;
  font-weight: 500;
}

.login-link a:hover {
  text-decoration: underline;
}

.error {
  color: red;
  font-size: 0.85rem;
  margin-top: 4px;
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
  data() {
    return {
      name: "",
      email: "",
      password: "",
      confirmPassword: "",
      errors: {}
    };
  },
  methods: {
    async handleRegister() {
      try {
        const response = await api.post("/register", {
          name: this.name,
          email: this.email,
          password: this.password,
          password_confirmation: this.confirmPassword,
          role: this.role
        });

        if (response.status === 201 || response.status === 200) {
          // Redirect to login page
          this.$router.push("/login");
        }
      } catch (error) {
        if (error.response && error.response.data.errors) {
          this.errors = error.response.data.errors;
        }
      }
    }
  }
};
</script>

