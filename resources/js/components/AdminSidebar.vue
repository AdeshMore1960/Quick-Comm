<template>
  <div class="sidebar">
    <h2 class="logo">QuickComm Admin</h2>
    <ul>
      <li><router-link to="/admin/dashboard">Dashboard</router-link></li>
      <li><router-link to="/admin/products">Products</router-link></li>
      <li><router-link to="/admin/seller-request">Seller Request</router-link></li>
      <li><router-link to="/admin/orders">Orders</router-link></li>
      <li><router-link to="/admin/users">Users</router-link></li>
      <li><router-link to="/admin/ads">Ads</router-link></li>
      <li><a href="#" @click.prevent="logout">Logout</a></li>
    </ul>
  </div>
</template>

<script>
export default {
  methods: {
    logout() {
      localStorage.removeItem("token");
      localStorage.removeItem("user");
      localStorage.removeItem("role");
      this.$router.push("/login");
    }

  }
};
</script>

<style scoped>
.sidebar {
  width: 240px;
  height: 100vh;
  background: #fff;
  border-right: 1px solid #eee;
  padding: 20px;
}
.logo {
  color: #ff4d4f;
  margin-bottom: 30px;
}
ul {
  list-style: none;
  padding: 0;
}
li {
  margin: 15px 0;
}
a {
  text-decoration: none;
  color: #333;
  cursor: pointer;
}
a.router-link-exact-active {
  font-weight: bold;
  color: #ff4d4f;
}
a:hover {
  color: #ff4d4f;
}
</style>
