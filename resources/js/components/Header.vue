<template>
  <header class="header">
    <div class="logo">🛍️ Quick<span>Comm</span></div>
    <nav class="nav">
      <router-link to="/">Home</router-link>
      <router-link to="/products">Products</router-link>

      <!-- Show login if not logged in -->
      <router-link v-if="!isLoggedIn" to="/login">Login</router-link>

      <!-- Show profile if logged in -->
      <router-link v-else to="/profile">Profile</router-link>

      <router-link to="/cart">
        <img 
          src="https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEhN3z4RCVbFBiEqeUi6SEh9jDhZz4oCYDu_dH6o1Dc4APt6yppeVOAsuU5L7C1E6ywRySNBmWkCRVQuApN4_CZjKhuXRnmMTx2pjIJgMDJoJ4Ol5ZR-FH3QRVZwDIbhf5TPOlxnvF7kgqg_vagMEUj1zoKwwRXEqOzuulMnz2YGyQUgqabcr6EWhIsqtmY/s1600/cart.png" 
          width="27px" 
          height="27px"
        />
      </router-link>
    </nav>
  </header>
</template>

<script>
export default {
  name: "Header",
  data() {
    return {
      isLoggedIn: !!localStorage.getItem("token"), // ✅ set immediately
    };
  },
  methods: {
    checkLoginStatus() {
      this.isLoggedIn = !!localStorage.getItem("token");
    },
  },
  watch: {
    $route() {
      this.checkLoginStatus(); // Update login status when route changes
    },
  },
};
</script>


<style scoped>
.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 40px;
  background-color: #ffffff;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  position: sticky;
  top: 0;
  z-index: 100;
}

.logo {
  font-size: 26px;
  font-weight: bold;
  color: #ff4d4f;
}

.logo span {
  color: #555;
}

.nav {
  display: flex;
  gap: 24px;
}

.nav a {
  color: #333;
  font-weight: 500;
  text-decoration: none;
  position: relative;
  padding-bottom: 4px;
  margin-top: 3px;
}

.nav a::after {
  content: '';
  position: absolute;
  width: 0%;
  height: 2px;
  background: #ff4d4f;
  left: 0;
  bottom: 0;
  transition: 0.3s ease;
}

.nav a:hover::after {
  width: 100%;
}
</style>
