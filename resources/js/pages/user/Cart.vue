<template>
  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-12">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.16),transparent_52%)]"></div>
    <div class="pointer-events-none absolute -left-20 top-12 -z-10 h-52 w-52 rounded-full bg-sky-200/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 bottom-8 -z-10 h-56 w-56 rounded-full bg-slate-200/40 blur-3xl"></div>

    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">Your Cart</h1>
          <p class="mt-1 text-sm text-slate-500">Review items, adjust quantity, and proceed to checkout.</p>
        </div>
        <router-link
          to="/products"
          class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
        >
          Continue Shopping
        </router-link>
      </div>

      <div v-if="error" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
        {{ error }}
      </div>

      <div v-if="loading" class="grid gap-4 lg:grid-cols-[1fr_320px]">
        <div class="space-y-4">
          <div v-for="i in 3" :key="i" class="animate-pulse rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center gap-4">
              <div class="h-20 w-20 rounded-xl bg-slate-200"></div>
              <div class="flex-1">
                <div class="h-4 w-2/3 rounded bg-slate-200"></div>
                <div class="mt-3 h-4 w-1/4 rounded bg-slate-200"></div>
              </div>
            </div>
          </div>
        </div>
        <div class="animate-pulse rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div class="h-5 w-32 rounded bg-slate-200"></div>
          <div class="mt-4 h-20 rounded bg-slate-100"></div>
        </div>
      </div>

      <div v-else-if="!cartItems.length" class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
        <img
          src="https://cdn-icons-png.flaticon.com/512/11329/11329188.png"
          alt="Empty Cart"
          class="mx-auto h-28 w-28 object-contain"
        />
        <h2 class="mt-3 text-xl font-bold text-slate-900">Your cart is empty</h2>
        <p class="mt-2 text-sm text-slate-600">Looks like you have not added anything yet. Explore products and build your cart.</p>
        <router-link to="/products" class="mt-4 inline-flex rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
          Shop Now
        </router-link>
      </div>

      <div v-else class="grid gap-5 lg:grid-cols-[1fr_320px]">
        <div class="space-y-4">
          <article
            v-for="item in cartItems"
            :key="item.id"
            class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"
          >
            <div class="flex flex-wrap items-center gap-4 sm:flex-nowrap">
              <div class="flex h-24 w-24 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 p-2">
                <img :src="item.image" :alt="item.name" class="max-h-full w-auto object-contain" />
              </div>

              <div class="min-w-0 flex-1">
                <h3 class="truncate text-base font-bold text-slate-900">{{ item.name }}</h3>
                <p class="mt-1 text-sm font-semibold text-slate-700">₹{{ formatPrice(item.price) }}</p>
                <p class="mt-1 text-xs text-slate-500">Subtotal: ₹{{ formatPrice(item.price * item.quantity) }}</p>
              </div>

              <div class="ml-auto flex items-center gap-3">
                <div class="inline-flex items-center overflow-hidden rounded-xl border border-slate-300">
                  <button
                    type="button"
                    class="h-9 w-9 bg-slate-50 text-sm font-bold text-slate-700 disabled:cursor-not-allowed disabled:opacity-50"
                    :disabled="item.quantity <= 1 || isUpdating(item.id)"
                    @click="decreaseQuantity(item.id)"
                  >
                    −
                  </button>
                  <input
                    type="number"
                    inputmode="numeric"
                    class="h-9 w-16 border-x border-slate-200 bg-white px-2 text-center text-sm font-semibold text-slate-800 outline-none"
                    :min="1"
                    :max="maxAllowed(item)"
                    :value="item.quantityInput"
                    :disabled="isUpdating(item.id)"
                    @input="onQuantityInput(item, $event.target.value)"
                    @blur="applyQuantityInput(item.id)"
                    @keyup.enter="applyQuantityInput(item.id)"
                  />
                  <button
                    type="button"
                    class="h-9 w-9 bg-slate-50 text-sm font-bold text-slate-700 disabled:cursor-not-allowed disabled:opacity-50"
                    :disabled="isUpdating(item.id) || item.quantity >= maxAllowed(item)"
                    @click="increaseQuantity(item.id)"
                  >
                    +
                  </button>
                </div>

                <span class="text-xs font-medium text-slate-500">Stock: {{ maxAllowed(item) }}</span>

                <button
                  type="button"
                  class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 transition hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-60"
                  :disabled="isUpdating(item.id)"
                  @click="removeItem(item.id)"
                >
                  {{ isUpdating(item.id) ? 'Updating...' : 'Remove' }}
                </button>
              </div>
            </div>
          </article>
        </div>

        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <h2 class="text-lg font-black tracking-tight text-slate-900">Order Summary</h2>
          <div class="mt-4 space-y-2 text-sm">
            <div class="flex items-center justify-between text-slate-600">
              <span>Items ({{ totalItems }})</span>
              <span>₹{{ formatPrice(calculatedSubtotal) }}</span>
            </div>
            <div class="flex items-center justify-between text-slate-600">
              <span>Shipping</span>
              <span class="font-semibold text-emerald-700">Free</span>
            </div>
            <div class="border-t border-slate-200 pt-2 text-base font-black text-slate-900 flex items-center justify-between">
              <span>Total</span>
              <span>₹{{ formatPrice(totalAmount || calculatedSubtotal) }}</span>
            </div>
          </div>

          <router-link
            to="/checkout"
            class="mt-4 inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-4 py-3 text-sm font-bold text-white transition hover:bg-slate-800"
          >
            Proceed to Checkout
          </router-link>
        </aside>
      </div>
    </div>
  </section>
</template>

<script>
import api from "../../axios";

export default {
  name: 'Cart',
  data() {
    return {
      cartItems: [],
      totalAmount: 0,
      loading: true,
      error: '',
      updatingIds: [],
    };
  },
  computed: {
    totalItems() {
      return this.cartItems.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
    },
    calculatedSubtotal() {
      return this.cartItems.reduce(
        (sum, item) => sum + Number(item.price || 0) * Number(item.quantity || 0),
        0
      );
    },
  },
  methods: {
    redirectToLogin() {
      this.$router.push({
        path: '/login',
        query: { redirect: this.$route.fullPath },
      });
    },

    async fetchCart() {
      this.loading = true;
      this.error = '';
      try {
        const token = localStorage.getItem('token');
        if (!token) {
          this.cartItems = [];
          this.totalAmount = 0;
          return;
        }
        const response = await api.get('/cart', {
          headers: { Authorization: `Bearer ${token}` },
        });

        const items = Array.isArray(response?.data?.items) ? response.data.items : [];
        this.cartItems = items.map((item) => ({
          id: item.id,
          name: item.product?.name || 'Product',
          price: Number(item.product?.price || 0),
          quantity: Number(item.quantity || 0),
          quantityInput: String(item.quantity || 1),
          stock: Number(item.product?.stock || 0),
          image: item.product?.image || 'https://via.placeholder.com/140x140?text=Product',
        }));
        this.totalAmount = Number(response?.data?.total || 0);

        const shouldFastCheckout =
          String(this.$route?.query?.buy_now || '') === '1' && this.cartItems.length > 0;
        if (shouldFastCheckout) {
          this.$router.replace('/checkout');
          return;
        }
      } catch (error) {
        console.error('Error fetching cart:', error);
        if (error?.response?.status === 401) {
          this.redirectToLogin();
          return;
        }
        this.error =
          error?.response?.data?.message ||
          'Could not load cart right now. Please refresh and try again.';
      } finally {
        this.loading = false;
      }
    },

    isUpdating(id) {
      return this.updatingIds.includes(id);
    },
    setUpdating(id, active) {
      if (active && !this.updatingIds.includes(id)) {
        this.updatingIds.push(id);
      }
      if (!active) {
        this.updatingIds = this.updatingIds.filter((x) => x !== id);
      }
    },

    maxAllowed(item) {
      const stock = Number(item?.stock || 0);
      return Math.max(1, stock);
    },

    normalizeQuantity(item, value) {
      const max = this.maxAllowed(item);
      const parsed = Number.parseInt(String(value ?? '').trim(), 10);
      if (!Number.isFinite(parsed)) {
        return item.quantity;
      }
      return Math.min(max, Math.max(1, parsed));
    },

    onQuantityInput(item, value) {
      const digitsOnly = String(value ?? '').replace(/\D/g, '');
      item.quantityInput = digitsOnly;
    },

    async applyQuantityInput(cartItemId) {
      const item = this.cartItems.find((x) => x.id === cartItemId);
      if (!item) return;

      if (!item.quantityInput || item.quantityInput.trim() === '') {
        item.quantityInput = String(item.quantity);
        return;
      }

      const requestedQuantity = Number.parseInt(String(item.quantityInput).trim(), 10);
      const max = this.maxAllowed(item);
      if (Number.isFinite(requestedQuantity) && requestedQuantity > max) {
        this.error = `Only ${max} item(s) available in stock. Quantity updated to maximum allowed.`;
      }

      const targetQuantity = this.normalizeQuantity(item, item.quantityInput);
      item.quantityInput = String(targetQuantity);

      if (targetQuantity === item.quantity) {
        return;
      }

      await this.updateItemQuantity(item, targetQuantity);
    },

    async updateItemQuantity(item, newQuantity) {
      const token = localStorage.getItem('token');
      const previousQuantity = item.quantity;

      this.setUpdating(item.id, true);
      item.quantity = newQuantity;
      item.quantityInput = String(newQuantity);
      this.totalAmount = this.calculatedSubtotal;

      try {
        await api.put(
          `/cart/${item.id}`,
          { quantity: newQuantity },
          { headers: { Authorization: `Bearer ${token}` } }
        );
      } catch (error) {
        item.quantity = previousQuantity;
        item.quantityInput = String(previousQuantity);
        this.totalAmount = this.calculatedSubtotal;

        console.error('Error updating quantity:', error);
        if (error?.response?.status === 401) {
          this.redirectToLogin();
          return;
        }

        if (error?.response?.status === 400 && error?.response?.data?.message === 'Not enough stock available') {
          const max = this.maxAllowed(item);
          item.quantity = Math.min(previousQuantity, max);
          item.quantityInput = String(item.quantity);
          this.error = `Only ${max} item(s) available in stock.`;
          return;
        }

        this.error = error?.response?.data?.message || 'Could not update quantity.';
      } finally {
        this.setUpdating(item.id, false);
      }
    },

    async increaseQuantity(cartItemId) {
      const item = this.cartItems.find((x) => x.id === cartItemId);
      if (!item) return;

      const target = Math.min(item.quantity + 1, this.maxAllowed(item));
      if (target === item.quantity) return;

      await this.updateItemQuantity(item, target);
    },

    async decreaseQuantity(cartItemId) {
      const item = this.cartItems.find((x) => x.id === cartItemId);
      if (!item) return;
      if (item.quantity <= 1) return;

      await this.updateItemQuantity(item, item.quantity - 1);
    },

    async removeItem(cartItemId) {
      const item = this.cartItems.find((x) => x.id === cartItemId);
      if (!item) return;
      const token = localStorage.getItem('token');
      this.setUpdating(cartItemId, true);
      try {
        await api.delete(`/cart/${item.id}`, {
          headers: { Authorization: `Bearer ${token}` },
        });
        this.cartItems = this.cartItems.filter((x) => x.id !== cartItemId);
        this.totalAmount = this.calculatedSubtotal;
      } catch (error) {
        console.error('Error removing item:', error);
        if (error?.response?.status === 401) {
          this.redirectToLogin();
          return;
        }
        this.error = error?.response?.data?.message || 'Could not remove item.';
      } finally {
        this.setUpdating(cartItemId, false);
      }
    },
    formatPrice(value) {
      const n = Number(value) || 0;
      return n.toLocaleString('en-IN');
    },
  },
  mounted() {
    this.fetchCart();
  },
};
</script>


<style scoped>
/* Tailwind-first page, no additional scoped styles required. */
</style>
