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
import AdminProducts from './pages/AdminProducts.vue'
import AdminOrders from './pages/AdminOrders.vue'
import AdminUsers from './pages/AdminUsers.vue'
import Profile from './pages/Profile.vue';
import Orders from './pages/Orders.vue';
import ForgotPassword from './pages/ForgotPassword.vue';
import ResetPassword from './pages/ResetPassword.vue';

const routes = [
    {path: '/', name: 'home', component: Home},
    {path: '/login', name: 'login', component: Login},
    {path: '/register', name: 'register', component: Register},
    {path: '/forgot-password' , name:'forgot-password', component: ForgotPassword},
    { path: '/reset-password/:token', name: 'reset-password', component: ResetPassword },
    { path: '/profile', name: 'profile', component: Profile },
    { path: '/products', name: 'productList', component: ProductList },
    { path: '/product/:id', name: 'productDetails', component: ProductDetails },
    { path: '/cart',  name: 'cart', component: Cart },
    { path: '/checkout',  name: 'checkout', component: Checkout },
    { path: '/payment', name: 'payment' , component: Payment },
    { path: '/orders', name: 'order' , component: Orders },
    { path: '/admin/dashboard', component: AdminHome },
    { path: '/admin/products', component: AdminProducts },
    { path: '/admin/orders', component: AdminOrders },
    { path: '/admin/users', component: AdminUsers },
]

const router = createRouter({
    history: createWebHistory(),
    routes,
});

export default router;