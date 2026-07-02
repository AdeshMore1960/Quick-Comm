<template>
  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-12">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.16),transparent_52%)]"></div>
    <div class="pointer-events-none absolute -left-20 top-12 -z-10 h-52 w-52 rounded-full bg-sky-200/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 bottom-8 -z-10 h-56 w-56 rounded-full bg-slate-200/40 blur-3xl"></div>

    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">

      <div class="overflow-hidden rounded-[1.75rem] border border-slate-200 bg-white shadow-[0_28px_80px_-50px_rgba(15,23,42,0.4)] motion-safe:animate-fade-in">
        <div class="grid min-h-[620px] lg:grid-cols-[1.1fr_0.9fr]">
          <aside class="relative hidden overflow-hidden border-r border-slate-200 bg-gradient-to-br from-slate-100 via-white to-slate-50 p-8 lg:block xl:p-10">
            <div class="absolute -left-16 top-10 h-36 w-36 rounded-full border border-slate-300/40"></div>
            <div class="absolute bottom-12 right-8 h-20 w-20 rounded-full bg-sky-100/80 blur-sm"></div>

            <div class="relative z-10 flex h-full flex-col">
              <p class="text-xs font-semibold uppercase tracking-[0.22em] text-sky-700">Fast Comm</p>
              <h1 class="mt-5 max-w-md text-3xl font-black leading-tight tracking-tight text-slate-900 xl:text-4xl">
                Sign in and continue your shopping journey.
              </h1>
              <p class="mt-3 max-w-md text-sm leading-relaxed text-slate-600">
                Access orders, saved addresses, wishlist, and exclusive member offers in one place.
              </p>


              <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Account benefits</p>
                <div class="mt-4 space-y-3 text-sm text-slate-600">
                  <div class="flex items-start gap-3 rounded-xl bg-slate-50 px-3 py-2">
                    <span class="mt-0.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-sky-100 text-[11px] font-bold text-sky-700">1</span>
                    <p>Track current orders and past purchases in one dashboard.</p>
                  </div>
                  <div class="flex items-start gap-3 rounded-xl bg-slate-50 px-3 py-2">
                    <span class="mt-0.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-sky-100 text-[11px] font-bold text-sky-700">2</span>
                    <p>Save shipping details for faster checkout next time.</p>
                  </div>
                  <div class="flex items-start gap-3 rounded-xl bg-slate-50 px-3 py-2">
                    <span class="mt-0.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-sky-100 text-[11px] font-bold text-sky-700">3</span>
                    <p>Get early alerts for special deals and restocked products.</p>
                  </div>
                </div>
              </div>

              <div class="mt-6 grid grid-cols-3 gap-3 text-center text-xs">
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-3">
                  <p class="font-bold text-slate-800">24/7</p>
                  <p class="mt-1 text-slate-500">Support</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-3">
                  <p class="font-bold text-slate-800">Secure</p>
                  <p class="mt-1 text-slate-500">Checkout</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-3">
                  <p class="font-bold text-slate-800">Fast</p>
                  <p class="mt-1 text-slate-500">Delivery</p>
                </div>
              </div>
            </div>
          </aside>

          <main class="relative flex items-center p-5 sm:p-8 lg:p-12">
            <div class="mx-auto w-full max-w-md">
              <div class="motion-safe:animate-slide-up">
                <p class="inline-flex items-center rounded-full bg-sky-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.13em] text-sky-700">
                  Welcome back
                </p>
                <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Sign in to your account</h2>
                <p class="mt-2 text-sm text-slate-500">Manage your orders, cart, and account details.</p>
              </div>

              <form class="mt-8 space-y-5" @submit.prevent="handleLogin">
                <div class="stagger-1 motion-safe:animate-slide-up">
                  <label for="email" class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Email address</label>
                  <div class="group flex items-center rounded-xl border border-slate-300 bg-white px-3 transition focus-within:border-sky-500 focus-within:ring-4 focus-within:ring-sky-100">
                    <svg class="mr-2 h-4 w-4 text-slate-400 transition group-focus-within:text-sky-600" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                      <path d="M4 6h16v12H4V6z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                      <path d="M4 8l8 6 8-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <input
                      id="email"
                      v-model="email"
                      type="email"
                      autocomplete="email"
                      required
                      class="w-full border-0 bg-transparent py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none"
                      placeholder="you@example.com"
                    />
                  </div>
                </div>

                <div class="stagger-2 motion-safe:animate-slide-up">
                  <label for="password" class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Password</label>
                  <div class="group flex items-center rounded-xl border border-slate-300 bg-white px-3 transition focus-within:border-sky-500 focus-within:ring-4 focus-within:ring-sky-100">
                    <svg class="mr-2 h-4 w-4 text-slate-400 transition group-focus-within:text-sky-600" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                      <path d="M7 10V7a5 5 0 0110 0v3M5 10h14v10H5V10z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <input
                      id="password"
                      v-model="password"
                      :type="showPassword ? 'text' : 'password'"
                      autocomplete="current-password"
                      required
                      class="w-full border-0 bg-transparent py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none"
                      placeholder="Enter your password"
                    />
                    <button
                      type="button"
                      class="ml-2 rounded-md px-2 py-1 text-[11px] font-bold uppercase tracking-wide text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                      @click="showPassword = !showPassword"
                    >
                      {{ showPassword ? 'Hide' : 'Show' }}
                    </button>
                  </div>
                </div>

                <div class="stagger-3 flex items-center justify-between text-xs motion-safe:animate-slide-up">
                  <label class="inline-flex items-center gap-2 text-slate-600">
                    <input
                      v-model="rememberMe"
                      type="checkbox"
                      class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500"
                    />
                    Remember me
                  </label>
                  <router-link to="/forgot-password" class="font-semibold text-sky-700 hover:text-sky-900">Forgot password?</router-link>
                </div>

                <div
                  v-if="error"
                  class="stagger-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700 motion-safe:animate-slide-up"
                >
                  {{ error }}
                </div>

                <button
                  type="submit"
                  :disabled="loading"
                  class="stagger-4 flex w-full items-center justify-center rounded-xl bg-slate-900 px-4 py-3 text-sm font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60 motion-safe:animate-slide-up"
                >
                  <svg
                    v-if="loading"
                    class="mr-2 h-4 w-4 animate-spin"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                  >
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                  </svg>
                  {{ loading ? 'Signing in...' : 'Sign in' }}
                </button>

                <div class="stagger-4 flex items-center gap-3 pt-1 text-xs text-slate-400 motion-safe:animate-slide-up">
                  <span class="h-px flex-1 bg-slate-200"></span>
                  <span>or continue with</span>
                  <span class="h-px flex-1 bg-slate-200"></span>
                </div>

                <div class="stagger-4 grid grid-cols-1 gap-3 sm:grid-cols-2 motion-safe:animate-slide-up">
                  <button
                    type="button"
                    class="flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    @click="handleSocialLogin('google')"
                  >
                    <svg viewBox="0 0 24 24" class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                      <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.5 3.9-5.5 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.2.8 4 1.5l2.7-2.6C17 3.4 14.7 2.4 12 2.4 6.9 2.4 2.8 6.5 2.8 11.6S6.9 20.8 12 20.8c6.9 0 9.1-4.8 9.1-7.3 0-.5-.1-.9-.1-1.3H12z"/>
                    </svg>
                    Google
                  </button>

                  <button
                    type="button"
                    class="flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    @click="handleSocialLogin('facebook')"
                  >
                    <svg viewBox="0 0 24 24" class="h-4 w-4 text-[#1877F2]" fill="currentColor" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                      <path d="M13.5 8.5V6.8c0-.6.4-.8 1-.8h1.6V3.2h-2.2c-2.7 0-3.3 2-3.3 3.3v2h-2v2.8h2V20h2.9v-8.7h2l.3-2.8h-2.3z"/>
                    </svg>
                    Facebook
                  </button>
                </div>
              </form>

              <div class="stagger-4 mt-6 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-500 motion-safe:animate-slide-up">
                By signing in, you agree to our Terms and Privacy Policy.
              </div>

              <p class="mt-5 text-center text-sm text-slate-600">
                New customer?
                <router-link to="/register" class="font-semibold text-sky-700 hover:text-sky-900">Create an account</router-link>
              </p>
            </div>
          </main>
        </div>
      </div>

    </div>
  </section>
</template>

<style scoped>
@keyframes slideUp {
  0% {
    opacity: 0;
    transform: translateY(16px);
  }
  100% {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes fadeIn {
  0% {
    opacity: 0;
    transform: scale(0.99);
  }
  100% {
    opacity: 1;
    transform: scale(1);
  }
}

.animate-slide-up {
  animation: slideUp 700ms cubic-bezier(0.16, 1, 0.3, 1) both;
}

.animate-fade-in {
  animation: fadeIn 520ms ease both;
}

.stagger-1 {
  animation-delay: 80ms;
}

.stagger-2 {
  animation-delay: 160ms;
}

.stagger-3 {
  animation-delay: 240ms;
}

.stagger-4 {
  animation-delay: 320ms;
}

input[type="password"]::-ms-reveal,
input[type="password"]::-ms-clear {
  display: none;
}

@media (max-width: 640px) {
  .animate-slide-up {
    animation-duration: 560ms;
  }
}
</style>

<script>
import api from "../../axios";
import { clearUser, resolveUser, setUser } from "../../auth";
import loginSideImage from "../../assets/Login-page-side-image.png";
import loginSideImageFallback from "../../assets/Login-page-side-image.png";

export default {
  name: "Login",
  data() {
    return {
      sideImage: loginSideImage,
      email: "",
      password: "",
      rememberMe: false,
      showPassword: false,
      loading: false,
      error: ""
    };
  },
  methods: {
    useFallbackImage() {
      if (this.sideImage !== loginSideImageFallback) {
        this.sideImage = loginSideImageFallback;
      }
    },
    handleSocialLogin(provider) {
      window.location.href = `/auth/${provider}`;
    },
    async handleSocialCallback() {
      const socialError = typeof this.$route?.query?.social_error === "string"
        ? this.$route.query.social_error
        : "";
      const socialToken = typeof this.$route?.query?.social_token === "string"
        ? this.$route.query.social_token
        : "";

      if (!socialError && !socialToken) {
        return;
      }

      const query = { ...this.$route.query };
      delete query.social_error;
      delete query.social_token;
      this.$router.replace({ path: this.$route.path, query });

      if (socialError) {
        this.error = decodeURIComponent(socialError);
        return;
      }

      this.loading = true;
      this.error = "";

      try {
        localStorage.setItem("token", socialToken);
        const user = await resolveUser(api);

        if (!user) {
          clearUser();
          this.error = "Social login failed. Please try again.";
          return;
        }

        setUser(user);

        const replayed = await this.replayPendingCartAction();
        if (replayed) {
          return;
        }

        const redirectPath = this.resolveRedirectPath();

        if (user.role === "admin") {
          this.$router.push("/admin/dashboard");
        } else if (user.role === "seller") {
          this.$router.push("/seller/dashboard");
        } else {
          this.$router.push(redirectPath || "/products");
        }
      } catch {
        clearUser();
        this.error = "Social login failed. Please try again.";
      } finally {
        this.loading = false;
      }
    },
    async handleLogin() {
      this.loading = true;
      this.error = "";

      try {
        const response = await api.post("/login", {
          email: this.email,
          password: this.password
        });

        const { token, user } = response.data; // backend should send { token, user }

        // Persist token and populate in-memory auth state (localStorage is kept as cache)
        localStorage.setItem("token", token);
        setUser(user);

        const replayed = await this.replayPendingCartAction();
        if (replayed) {
          return;
        }

        const redirectPath = this.resolveRedirectPath();

        // Redirect based on role
        if (user.role === "admin") {
          this.$router.push("/admin/dashboard");
        }
         else if (user.role === "seller") {
          this.$router.push("/seller/dashboard");
        } else {
          this.$router.push(redirectPath || "/products");
        }
      } catch (err) {
        if (err.response?.data?.message) {
          this.error = err.response.data.message;
        } else {
          this.error = "Login failed. Please try again.";
        }
      } finally {
        this.loading = false;
      }
    },
    async replayPendingCartAction() {
      const rawIntent = localStorage.getItem("pending_cart_action");
      if (!rawIntent) {
        return false;
      }

      let intent;
      try {
        intent = JSON.parse(rawIntent);
      } catch {
        localStorage.removeItem("pending_cart_action");
        return false;
      }

      const productId = Number(intent?.product_id || 0);
      const quantity = Number(intent?.quantity || 0);

      if (productId <= 0 || quantity <= 0) {
        localStorage.removeItem("pending_cart_action");
        return false;
      }

      try {
        await api.post("/cart", {
          product_id: productId,
          quantity,
        });

        localStorage.removeItem("pending_cart_action");

        if (intent?.buy_now || intent?.go_to_cart) {
          this.$router.push({ path: "/cart", query: { buy_now: "1" } });
        } else {
          this.$router.push(this.resolveRedirectPath() || `/product/${productId}`);
        }

        return true;
      } catch (err) {
        localStorage.removeItem("pending_cart_action");
        this.error = err?.response?.data?.message || "Logged in, but we could not add the product to cart automatically.";
        return false;
      }
    },
    resolveRedirectPath() {
      const redirectPath = this.$route?.query?.redirect;
      return typeof redirectPath === "string" && redirectPath.startsWith("/")
        ? redirectPath
        : "";
    }
  },
  mounted() {
    this.handleSocialCallback();
  }
};
</script>
