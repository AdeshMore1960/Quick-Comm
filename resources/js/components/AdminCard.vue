<template>
  <div class="card">
    <h3>{{ title }}</h3>
    <p>{{ value }}</p>
  </div>
</template>

<script>
export default {
  props: ['title', 'value']
}
</script>

<style scoped>
.card {
  background: white;
  border-radius: 12px;
  padding: 20px;
  box-shadow: 0 2px 6px rgba(0,0,0,0.05);
  width: 200px;
}
h3 {
  margin: 0;
  color: #555;
}
p {
  font-size: 24px;
  font-weight: bold;
  color: #ff4d4f;
}
</style>
