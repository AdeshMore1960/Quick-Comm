<template>
  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-12">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.16),transparent_52%)]"></div>
    <div class="pointer-events-none absolute -left-20 top-12 -z-10 h-52 w-52 rounded-full bg-sky-200/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 bottom-8 -z-10 h-56 w-56 rounded-full bg-slate-200/40 blur-3xl"></div>

    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="mx-auto max-w-md rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6 text-center">
          <h1 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">Reset Password</h1>
          <p class="mt-2 text-sm text-slate-500">Set a strong new password for your account.</p>
        </div>

        <div v-if="message" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
          {{ message }}
        </div>
        <div v-if="error" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
          {{ error }}
        </div>

        <form class="space-y-4" @submit.prevent="handleReset">
          <div>
            <label for="password" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">New Password</label>
            <input
              id="password"
              type="password"
              v-model="password"
              required
              minlength="8"
              class="field"
              placeholder="Enter new password"
            />

            <div class="mt-2 h-2 rounded-full bg-slate-200">
              <div
                :class="strengthBarClass"
                class="h-full rounded-full transition-all duration-200"
                :style="{ width: `${strengthPercent}%` }"
              ></div>
            </div>
            <p class="mt-1 text-xs font-medium" :class="strengthTextClass">{{ strengthLabel }}</p>

            <ul class="mt-2 grid gap-1 text-xs sm:grid-cols-2">
              <li :class="ruleClass(passwordRules.minLen)">At least 8 characters</li>
              <li :class="ruleClass(passwordRules.upper)">One uppercase letter</li>
              <li :class="ruleClass(passwordRules.lower)">One lowercase letter</li>
              <li :class="ruleClass(passwordRules.number)">One number</li>
            </ul>
          </div>

          <div>
            <label for="confirm" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Confirm Password</label>
            <input
              id="confirm"
              type="password"
              v-model="confirmPassword"
              required
              minlength="8"
              class="field"
              placeholder="Confirm new password"
            />
            <p v-if="confirmPassword" class="mt-1 text-xs font-medium" :class="isMatch ? 'text-emerald-700' : 'text-rose-700'">
              {{ isMatch ? 'Passwords match' : 'Passwords do not match' }}
            </p>
          </div>

          <button
            type="submit"
            class="inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="loading || !canSubmit"
          >
            {{ loading ? 'Resetting...' : 'Reset Password' }}
          </button>
        </form>
      </div>
    </div>
  </section>
</template>

<script>
import api from "../../axios";

export default {
  name: 'ResetPassword',
  data() {
    return {
      password: '',
      confirmPassword: '',
      loading: false,
      message: '',
      error: '',
    };
  },
  computed: {
    passwordRules() {
      const pwd = this.password || '';
      return {
        minLen: pwd.length >= 8,
        upper: /[A-Z]/.test(pwd),
        lower: /[a-z]/.test(pwd),
        number: /\d/.test(pwd),
      };
    },
    strengthScore() {
      return Object.values(this.passwordRules).filter(Boolean).length;
    },
    strengthPercent() {
      return (this.strengthScore / 4) * 100;
    },
    strengthLabel() {
      if (!this.password) return 'Enter a password';
      if (this.strengthScore <= 1) return 'Weak';
      if (this.strengthScore <= 2) return 'Fair';
      if (this.strengthScore === 3) return 'Good';
      return 'Strong';
    },
    strengthBarClass() {
      if (this.strengthScore <= 1) return 'bg-rose-500';
      if (this.strengthScore <= 2) return 'bg-amber-500';
      if (this.strengthScore === 3) return 'bg-sky-500';
      return 'bg-emerald-500';
    },
    strengthTextClass() {
      if (this.strengthScore <= 1) return 'text-rose-700';
      if (this.strengthScore <= 2) return 'text-amber-700';
      if (this.strengthScore === 3) return 'text-sky-700';
      return 'text-emerald-700';
    },
    isMatch() {
      return this.password && this.confirmPassword && this.password === this.confirmPassword;
    },
    canSubmit() {
      return this.strengthScore === 4 && this.isMatch;
    },
  },
  methods: {
    ruleClass(ok) {
      return ok ? 'text-emerald-700 font-medium' : 'text-slate-500';
    },
    async handleReset() {
      this.error = '';
      this.message = '';

      if (!this.canSubmit) {
        this.error = 'Please use a stronger password and ensure both passwords match.';
        return;
      }

      this.loading = true;

      try {
        const token = this.$route.params.token; // token from URL
        if (!token) {
          throw new Error('Missing reset token.');
        }

        await api.post(`/reset-password/${token}`, {
          password: this.password,
          password_confirmation: this.confirmPassword,
        });

        this.message = 'Password reset successful! Redirecting to login...';
        setTimeout(() => {
          this.$router.push('/login');
        }, 2000);
      } catch (err) {
        this.error =
          err?.response?.data?.message || err?.message || 'Password reset failed. Try again.';
      } finally {
        this.loading = false;
      }
    },
  },
};
</script>

<style scoped>
.field {
  width: 100%;
  border-radius: 0.75rem;
  border: 1px solid rgb(203 213 225);
  background: white;
  padding: 0.65rem 0.8rem;
  font-size: 0.9rem;
  color: rgb(15 23 42);
  transition: border-color 0.2s, box-shadow 0.2s;
}

.field:focus {
  outline: none;
  border-color: rgb(56 189 248);
  box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15);
}
</style>
