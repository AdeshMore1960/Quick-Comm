<template>
  <aside class="sidebar">
    <div class="logo">QuickComm Seller</div>
    <nav>
      <router-link to="/seller/dashboard" class="link" active-class="active">
        🏠 Dashboard
      </router-link>
      <router-link to="/seller/products" class="link" active-class="active">
        📦 My Products
      </router-link>
      <router-link to="/seller/orders" class="link" active-class="active">
        🛍️ Orders
      </router-link>
      <router-link to="/seller/earnings" class="link" active-class="active">
        💰 Earnings
      </router-link>
      <router-link to="/seller/profile" class="link" active-class="active">
        ⚙️ Profile
      </router-link>
    </nav>
  </aside>
</template>

<style scoped>
.sidebar {
  width: 220px;
  height: 100vh;
  background: #fff;
  box-shadow: 2px 0 5px rgba(0,0,0,0.1);
  padding: 1.5rem;
  /* position: fixed; */
  transition: width 0.3s;
}
.logo {
  font-weight: bold;
  color: #ff4d4f;
  font-size: 1.4rem;
  margin-bottom: 2rem;
}
.link {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  color: #333;
  text-decoration: none;
  padding: 12px 10px;
  border-radius: 8px;
  transition: all 0.3s;
  margin-bottom: 5px;
}
.link:hover, .active {
  background: #ffeded;
  color: #ff4d4f;
  font-weight: 600;
}
</style>
