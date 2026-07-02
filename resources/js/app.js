import './bootstrap';
import '../css/app.css';
import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import api from './axios';
import { resolveUser } from './auth';


// Optional: make available globally
const app = createApp(App);
app.config.globalProperties.$api = api;

// Warm up in-memory role from the server on page load.
// The router guard will await this same promise if navigation fires before it resolves.
resolveUser(api);

app.use(router).mount('#app');
