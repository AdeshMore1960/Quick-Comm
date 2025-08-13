import { createRouter, createWebHistory } from 'vue-router';

import Home from './pages/Home.vue';
import Login from './pages/Login.vue';
import Register from './pages/Register.vue';
import ProductList from './pages/ProductList.vue';
import ProductDetails from './pages/ProductDetails.vue';
import Cart from './pages/Cart.vue';
import Checkout from './pages/Checkout.vue';
import Payment from './pages/Payment.vue';
import AdminDashboard from './pages/AdminDashboard.vue';
import AdminProducts from './pages/AdminProducts.vue'
import AdminOrders from './pages/AdminOrders.vue'
import AdminUsers from './pages/AdminUsers.vue'

const routes = [
    {path: '/', name: 'home', component: Home},
    {path: '/login', name: 'login', component: Login},
    {path: '/register', name: 'register', component: Register},
    { path: '/products', name: 'productList', component: ProductList },
    { path: '/product/:id', name: 'productDetails', component: ProductDetails },
    { path: '/cart',  name: 'cart', component: Cart },
    { path: '/checkout',  name: 'checkout', component: Checkout },
    { path: '/payment', name: 'payment' , component: Payment },
    { path: '/admin/dashboard', component: AdminDashboard },
    { path: '/admin/products', component: AdminProducts },
    { path: '/admin/orders', component: AdminOrders },
    { path: '/admin/users', component: AdminUsers },
]

const router = createRouter({
    history: createWebHistory(),
    routes,
});

export default router;