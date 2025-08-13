<template>
  <div class="admin-header">
    <h1>{{ title }}</h1>
  </div>
</template>

<script>
export default {
  props: {
    title: String
  }
}
</script>

<style scoped>
.admin-header {
  background: #fff;
  padding: 20px;
  border-bottom: 1px solid #eee;
  box-shadow: 0 2px 4px rgba(0,0,0,0.04);
}
h1 {
  margin: 0;
  color: #333;
}
</style>
