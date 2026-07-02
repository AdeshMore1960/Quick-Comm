<template>
  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-12">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.16),transparent_52%)]"></div>

    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="grid gap-5 lg:grid-cols-[1fr_340px]">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
          <h1 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">Available Coupons</h1>
          <p class="mt-1 text-sm text-slate-500">Use these offers during checkout to reduce your order total.</p>

          <div v-if="error" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
            {{ error }}
          </div>

          <div v-if="loading" class="mt-4 grid gap-3 sm:grid-cols-2">
            <div v-for="i in 4" :key="i" class="animate-pulse rounded-xl border border-slate-200 bg-slate-50 p-4">
              <div class="h-4 w-24 rounded bg-slate-200"></div>
              <div class="mt-2 h-3 w-full rounded bg-slate-200"></div>
              <div class="mt-2 h-3 w-20 rounded bg-slate-200"></div>
            </div>
          </div>

          <div v-else-if="coupons.length" class="mt-4 grid gap-3 sm:grid-cols-2">
            <article v-for="coupon in coupons" :key="coupon.code" class="rounded-xl border border-slate-200 bg-slate-50 p-4">
              <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-black text-slate-900">{{ coupon.code }}</h2>
                <button class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs font-semibold text-slate-700" @click="applyCode(coupon.code)">
                  Use
                </button>
              </div>
              <p class="mt-2 text-sm text-slate-700">{{ coupon.description || 'Discount offer' }}</p>
              <p class="mt-2 text-xs font-semibold text-slate-500">
                {{ coupon.discount_type === 'percentage' ? coupon.discount_value + '% OFF' : '₹' + formatPrice(coupon.discount_value) + ' OFF' }}
                <span v-if="Number(coupon.minimum_purchase) > 0"> · Min ₹{{ formatPrice(coupon.minimum_purchase) }}</span>
              </p>
            </article>
          </div>

          <div v-else class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
            No coupons available right now.
          </div>
        </div>

        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <h2 class="text-lg font-black tracking-tight text-slate-900">Validate Coupon</h2>

          <form class="mt-4 space-y-3" @submit.prevent="validateCoupon">
            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Coupon Code</label>
              <input v-model.trim="form.code" type="text" required class="field" placeholder="e.g. SAVE10" />
            </div>
            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Order Total</label>
              <input v-model.number="form.order_total" type="number" min="0" step="0.01" required class="field" placeholder="0" />
            </div>
            <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-slate-800" :disabled="validating">
              {{ validating ? 'Validating...' : 'Validate' }}
            </button>
          </form>

          <div v-if="validation" class="mt-4 rounded-xl border px-3 py-3 text-sm" :class="validation.valid ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700'">
            <p class="font-semibold">{{ validation.message }}</p>
            <template v-if="validation.valid">
              <p class="mt-1">Discount: ₹{{ formatPrice(validation.discount_amount) }}</p>
              <p class="mt-1">Final total: ₹{{ formatPrice(validation.final_total) }}</p>
            </template>
          </div>
        </aside>
      </div>
    </div>
  </section>
</template>

<script>
import api from '../../axios';

export default {
  name: 'Coupons',
  data() {
    return {
      coupons: [],
      loading: true,
      validating: false,
      error: '',
      validation: null,
      form: {
        code: '',
        order_total: 0,
      },
    };
  },
  mounted() {
    this.fetchCoupons();
  },
  methods: {
    async fetchCoupons() {
      this.loading = true;
      this.error = '';
      try {
        const { data } = await api.get('/coupons');
        this.coupons = Array.isArray(data) ? data : [];
      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to load coupons.';
      } finally {
        this.loading = false;
      }
    },
    applyCode(code) {
      this.form.code = code;
      this.validation = null;
    },
    async validateCoupon() {
      this.validating = true;
      this.validation = null;
      try {
        const { data } = await api.post('/coupons/validate', this.form);
        this.validation = {
          valid: true,
          message: 'Coupon is valid and can be applied.',
          discount_amount: data?.discount_amount || 0,
          final_total: data?.final_total || this.form.order_total,
        };
      } catch (err) {
        if (err?.response?.status === 401) {
          this.validation = {
            valid: false,
            message: 'Login is required to validate a coupon for your account.',
          };
          return;
        }

        this.validation = {
          valid: false,
          message: err?.response?.data?.message || 'Coupon is not valid for this order.',
        };
      } finally {
        this.validating = false;
      }
    },
    formatPrice(value) {
      return (Number(value) || 0).toLocaleString('en-IN');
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
}

.field:focus {
  outline: none;
  border-color: rgb(56 189 248);
  box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15);
}
</style>
