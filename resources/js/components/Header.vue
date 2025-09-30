<template>
  <header class="header">
    <div class="logo">🛍️ Quick<span>Comm</span></div>

    <!-- Hamburger menu button -->
    <button class="menu-btn" @click="toggleMenu">
      ☰
    </button>

    <nav :class="['nav', { 'nav-open': menuOpen }]">
      <router-link to="/" @click="closeMenu">Home</router-link>
      <router-link to="/products" @click="closeMenu">Products</router-link>
      <router-link to="/orders" @click="closeMenu">My Orders</router-link>

      <!-- Show login if not logged in -->
      <router-link v-if="!isLoggedIn" to="/login" @click="closeMenu">Login</router-link>

      <!-- Show profile if logged in -->
      <router-link v-else to="/profile" @click="closeMenu">Profile</router-link>

      <router-link to="/cart" @click="closeMenu">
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
function getStoredUser() {
  try {
    const saved = localStorage.getItem("user");

    // Protect against null, empty, or the literal string "undefined"/"null"
    if (!saved || saved === "undefined" || saved === "null") {
      return null;
    }

    return JSON.parse(saved);
  } catch (e) {
    console.warn("Invalid user data in localStorage", e);
    return null;
  }
}

export default {
  name: "Header",
  data() {
    return {
      user: getStoredUser(),
      menuOpen: false,
    };
  },
  computed: {
    isLoggedIn() {
      return !!this.user;
    },
  },
  methods: {
    checkLoginStatus() {
      this.user = getStoredUser();
    },
    toggleMenu() {
      this.menuOpen = !this.menuOpen;
    },
    closeMenu() {
      this.menuOpen = false;
    },
  },
  watch: {
    $route() {
      this.checkLoginStatus();
      this.closeMenu();
    },
  },
};
</script>


<style scoped>
.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 20px;
  background-color: #ffffff;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  position: sticky;
  top: 0;
  z-index: 100;
}

.logo {
  font-size: 22px;
  font-weight: bold;
  color: #ff4d4f;
}

.logo span {
  color: #555;
}

/* Hide menu button on large screens */
.menu-btn {
  display: none;
  font-size: 26px;
  background: none;
  border: none;
  cursor: pointer;
  color: #333;
}

/* Desktop nav */
.nav {
  display: flex;
  gap: 20px;
}

.nav a {
  color: #333;
  font-weight: 500;
  text-decoration: none;
  position: relative;
  padding: 8px 4px;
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

/* Mobile styles */
@media (max-width: 768px) {
  .menu-btn {
    display: block;
  }

  .nav {
    position: absolute;
    top: 60px;
    right: 0;
    background: #fff;
    flex-direction: column;
    width: 200px;
    max-height: 0;
    overflow: hidden;
    gap: 16px;
    padding: 0;
    transition: max-height 0.3s ease;
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
  }

  .nav.nav-open {
    max-height: 300px;
    padding: 16px;
  }

  .nav a {
    padding: 10px 0;
    font-size: 16px;
  }
}
</style>
