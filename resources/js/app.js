import './bootstrap';
import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import api from './axios'; // ✅ import centralized axios


// Optional: make available globally
const app = createApp(App);
app.config.globalProperties.$api = api;

app.use(router).mount('#app');
