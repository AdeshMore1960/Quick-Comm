<template>
  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-12">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.16),transparent_52%)]"></div>
    <div class="pointer-events-none absolute -left-20 top-12 -z-10 h-52 w-52 rounded-full bg-sky-200/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 bottom-8 -z-10 h-56 w-56 rounded-full bg-slate-200/40 blur-3xl"></div>

    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">Checkout</h1>
          <p class="mt-1 text-sm text-slate-500">Confirm shipping details and place your order securely.</p>
        </div>
        <router-link
          to="/cart"
          class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
        >
          Back to Cart
        </router-link>
      </div>

      <div v-if="error" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
        {{ error }}
      </div>

      <div v-if="loading" class="grid gap-5 lg:grid-cols-[1fr_340px]">
        <div class="animate-pulse rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div class="h-5 w-48 rounded bg-slate-200"></div>
          <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <div class="h-10 rounded bg-slate-100"></div>
            <div class="h-10 rounded bg-slate-100"></div>
            <div class="h-10 rounded bg-slate-100"></div>
            <div class="h-10 rounded bg-slate-100"></div>
          </div>
          <div class="mt-3 h-24 rounded bg-slate-100"></div>
        </div>
        <div class="animate-pulse rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div class="h-5 w-32 rounded bg-slate-200"></div>
          <div class="mt-4 h-24 rounded bg-slate-100"></div>
        </div>
      </div>

      <div v-else-if="!cartItems.length" class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
        <h2 class="text-xl font-bold text-slate-900">Your cart is empty</h2>
        <p class="mt-2 text-sm text-slate-600">Add products to your cart before checkout.</p>
        <router-link to="/products" class="mt-4 inline-flex rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
          Browse Products
        </router-link>
      </div>

      <div v-else class="grid gap-5 lg:grid-cols-[1fr_340px]">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
          <h2 class="text-lg font-black tracking-tight text-slate-900">Billing Information</h2>
          <p class="mt-1 text-xs text-slate-500">We will use these details for delivery and order communication.</p>

          <form class="mt-5 space-y-4" @submit.prevent="submitOrder">
            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Full Name</label>
                <input type="text" v-model.trim="form.fullName" required class="field" placeholder="Enter full name" />
              </div>
              <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Email</label>
                <input type="email" v-model.trim="form.email" required class="field" placeholder="Enter email address" />
              </div>
              <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Phone Number</label>
                <input type="tel" v-model.trim="form.phone" class="field" placeholder="Enter phone number (optional)" />
              </div>
              <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Postal Code</label>
                <input type="text" v-model.trim="form.postal_code" required class="field" placeholder="Enter postal code" maxlength="10" />
              </div>
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Shipping Address</label>
              <textarea v-model.trim="form.address" rows="4" required class="field" placeholder="House number, street, city, state, postal code"></textarea>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
              <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <h3 class="text-sm font-black uppercase tracking-[0.08em] text-slate-700">Coupon</h3>
                  <p class="mt-1 text-xs text-slate-500">Validate a coupon before placing the order.</p>
                </div>
                <button
                  v-if="appliedCoupon"
                  type="button"
                  class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                  @click="clearCoupon"
                >
                  Remove Coupon
                </button>
              </div>

              <div class="mt-3 flex flex-col gap-3 sm:flex-row">
                <input
                  v-model.trim="form.coupon_code"
                  type="text"
                  class="field"
                  placeholder="Enter coupon code"
                  @input="resetCouponState"
                />
                <button
                  type="button"
                  class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60"
                  :disabled="validatingCoupon || !form.coupon_code"
                  @click="validateCoupon"
                >
                  {{ validatingCoupon ? 'Validating...' : 'Apply Coupon' }}
                </button>
              </div>

              <div v-if="couponMessage" class="mt-3 rounded-xl px-3 py-2 text-sm" :class="couponMessage.valid ? 'border border-emerald-200 bg-emerald-50 text-emerald-700' : 'border border-rose-200 bg-rose-50 text-rose-700'">
                {{ couponMessage.text }}
              </div>
            </div>

            <button
              type="submit"
              class="inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
              :disabled="placingOrder || !canSubmit"
            >
              {{ placingOrder ? 'Placing Order...' : 'Place Order' }}
            </button>
          </form>
        </div>

        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <h2 class="text-lg font-black tracking-tight text-slate-900">Order Summary</h2>

          <ul class="mt-4 max-h-[280px] space-y-2 overflow-auto pr-1">
            <li
              v-for="item in cartItems"
              :key="item.id"
              class="flex items-start justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2"
            >
              <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-slate-800">{{ item.product?.name || 'Product' }}</p>
                <p class="text-xs text-slate-500">Qty: {{ item.quantity }}</p>
              </div>
              <p class="shrink-0 text-sm font-bold text-slate-900">₹{{ formatPrice((item.product?.price || 0) * item.quantity) }}</p>
            </li>
          </ul>

          <div class="mt-4 space-y-2 border-t border-slate-200 pt-3 text-sm">
            <div class="flex items-center justify-between text-slate-600">
              <span>Items ({{ totalItems }})</span>
              <span>₹{{ formatPrice(totalAmount) }}</span>
            </div>
            <div v-if="appliedCoupon" class="flex items-center justify-between text-emerald-700">
              <span>Coupon ({{ appliedCoupon.code }})</span>
              <span>-₹{{ formatPrice(appliedCoupon.discount_amount) }}</span>
            </div>
            <div class="flex items-center justify-between text-slate-600">
              <span>Shipping</span>
              <span class="font-semibold text-emerald-700">Free</span>
            </div>
            <div class="flex items-center justify-between text-base font-black text-slate-900">
              <span>Grand Total</span>
              <span>₹{{ formatPrice(finalAmount) }}</span>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </section>
</template>

<script>
import api from "../../axios";

export default {
  name: 'Checkout',
  data() {
    return {
      form: {
        fullName: '',
        email: '',
        phone: '',
        postal_code: '',
        address: '',
        coupon_code: '',
      },
      cartItems: [],
      loading: true,
      placingOrder: false,
      validatingCoupon: false,
      error: '',
      appliedCoupon: null,
      couponMessage: null,
    };
  },
  computed: {
    totalAmount() {
      return this.cartItems.reduce(
        (sum, item) => sum + (Number(item.product?.price || 0) * Number(item.quantity || 0)),
        0
      );
    },
    totalItems() {
      return this.cartItems.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
    },
    finalAmount() {
      return Math.max(0, this.totalAmount - Number(this.appliedCoupon?.discount_amount || 0));
    },
    canSubmit() {
      return (
        this.form.fullName &&
        this.form.email &&
        this.form.postal_code &&
        this.form.address &&
        this.cartItems.length > 0
      );
    },
  },
  methods: {
    couponItemsPayload() {
      return this.cartItems.map((item) => ({
        category_id: item.product?.category_id || null,
        seller_id: item.product?.seller_id || null,
      }));
    },
    resetCouponState() {
      this.appliedCoupon = null;
      this.couponMessage = null;
    },
    clearCoupon() {
      this.form.coupon_code = '';
      this.resetCouponState();
    },
    redirectToLogin() {
      this.$router.push({
        path: '/login',
        query: { redirect: this.$route.fullPath },
      });
    },
    async validateCoupon() {
      this.validatingCoupon = true;
      this.couponMessage = null;

      try {
        const { data } = await api.post('/coupons/validate', {
          code: this.form.coupon_code,
          order_total: this.totalAmount,
          items: this.couponItemsPayload(),
        });

        this.appliedCoupon = {
          code: data?.code || this.form.coupon_code,
          discount_amount: Number(data?.discount_amount || 0),
          final_total: Number(data?.final_total || this.totalAmount),
        };
        this.couponMessage = {
          valid: true,
          text: `Coupon applied. You save ₹${this.formatPrice(this.appliedCoupon.discount_amount)}.`,
        };
      } catch (err) {
        if (err?.response?.status === 401) {
          this.redirectToLogin();
          return;
        }

        this.appliedCoupon = null;
        this.couponMessage = {
          valid: false,
          text: err?.response?.data?.message || 'Coupon is not valid for this cart.',
        };
      } finally {
        this.validatingCoupon = false;
      }
    },

    async fetchCart() {
      try {
        const token = localStorage.getItem('token');
        if (!token) {
          this.cartItems = [];
          return;
        }

        const res = await api.get('/cart', {
          headers: { Authorization: `Bearer ${token}` },
        });
        this.cartItems = Array.isArray(res?.data?.items) ? res.data.items : [];
      } catch (err) {
        console.error('Failed to load cart:', err);
        if (err?.response?.status === 401) {
          this.redirectToLogin();
          return;
        }
        this.error = err?.response?.data?.message || 'Unable to load checkout cart. Please refresh.';
      }
    },
    async prefillProfile() {
      try {
        const res = await api.get('/profile');
        this.form.fullName = res?.data?.name || this.form.fullName;
        this.form.email = res?.data?.email || this.form.email;
        this.form.phone = res?.data?.phone || this.form.phone;
        this.form.postal_code = res?.data?.postal_code || this.form.postal_code;

        const addressParts = [
          res?.data?.address,
          res?.data?.city,
          res?.data?.state,
          res?.data?.postal_code,
          res?.data?.country,
        ]
          .map((v) => (v || '').trim())
          .filter(Boolean);

        if (!this.form.address && addressParts.length) {
          this.form.address = addressParts.join(', ');
        }
      } catch (err) {
        if (err?.response?.status === 401) {
          this.redirectToLogin();
          return;
        }
        console.warn('Profile prefill skipped:', err?.response?.data || err?.message);
      }
    },
    async submitOrder() {
      this.error = '';
      this.placingOrder = true;
      try {
        const token = localStorage.getItem('token');
        const payload = {
          ...this.form,
          coupon_code: this.appliedCoupon ? this.form.coupon_code : '',
        };

        const res = await api.post('/checkout', payload, {
          headers: { Authorization: `Bearer ${token}` },
        });

        const orderId = res?.data?.order?.id;
        if (!orderId) {
          throw new Error('Missing order ID in response');
        }

        this.$router.push({ path: '/payment', query: { orderId } });
      } catch (err) {
        if (err?.response?.status === 401) {
          this.redirectToLogin();
          return;
        }
        console.error('Checkout failed:', err?.response?.data || err?.message);
        this.error = err?.response?.data?.message || 'Failed to place order. Please check details and try again.';
      } finally {
        this.placingOrder = false;
      }
    },
    formatPrice(value) {
      const n = Number(value) || 0;
      return n.toLocaleString('en-IN');
    },
  },
  async mounted() {
    this.loading = true;
    await Promise.all([this.fetchCart(), this.prefillProfile()]);
    this.loading = false;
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
