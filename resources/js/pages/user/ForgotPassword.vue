<template>
  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-12">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.16),transparent_52%)]"></div>
    <div class="pointer-events-none absolute -left-20 top-12 -z-10 h-52 w-52 rounded-full bg-sky-200/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 bottom-8 -z-10 h-56 w-56 rounded-full bg-slate-200/40 blur-3xl"></div>

    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="mx-auto max-w-lg overflow-hidden rounded-[1.75rem] border border-slate-200 bg-white shadow-[0_28px_80px_-50px_rgba(15,23,42,0.4)] xl:max-w-2xl">
        <div class="grid min-h-[520px] 2xl:grid-cols-[0.95fr_1.05fr]">
          <aside class="relative hidden overflow-hidden border-r border-slate-200 bg-gradient-to-br from-slate-100 via-white to-slate-50 p-8 2xl:block">
            <div class="absolute -left-16 top-10 h-36 w-36 rounded-full border border-slate-300/40"></div>
            <div class="absolute bottom-12 right-8 h-20 w-20 rounded-full bg-sky-100/80 blur-sm"></div>

            <div class="relative z-10 flex h-full flex-col">
              <p class="text-xs font-semibold uppercase tracking-[0.22em] text-sky-700">Fast Comm</p>
              <h1 class="mt-5 text-3xl font-black leading-tight tracking-tight text-slate-900">
                Forgot your password?
              </h1>
              <p class="mt-3 text-sm leading-relaxed text-slate-600">
                No worries. Enter your registered email and we will send a reset link to securely restore access.
              </p>

              <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Quick tips</p>
                <div class="mt-4 space-y-3 text-sm text-slate-600">
                  <div class="flex items-start gap-3 rounded-xl bg-slate-50 px-3 py-2">
                    <span class="mt-0.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-sky-100 text-[11px] font-bold text-sky-700">1</span>
                    <p>Use the same email you used during registration.</p>
                  </div>
                  <div class="flex items-start gap-3 rounded-xl bg-slate-50 px-3 py-2">
                    <span class="mt-0.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-sky-100 text-[11px] font-bold text-sky-700">2</span>
                    <p>Check spam folder if the reset email is delayed.</p>
                  </div>
                </div>
              </div>
            </div>
          </aside>

          <main class="relative flex items-center p-5 sm:p-8 lg:p-10">
            <div class="mx-auto w-full max-w-md">
              <p class="inline-flex items-center rounded-full bg-sky-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.13em] text-sky-700">
                Account recovery
              </p>
              <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Reset your password</h2>
              <p class="mt-2 text-sm text-slate-500">Enter your email address and we will send you a reset link.</p>

              <form @submit.prevent="handleForgot" class="mt-8 space-y-4">
                <div>
                  <label for="email" class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Email address</label>
                  <input
                    id="email"
                    v-model="email"
                    type="email"
                    autocomplete="email"
                    required
                    placeholder="you@example.com"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-100"
                  />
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
                  {{ loading ? "Sending reset link..." : "Send reset link" }}
                </button>

                <p v-if="message" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                  {{ message }}
                </p>
                <p v-if="error" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
                  {{ error }}
                </p>

                <p class="pt-1 text-center text-sm text-slate-600">
                  Remembered your password?
                  <router-link to="/login" class="font-semibold text-sky-700 hover:text-sky-900">Back to sign in</router-link>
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
  name: "ForgotPassword",
  data() {
    return {
      email: "",
      message: "",
      error: "",
      loading: false,
    };
  },
  methods: {
    async handleForgot() {
      this.message = "";
      this.error = "";
      this.loading = true;

      try {
        const res = await api.post("/forgot-password", { email: this.email });
        this.message = res.data.message;
      } catch (err) {
        this.error = err.response?.data?.message || "Something went wrong.";
      } finally {
        this.loading = false;
      }
    },
  },
};
</script>
