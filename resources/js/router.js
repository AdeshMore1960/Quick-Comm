import { createRouter, createWebHistory } from 'vue-router';

import Home from './pages/user/Home.vue';
import Login from './pages/user/Login.vue';
import Register from './pages/user/Register.vue';
import ProductList from './pages/user/ProductList.vue';
import ProductDetails from './pages/user/ProductDetails.vue';
import Cart from './pages/user/Cart.vue';
import Checkout from './pages/user/Checkout.vue';
import Payment from './pages/user/Payment.vue';
import Profile from './pages/user/Profile.vue';
import Orders from './pages/user/Orders.vue';
import ForgotPassword from './pages/user/ForgotPassword.vue';
import ResetPassword from './pages/user/ResetPassword.vue';

import AdminHome from './pages/admin/AdminHome.vue';
import AdminProducts from './pages/admin/AdminProducts.vue';
import AdminOrders from './pages/admin/AdminOrders.vue';
import AdminUsers from './pages/admin/AdminUsers.vue';
import AdminAds from './pages/admin/AdminAds.vue';
import AdminSellerRequest from './pages/admin/AdminSellerRequest.vue';

import SellerDashboard from './pages/seller/SellerDashboard.vue';
import SellerProducts from './pages/seller/SellerProducts.vue';
import SellerOrders from './pages/seller/SellerOrders.vue';
import SellerEarning from './pages/seller/SellerEarning.vue';
import SellerProfile from './pages/seller/SellerProfile.vue';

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
  { path: '/admin/seller-request', component: AdminSellerRequest, meta: { requiresAuth: true, requiresAdmin: true }},

   // === Seller routes ===
  { path: '/seller/dashboard', component: SellerDashboard, meta: { requiresAuth: true, requiresSeller: true } },
  { path: '/seller/products', component: SellerProducts, meta: { requiresAuth: true, requiresSeller: true } },
  { path: '/seller/orders', component: SellerOrders, meta: { requiresAuth: true, requiresSeller: true } },
  { path: '/seller/earnings', component: SellerEarning, meta: { requiresAuth: true, requiresSeller: true } },
  { path: '/seller/profile', component: SellerProfile, meta: { requiresAuth: true, requiresSeller: true } },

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

  if (to.meta.requiresSeller && user?.role !== 'seller') {
    return next({ name: 'home' });
  }

  next();
});

export default router;
