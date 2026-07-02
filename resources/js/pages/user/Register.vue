<template>
  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-12">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_right,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_left,rgba(148,163,184,0.16),transparent_52%)]"></div>
    <div class="pointer-events-none absolute -right-20 top-12 -z-10 h-52 w-52 rounded-full bg-sky-200/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -left-24 bottom-8 -z-10 h-56 w-56 rounded-full bg-slate-200/40 blur-3xl"></div>

    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="overflow-hidden rounded-[1.75rem] border border-slate-200 bg-white shadow-[0_28px_80px_-50px_rgba(15,23,42,0.4)]">
        <div class="grid min-h-[620px] lg:grid-cols-[1.05fr_0.95fr]">
          <aside class="relative hidden overflow-hidden border-r border-slate-200 bg-gradient-to-br from-slate-100 via-white to-slate-50 p-8 lg:block xl:p-10">
            <div class="absolute -right-16 top-10 h-36 w-36 rounded-full border border-slate-300/40"></div>
            <div class="absolute bottom-12 left-8 h-20 w-20 rounded-full bg-sky-100/80 blur-sm"></div>

            <div class="relative z-10 flex h-full flex-col">
              <p class="text-xs font-semibold uppercase tracking-[0.22em] text-sky-700">Fast Comm</p>
              <h1 class="mt-5 max-w-md text-3xl font-black leading-tight tracking-tight text-slate-900 xl:text-4xl">
                Create your account in under a minute.
              </h1>
              <p class="mt-3 max-w-md text-sm leading-relaxed text-slate-600">
                Join as a shopper or seller and start managing orders, products, and secure checkout from one dashboard.
              </p>

              <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Why register?</p>
                <div class="mt-4 space-y-3 text-sm text-slate-600">
                  <div class="flex items-start gap-3 rounded-xl bg-slate-50 px-3 py-2">
                    <span class="mt-0.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-sky-100 text-[11px] font-bold text-sky-700">1</span>
                    <p>Track orders and delivery updates in real time.</p>
                  </div>
                  <div class="flex items-start gap-3 rounded-xl bg-slate-50 px-3 py-2">
                    <span class="mt-0.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-sky-100 text-[11px] font-bold text-sky-700">2</span>
                    <p>Save your profile and checkout faster every time.</p>
                  </div>
                  <div class="flex items-start gap-3 rounded-xl bg-slate-50 px-3 py-2">
                    <span class="mt-0.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-sky-100 text-[11px] font-bold text-sky-700">3</span>
                    <p>Sell products with a dedicated seller dashboard.</p>
                  </div>
                </div>
              </div>

              <div class="mt-6 grid grid-cols-3 gap-3 text-center text-xs">
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-3">
                  <p class="font-bold text-slate-800">Secure</p>
                  <p class="mt-1 text-slate-500">Signup</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-3">
                  <p class="font-bold text-slate-800">Seller</p>
                  <p class="mt-1 text-slate-500">Ready</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-3">
                  <p class="font-bold text-slate-800">Instant</p>
                  <p class="mt-1 text-slate-500">Access</p>
                </div>
              </div>
            </div>
          </aside>

          <main class="relative flex items-center p-5 sm:p-8 lg:p-12">
            <div class="mx-auto w-full max-w-md">
              <p class="inline-flex items-center rounded-full bg-sky-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.13em] text-sky-700">
                New account
              </p>
              <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Create your account</h2>
              <p class="mt-2 text-sm text-slate-500">Set up your profile to start shopping or selling.</p>

              <form class="mt-8 space-y-4" @submit.prevent="handleRegister">
                <div>
                  <label for="name" class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Full name</label>
                  <input
                    id="name"
                    v-model="name"
                    type="text"
                    required
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-100"
                    placeholder="Enter your full name"
                  />
                  <p v-if="errors.name" class="mt-1 text-xs font-medium text-rose-600">{{ errors.name[0] }}</p>
                </div>

                <div>
                  <label for="email" class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Email address</label>
                  <input
                    id="email"
                    v-model="email"
                    type="email"
                    autocomplete="email"
                    required
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-100"
                    placeholder="you@example.com"
                  />
                  <p v-if="errors.email" class="mt-1 text-xs font-medium text-rose-600">{{ errors.email[0] }}</p>
                </div>

                <div>
                  <label for="password" class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Password</label>
                  <input
                    id="password"
                    v-model="password"
                    type="password"
                    autocomplete="new-password"
                    required
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-100"
                    placeholder="Create a strong password"
                  />
                  <div v-if="password" class="mt-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">
                    <div class="mb-2 flex items-center justify-between text-[11px] font-semibold uppercase tracking-[0.1em]">
                      <span class="text-slate-500">Password strength</span>
                      <span :class="strengthTextClass">{{ passwordStrengthLabel }}</span>
                    </div>
                    <div class="h-2 rounded-full bg-slate-200">
                      <div
                        class="h-2 rounded-full transition-all duration-300"
                        :class="strengthBarClass"
                        :style="{ width: passwordStrengthWidth }"
                      ></div>
                    </div>
                    <div class="mt-3 grid grid-cols-1 gap-1 text-xs sm:grid-cols-2">
                      <p :class="passwordChecks.minLength ? 'text-emerald-600' : 'text-slate-500'">At least 8 characters</p>
                      <p :class="passwordChecks.uppercase ? 'text-emerald-600' : 'text-slate-500'">One uppercase letter</p>
                      <p :class="passwordChecks.lowercase ? 'text-emerald-600' : 'text-slate-500'">One lowercase letter</p>
                      <p :class="passwordChecks.number ? 'text-emerald-600' : 'text-slate-500'">One number</p>
                      <p :class="passwordChecks.special ? 'text-emerald-600' : 'text-slate-500'">One special character</p>
                    </div>
                  </div>
                  <p v-if="errors.password" class="mt-1 text-xs font-medium text-rose-600">{{ errors.password[0] }}</p>
                </div>

                <div>
                  <label for="confirmPassword" class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Confirm password</label>
                  <input
                    id="confirmPassword"
                    v-model="confirmPassword"
                    type="password"
                    autocomplete="new-password"
                    required
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-100"
                    placeholder="Repeat your password"
                  />
                  <p v-if="errors.password_confirmation" class="mt-1 text-xs font-medium text-rose-600">{{ errors.password_confirmation[0] }}</p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-xs text-slate-600">
                  New accounts are created as buyer accounts. You can apply for seller access after signup from your profile navigation.
                </div>

                <button
                  type="submit"
                  :disabled="loading"
                  class="flex w-full items-center justify-center rounded-xl bg-slate-900 px-4 py-3 text-sm font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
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
                  {{ loading ? "Creating account..." : "Create account" }}
                </button>

                <p class="pt-1 text-center text-sm text-slate-600">
                  Already have an account?
                  <router-link to="/login" class="font-semibold text-sky-700 hover:text-sky-900">Sign in</router-link>
                </p>
              </form>
            </div>
          </main>
        </div>
      </div>
    </div>
  </section>
</template>

<script>
import api from "../../axios";

export default {
  name: "Register",
  data() {
    return {
      name: "",
      email: "",
      password: "",
      confirmPassword: "",
      loading: false,
      errors: {},
    };
  },
  computed: {
    passwordChecks() {
      return {
        minLength: this.password.length >= 8,
        uppercase: /[A-Z]/.test(this.password),
        lowercase: /[a-z]/.test(this.password),
        number: /\d/.test(this.password),
        special: /[^A-Za-z0-9]/.test(this.password),
      };
    },
    passwordScore() {
      return Object.values(this.passwordChecks).filter(Boolean).length;
    },
    passwordStrengthLabel() {
      if (!this.password) return "";
      if (this.passwordScore <= 2) return "Weak";
      if (this.passwordScore <= 4) return "Medium";
      return "Strong";
    },
    passwordStrengthWidth() {
      return `${(this.passwordScore / 5) * 100}%`;
    },
    strengthBarClass() {
      if (this.passwordScore <= 2) return "bg-rose-500";
      if (this.passwordScore <= 4) return "bg-amber-500";
      return "bg-emerald-500";
    },
    strengthTextClass() {
      if (this.passwordScore <= 2) return "text-rose-600";
      if (this.passwordScore <= 4) return "text-amber-600";
      return "text-emerald-600";
    },
  },
  methods: {
    async handleRegister() {
      this.loading = true;
      this.errors = {};

      try {
        const response = await api.post("/register", {
          name: this.name,
          email: this.email,
          password: this.password,
          password_confirmation: this.confirmPassword
        });

        if (response.status === 201 || response.status === 200) {
          // Redirect to login page
          this.$router.push("/login");
        }
      } catch (error) {
        if (error.response && error.response.data.errors) {
          this.errors = error.response.data.errors;
        }
      } finally {
        this.loading = false;
      }
    },
  }
};
</script>

