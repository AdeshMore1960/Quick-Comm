<template>
  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-12">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.16),transparent_52%)]"></div>
    <div class="pointer-events-none absolute -left-20 top-12 -z-10 h-52 w-52 rounded-full bg-sky-200/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 bottom-8 -z-10 h-56 w-56 rounded-full bg-slate-200/40 blur-3xl"></div>

    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">Payment</h1>
          <p class="mt-1 text-sm text-slate-500">Complete payment securely to confirm your order.</p>
        </div>
        <router-link
          to="/checkout"
          class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
        >
          Back to Checkout
        </router-link>
      </div>

      <div v-if="error" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
        {{ error }}
      </div>

      <div v-if="success" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
        {{ success }}
      </div>

      <div v-if="loading" class="grid gap-5 lg:grid-cols-[1fr_320px]">
        <div class="animate-pulse rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div class="h-5 w-40 rounded bg-slate-200"></div>
          <div class="mt-4 h-10 rounded bg-slate-100"></div>
          <div class="mt-3 h-10 rounded bg-slate-100"></div>
          <div class="mt-3 h-10 rounded bg-slate-100"></div>
        </div>
        <div class="animate-pulse rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div class="h-5 w-28 rounded bg-slate-200"></div>
          <div class="mt-4 h-16 rounded bg-slate-100"></div>
        </div>
      </div>

      <div v-else class="grid gap-5 lg:grid-cols-[1fr_320px]">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
          <h2 class="text-lg font-black tracking-tight text-slate-900">Choose Payment Method</h2>

          <div class="mt-4 grid gap-2 sm:grid-cols-3">
            <button
              v-for="method in paymentMethods"
              :key="method.value"
              type="button"
              :class="[
                'rounded-xl border px-3 py-2 text-sm font-semibold transition',
                selectedMethod === method.value
                  ? 'border-sky-300 bg-sky-50 text-sky-700'
                  : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50',
              ]"
              @click="selectedMethod = method.value"
            >
              {{ method.label }}
            </button>
          </div>

          <!-- Card / UPI: Razorpay's hosted checkout handles all sensitive input -->
          <div v-if="selectedMethod === 'card' || selectedMethod === 'upi'" class="mt-5 rounded-xl border border-sky-100 bg-sky-50 p-4">
            <div class="flex items-start gap-3">
              <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-sky-600" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2zm0 9v5m0-8h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <div>
                <p class="text-sm font-semibold text-sky-800">Secure checkout via Razorpay</p>
                <p class="mt-1 text-xs text-sky-700">
                  Clicking "Pay" opens Razorpay's PCI-DSS compliant checkout. Your card or UPI details are entered directly with Razorpay and never reach our servers.
                </p>
              </div>
            </div>
          </div>

          <div v-else class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            Cash on Delivery selected. Keep exact amount ready at delivery time.
          </div>

          <button
            type="button"
            class="mt-5 inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="processing"
            @click="processPayment"
          >
            <svg v-if="processing" class="mr-2 h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            {{ processing ? 'Processing...' : `Pay ₹${formatPrice(totalAmount)}` }}
          </button>
        </div>

        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <h2 class="text-lg font-black tracking-tight text-slate-900">Order Info</h2>
          <div class="mt-4 space-y-2 text-sm">
            <div class="flex items-center justify-between text-slate-600">
              <span>Order ID</span>
              <span class="font-semibold text-slate-800">#{{ orderId }}</span>
            </div>
            <div class="flex items-center justify-between text-slate-600">
              <span>Payment Method</span>
              <span class="font-semibold text-slate-800">{{ activeMethodLabel }}</span>
            </div>
            <div class="border-t border-slate-200 pt-2 flex items-center justify-between text-base font-black text-slate-900">
              <span>Total</span>
              <span>₹{{ formatPrice(totalAmount) }}</span>
            </div>
          </div>
          <p class="mt-4 text-xs text-slate-500">Payments are processed securely by Razorpay. We do not store card or UPI details.</p>
        </aside>
      </div>
    </div>
  </section>
</template>

<script>
import api from "../../axios";

const RAZORPAY_CHECKOUT_URL = 'https://checkout.razorpay.com/v1/checkout.js';

function loadRazorpayScript() {
  return new Promise((resolve, reject) => {
    if (window.Razorpay) {
      resolve();
      return;
    }
    const script = document.createElement('script');
    script.src = RAZORPAY_CHECKOUT_URL;
    script.onload = resolve;
    script.onerror = () => reject(new Error('Failed to load Razorpay checkout script.'));
    document.head.appendChild(script);
  });
}

export default {
  name: 'Payment',
  data() {
    return {
      selectedMethod: 'card',
      totalAmount: 0,
      orderId: null,
      loading: true,
      processing: false,
      error: '',
      success: '',
      paymentMethods: [
        { label: 'Credit/Debit Card', value: 'card' },
        { label: 'UPI', value: 'upi' },
        { label: 'Cash on Delivery', value: 'cod' },
      ],
    };
  },
  computed: {
    activeMethodLabel() {
      return this.paymentMethods.find((m) => m.value === this.selectedMethod)?.label || 'N/A';
    },
  },
  methods: {
    redirectToLogin() {
      this.$router.push({
        path: '/login',
        query: { redirect: this.$route.fullPath },
      });
    },

    async fetchOrder() {
      this.orderId = this.$route.query.orderId;
      if (!this.orderId) {
        this.$router.push('/checkout');
        return;
      }

      try {
        const res = await api.get(`/orders/${this.orderId}`);
        this.totalAmount = Number(res?.data?.total_amount || 0);
      } catch (err) {
        if (err?.response?.status === 401) {
          this.redirectToLogin();
          return;
        }
        console.error('Failed to load order:', err.response?.data || err.message);
        this.error = 'Unable to load order details. Please try checkout again.';
      } finally {
        this.loading = false;
      }
    },

    async processPayment() {
      this.processing = true;
      this.error = '';
      this.success = '';

      try {
        if (this.selectedMethod === 'cod') {
          await this.processCod();
        } else {
          await this.openRazorpayCheckout();
        }
      } catch (err) {
        if (err?.response?.status === 401) {
          this.redirectToLogin();
          return;
        }
        console.error('Payment error:', err.response?.data || err.message);
        this.error = err?.response?.data?.message || err.message || 'Payment failed. Please try again.';
        this.processing = false;
      }
    },

    async processCod() {
      await api.post(`/payment/${this.orderId}`, { method: 'cod' });
      this.success = 'Order placed successfully. Pay on delivery.';
      setTimeout(() => this.$router.push('/orders'), 900);
    },

    async openRazorpayCheckout() {
      // Load the Razorpay checkout.js script on demand
      await loadRazorpayScript();

      // Ask backend to create a Razorpay Order and receive the session details
      const { data } = await api.post(`/payment/${this.orderId}/initiate`);

      return new Promise((resolve, reject) => {
        const options = {
          key: data.key_id,
          amount: data.amount,       // paise
          currency: data.currency,
          name: 'FastComm',
          description: `Order #${this.orderId}`,
          order_id: data.razorpay_order_id,
          prefill: {},
          theme: { color: '#0f172a' },
          modal: {
            // User dismissed the modal without paying
            ondismiss: () => {
              this.processing = false;
              this.error = 'Payment cancelled.';
              resolve();
            },
          },
          handler: async (response) => {
            // Razorpay calls this after a successful payment.
            // We send the three Razorpay fields to our backend for signature verification.
            try {
              await api.post(`/payment/${this.orderId}`, {
                method: this.selectedMethod,
                razorpay_payment_id: response.razorpay_payment_id,
                razorpay_order_id:   response.razorpay_order_id,
                razorpay_signature:  response.razorpay_signature,
              });
              this.success = 'Payment successful! Redirecting to your orders...';
              setTimeout(() => this.$router.push('/orders'), 900);
              resolve();
            } catch (err) {
              reject(err);
            }
          },
        };

        const rzp = new window.Razorpay(options);
        rzp.on('payment.failed', (response) => {
          this.processing = false;
          this.error = response?.error?.description || 'Payment failed. Please try again.';
          resolve();
        });
        rzp.open();
      });
    },

    formatPrice(value) {
      const n = Number(value) || 0;
      return n.toLocaleString('en-IN');
    },
  },
  mounted() {
    this.fetchOrder();
  },
};
</script>
