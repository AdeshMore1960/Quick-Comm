/* This code snippet is setting up Vue Router with route protection for authentication and admin
access. Here's a breakdown of what it does: */
/* Vue Router setup with route protection (auth & admin) */
import { createRouter, createWebHistory } from 'vue-router';

import Home from './pages/Home.vue';
import Login from './pages/Login.vue';
import Register from './pages/Register.vue';
import ProductList from './pages/ProductList.vue';
import ProductDetails from './pages/ProductDetails.vue';
import Cart from './pages/Cart.vue';
import Checkout from './pages/Checkout.vue';
import Payment from './pages/Payment.vue';
import AdminHome from './pages/AdminHome.vue';
import AdminProducts from './pages/AdminProducts.vue';
import AdminOrders from './pages/AdminOrders.vue';
import AdminUsers from './pages/AdminUsers.vue';
import AdminAds from './pages/AdminAds.vue';
import Profile from './pages/Profile.vue';
import Orders from './pages/Orders.vue';
import ForgotPassword from './pages/ForgotPassword.vue';
import ResetPassword from './pages/ResetPassword.vue';

const routes = [
  { path: '/', name: 'home', component: Home },
  { path: '/login', name: 'login', component: Login },
  { path: '/register', name: 'register', component: Register },
  { path: '/forgot-password', name: 'forgot-password', component: ForgotPassword },
  { path: '/reset-password/:token', name: 'reset-password', component: ResetPassword },

  // === Authenticated user routes ===
  { path: '/profile', name: 'profile', component: Profile, meta: { requiresAuth: true } },
  { path: '/orders', name: 'orders', component: Orders, meta: { requiresAuth: true } },
  { path: '/cart', name: 'cart', component: Cart, meta: { requiresAuth: true } },
  { path: '/checkout', name: 'checkout', component: Checkout, meta: { requiresAuth: true } },
  { path: '/payment', name: 'payment', component: Payment, meta: { requiresAuth: true } },

  // === Public product browsing ===
  { path: '/products', name: 'productList', component: ProductList },
  { path: '/product/:id', name: 'productDetails', component: ProductDetails },

  // === Admin routes ===
  { path: '/admin/dashboard', component: AdminHome, meta: { requiresAuth: true, requiresAdmin: true } },
  { path: '/admin/products', component: AdminProducts, meta: { requiresAuth: true, requiresAdmin: true } },
  { path: '/admin/orders', component: AdminOrders, meta: { requiresAuth: true, requiresAdmin: true } },
  { path: '/admin/users', component: AdminUsers, meta: { requiresAuth: true, requiresAdmin: true } },
  { path: '/admin/ads', component: AdminAds, meta: { requiresAuth: true, requiresAdmin: true } },

  // fallback
  { path: '/:pathMatch(.*)*', redirect: '/' }
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

// === Router Guards ===
router.beforeEach((to, from, next) => {
  const token = localStorage.getItem('token');
  let user = null;
    try {
    user = JSON.parse(localStorage.getItem("user")) || null;
    } catch (e) {
    user = null;
    }

  if (to.meta.requiresAuth && !token) {
    // not logged in → redirect to login
    return next({ name: 'login' });
  }

  if (to.meta.requiresAdmin && user?.role !== 'admin') {
    // logged in but not admin → redirect to home
    return next({ name: 'home' });
  }

  next();
});

export default router;
