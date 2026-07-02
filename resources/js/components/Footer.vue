<template>
  <footer class="relative mt-10 border-t border-slate-200 bg-gradient-to-b from-slate-50 via-white to-sky-50/40">
    <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-sky-400/60 to-transparent"></div>
    <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
      <div class="rounded-3xl border border-slate-200/70 bg-white/85 p-6 shadow-sm backdrop-blur-sm sm:p-8">
        <div class="grid gap-8 md:grid-cols-2 xl:grid-cols-4">
          <section>
            <div class="mb-4 inline-flex items-center gap-2.5">
              <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-slate-900 via-slate-800 to-slate-700 text-xs font-black tracking-[0.16em] text-white shadow-md">
              FC
              </span>
              <h3 class="text-xl font-black text-slate-900">FastComm</h3>
            </div>
            <p class="max-w-sm text-sm leading-6 text-slate-600">
              Reliable ecommerce experience with secure checkout, quick delivery, and seamless order tracking.
            </p>
            <div class="mt-5 inline-flex items-center gap-2 rounded-full border border-sky-200 bg-sky-50 px-3 py-1.5 text-[11px] font-semibold uppercase tracking-[0.13em] text-sky-700">
              Secure And Fast
            </div>
          </section>

          <section>
            <h4 class="mb-3 text-sm font-bold uppercase tracking-[0.12em] text-slate-900">Shop</h4>
            <ul class="space-y-2.5 text-sm">
              <li><router-link to="/" class="group inline-flex items-center text-slate-600 transition hover:text-sky-700"><span class="mr-2 h-1.5 w-1.5 rounded-full bg-slate-300 transition group-hover:bg-sky-600"></span>Home</router-link></li>
              <li><router-link to="/products" class="group inline-flex items-center text-slate-600 transition hover:text-sky-700"><span class="mr-2 h-1.5 w-1.5 rounded-full bg-slate-300 transition group-hover:bg-sky-600"></span>Products</router-link></li>
              <li><router-link to="/cart" class="group inline-flex items-center text-slate-600 transition hover:text-sky-700"><span class="mr-2 h-1.5 w-1.5 rounded-full bg-slate-300 transition group-hover:bg-sky-600"></span>Cart</router-link></li>
              <li><router-link to="/orders" class="group inline-flex items-center text-slate-600 transition hover:text-sky-700"><span class="mr-2 h-1.5 w-1.5 rounded-full bg-slate-300 transition group-hover:bg-sky-600"></span>My Orders</router-link></li>
            </ul>
          </section>

          <section>
            <h4 class="mb-3 text-sm font-bold uppercase tracking-[0.12em] text-slate-900">Account</h4>
            <ul class="space-y-2.5 text-sm">
              <li><router-link to="/login" class="group inline-flex items-center text-slate-600 transition hover:text-sky-700"><span class="mr-2 h-1.5 w-1.5 rounded-full bg-slate-300 transition group-hover:bg-sky-600"></span>Login</router-link></li>
              <li><router-link to="/register" class="group inline-flex items-center text-slate-600 transition hover:text-sky-700"><span class="mr-2 h-1.5 w-1.5 rounded-full bg-slate-300 transition group-hover:bg-sky-600"></span>Register</router-link></li>
              <li><router-link to="/profile" class="group inline-flex items-center text-slate-600 transition hover:text-sky-700"><span class="mr-2 h-1.5 w-1.5 rounded-full bg-slate-300 transition group-hover:bg-sky-600"></span>Profile</router-link></li>
              <li><router-link to="/forgot-password" class="group inline-flex items-center text-slate-600 transition hover:text-sky-700"><span class="mr-2 h-1.5 w-1.5 rounded-full bg-slate-300 transition group-hover:bg-sky-600"></span>Reset Password</router-link></li>
            </ul>
          </section>

          <section>
            <h4 class="mb-3 text-sm font-bold uppercase tracking-[0.12em] text-slate-900">Support</h4>
            <div class="space-y-2.5 text-sm text-slate-600">
              <p class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">Email: support@fastcomm.com</p>
              <p class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">Phone: +91 98765 43210</p>
              <p class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">Hours: Mon-Sat, 9:00 AM - 8:00 PM</p>
            </div>
          </section>
        </div>

        <div class="mt-8 flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
          <p class="text-xs tracking-wide text-slate-500">Copyright {{ currentYear }} FastComm. All rights reserved.</p>
          <div class="flex items-center gap-5 text-xs font-medium">
            <router-link to="/" class="text-slate-500 transition hover:text-sky-700">Home</router-link>
            <router-link to="/products" class="text-slate-500 transition hover:text-sky-700">Products</router-link>
            <router-link to="/login" class="text-slate-500 transition hover:text-sky-700">Login</router-link>
          </div>
        </div>
      </div>
    </div>
  </footer>
</template>

<script>
export default {
  name: "Footer",
  computed: {
    currentYear() {
      return new Date().getFullYear();
    },
  },
};
</script>
