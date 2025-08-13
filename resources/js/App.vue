<template>
  <div id="app">
    <!-- Only show Header/Footer if not on admin routes -->
    <Header v-if="!isAdminRoute" />
    
    <router-view />
    
    <Footer v-if="!isAdminRoute" />
  </div>
</template>

<script>
import Header from './components/Header.vue'
import Footer from './components/Footer.vue'

export default {
  components: {
    Header,
    Footer
  },
  computed: {
    isAdminRoute() {
      return this.$route.path.startsWith('/admin')
    }
  }
}
</script>
