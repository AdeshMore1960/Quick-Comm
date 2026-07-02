<template>
  <div id="app">
    <!-- Show Header/Footer only if not on admin routes -->
    <Header v-if="!isAdminRoute" />

    <main :class="['main-content', { 'admin-shell': isAdminRoute }]">
      <router-view />
    </main>

    <Footer v-if="!isAdminRoute" />
  </div>
</template>

<script>
import Header from './components/Header.vue'
import Footer from './components/Footer.vue'

export default {
  components: { Header, Footer },
  computed: {
    isAdminRoute() {
      const path = this.$route.path || '';
      return path.startsWith('/admin') || path === '/seller' || path.startsWith('/seller/');
    }
  }
}
</script>

<style>
/* 🌍 Global styles for responsiveness */
html, body {
  margin: 0;
  padding: 0;
  font-family: "Arial", sans-serif;
  background: #fff;
  color: #333;
  max-width: 100%;
  overflow-x: hidden; /* Prevent sideways scroll on phone */
}

.main-content {
  padding: 20px;
  min-height: calc(100vh - 140px); /* leaves space for header + footer */
}

.main-content.admin-shell {
  padding: 0;
}

/* 📱 Mobile adjustments */
@media (max-width: 768px) {
  .main-content {
    padding: 12px; /* smaller padding for phones */
  }
}
</style>
