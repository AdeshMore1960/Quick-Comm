<template>
  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-12">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.16),transparent_52%)]"></div>
    <div class="pointer-events-none absolute -left-20 top-12 -z-10 h-52 w-52 rounded-full bg-sky-200/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 bottom-8 -z-10 h-56 w-56 rounded-full bg-slate-200/40 blur-3xl"></div>

    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">My Orders</h1>
          <p class="mt-1 text-sm text-slate-500">Track payment status, delivery details, and ordered items in one place.</p>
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

      <div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div v-for="i in 3" :key="i" class="animate-pulse rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div class="h-5 w-32 rounded bg-slate-200"></div>
          <div class="mt-3 h-4 w-24 rounded bg-slate-200"></div>
          <div class="mt-6 h-24 rounded bg-slate-100"></div>
        </div>
      </div>

      <div v-else-if="!orders.length" class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
        <h2 class="text-xl font-bold text-slate-900">No Orders Yet</h2>
        <p class="mt-2 text-sm text-slate-600">You have not placed any orders yet. Explore products and place your first order.</p>
        <router-link to="/products" class="mt-4 inline-flex rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
          Start Shopping
        </router-link>
      </div>

      <div v-else class="space-y-5">
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">Total Orders</p>
            <p class="mt-2 text-2xl font-black text-slate-900">{{ orderStats.total }}</p>
          </div>
          <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-amber-700">Pending</p>
            <p class="mt-2 text-2xl font-black text-amber-900">{{ orderStats.pending }}</p>
          </div>
          <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-emerald-700">Paid</p>
            <p class="mt-2 text-2xl font-black text-emerald-900">{{ orderStats.paid }}</p>
          </div>
        </div>

        <article
          v-for="order in orders"
          :key="order.id"
          class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
        >
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-5 py-4">
            <div>
              <h3 class="text-base font-black text-slate-900">Order #{{ order.id }}</h3>
              <p class="mt-0.5 text-xs text-slate-500">Placed on {{ formatDate(order.created_at) }}</p>
            </div>
            <div class="flex items-center gap-2">
              <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold uppercase tracking-wide text-slate-700">
                {{ orderStatusLabel(order) }}
              </span>
              <span :class="statusClass(order.payment_status)" class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wide">
                {{ formatStatus(order.payment_status) }}
              </span>
            </div>
          </div>

          <div class="p-5">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
              <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                <div class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Payment Method</div>
                <div class="mt-1 text-sm font-semibold text-slate-800">{{ order.payment_method || 'Not specified' }}</div>
              </div>
              <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                <div class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Order Total</div>
                <div class="mt-1 text-sm font-black text-slate-900">₹{{ formatPrice(order.total_amount) }}</div>
              </div>
              <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                <div class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Items</div>
                <div class="mt-1 text-sm font-semibold text-slate-800">{{ normalizedItems(order).length }} product(s)</div>
              </div>
              <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                <div class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Fulfillment</div>
                <div class="mt-1 text-sm font-semibold text-slate-800">{{ order.delivery_status || order.status || 'Pending' }}</div>
              </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
              <div>
                <div class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Estimated Delivery</div>
                <div class="mt-1 text-sm font-semibold text-slate-800">{{ formatEta(order.estimated_delivery) }}</div>
              </div>
              <div class="flex flex-wrap items-center gap-2">
                <router-link
                  :to="{ path: '/returns', query: { orderId: order.id } }"
                  class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold uppercase tracking-[0.08em] text-slate-700 transition hover:bg-slate-100"
                >
                  Returns
                </router-link>
                <router-link
                  :to="{ path: '/invoices', query: { orderId: order.id } }"
                  class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold uppercase tracking-[0.08em] text-slate-700 transition hover:bg-slate-100"
                >
                  Invoice
                </router-link>
                <button
                  type="button"
                  class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold uppercase tracking-[0.08em] text-slate-700 transition hover:bg-slate-100"
                  @click="openShippingDetails(order)"
                >
                  Shipping
                </button>
              </div>
            </div>

            <div class="mt-4 rounded-xl border border-slate-200">
              <div class="border-b border-slate-200 px-3 py-2.5 text-xs font-bold uppercase tracking-[0.1em] text-slate-500">Order Items</div>
              <ul v-if="normalizedItems(order).length" class="divide-y divide-slate-200">
                <li
                  v-for="(item, i) in normalizedItems(order)"
                  :key="`${order.id}-${i}`"
                  class="flex flex-col gap-2 px-3 py-2.5 sm:flex-row sm:items-center sm:justify-between"
                >
                  <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-800">{{ item.name || 'Product' }}</p>
                    <p class="text-xs text-slate-500">
                      Qty: {{ item.quantity }}
                      <span v-if="item.sku">· SKU: {{ item.sku }}</span>
                    </p>
                  </div>
                  <div class="flex items-center gap-3 sm:shrink-0">
                    <template v-if="orderDiscountAmount(order) > 0">
                      <p class="text-xs text-slate-400 line-through">₹{{ formatPrice(item.price) }} each</p>
                      <p class="text-xs text-emerald-700">₹{{ formatPrice(discountedUnitPrice(order, item)) }} each</p>
                      <p class="text-sm font-bold text-slate-900">₹{{ formatPrice(discountedLineTotal(order, item)) }}</p>
                    </template>
                    <template v-else>
                      <p class="text-xs text-slate-500">₹{{ formatPrice(item.price) }} each</p>
                      <p class="text-sm font-bold text-slate-900">₹{{ formatPrice(rawLineTotal(item)) }}</p>
                    </template>
                  </div>
                </li>
              </ul>
              <div v-else class="px-3 py-3 text-sm text-slate-500">No items data available for this order.</div>

              <div class="border-t border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">
                <div class="flex items-center justify-between text-slate-600">
                  <span>Subtotal</span>
                  <span>₹{{ formatPrice(orderSubtotal(order)) }}</span>
                </div>
                <div v-if="orderDiscountAmount(order) > 0" class="mt-1 flex items-center justify-between text-emerald-700">
                  <span>Discount</span>
                  <span>-₹{{ formatPrice(orderDiscountAmount(order)) }}</span>
                </div>
                <div class="mt-1 flex items-center justify-between text-slate-600">
                  <span>Shipping</span>
                  <span v-if="orderShippingFee(order) > 0">₹{{ formatPrice(orderShippingFee(order)) }}</span>
                  <span v-else class="font-semibold text-emerald-700">Free</span>
                </div>
                <div class="mt-1 flex items-center justify-between font-bold text-slate-900">
                  <span>Final Total</span>
                  <span>₹{{ formatPrice(order.total_amount) }}</span>
                </div>
              </div>
            </div>
          </div>
        </article>
      </div>

      <div
        v-if="showShippingModal && selectedShippingOrder"
        class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-900/45 p-3"
        @click.self="closeShippingDetails"
      >
        <div class="max-h-[90vh] w-full max-w-3xl overflow-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
          <div class="sticky top-0 z-10 flex items-start justify-between gap-3 border-b border-slate-200 bg-white px-5 py-4">
            <div>
              <h3 class="text-lg font-black text-slate-900">Shipping Details · Order #{{ selectedShippingOrder.id }}</h3>
              <p class="mt-0.5 text-xs text-slate-500">Placed on {{ formatDate(selectedShippingOrder.created_at) }}</p>
            </div>
            <button
              type="button"
              class="rounded-md border border-slate-300 px-2 py-1 text-sm font-bold text-slate-700 transition hover:bg-slate-100"
              @click="closeShippingDetails"
            >
              ✕
            </button>
          </div>

          <div class="space-y-4 p-5">
            <div class="rounded-xl border border-slate-200 px-3 py-2.5">
              <div class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Shipping Address</div>
              <div class="mt-1 text-sm text-slate-700">{{ selectedShippingOrder.shipping_address || 'Address not available' }}</div>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
              <div class="rounded-xl border border-slate-200 px-3 py-2.5">
                <div class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Tracking Number</div>
                <div class="mt-1 text-sm font-semibold text-slate-800">{{ selectedShippingOrder.tracking_number || 'Not assigned yet' }}</div>
              </div>
              <div class="rounded-xl border border-slate-200 px-3 py-2.5">
                <div class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Courier</div>
                <div class="mt-1 text-sm font-semibold text-slate-800">{{ selectedShippingOrder.courier_name || 'Will be updated once shipped' }}</div>
              </div>
              <div class="rounded-xl border border-slate-200 px-3 py-2.5">
                <div class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Estimated Delivery</div>
                <div class="mt-1 text-sm font-semibold text-slate-800">{{ formatEta(selectedShippingOrder.estimated_delivery) }}</div>
              </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Tracking Progress</p>
                  <p class="mt-1 text-sm font-semibold text-slate-800">Current stage: {{ orderStatusLabel(selectedShippingOrder) }}</p>
                </div>
                <div class="text-right">
                  <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Seller Approval</p>
                  <p class="mt-1 text-sm font-semibold" :class="approvalClass(selectedShippingOrder.seller_approval_status)">
                    {{ String(selectedShippingOrder.seller_approval_status || 'pending').toUpperCase() }}
                  </p>
                </div>
              </div>

              <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-200">
                <div
                  class="h-full rounded-full bg-sky-500 transition-all"
                  :style="{ width: trackingPercent(selectedShippingOrder) + '%' }"
                ></div>
              </div>

              <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                <div
                  v-for="step in trackingSteps(selectedShippingOrder)"
                  :key="`${selectedShippingOrder.id}-${step.key}`"
                  class="rounded-lg border px-2.5 py-2"
                  :class="step.completed ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-white'"
                >
                  <p class="text-xs font-bold" :class="step.completed ? 'text-emerald-700' : 'text-slate-600'">{{ step.label }}</p>
                  <p class="mt-1 text-[11px] text-slate-500">{{ step.at ? formatDate(step.at) : 'Pending' }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script>
import api from "../../axios";

export default {
  name: 'Orders',
  data() {
    return {
      orders: [],
      loading: true,
      error: '',
      showShippingModal: false,
      selectedShippingOrder: null,
    };
  },
  methods: {
    async fetchOrders() {
      this.loading = true;
      this.error = '';
      try {
        const res = await api.get("/orders");
        const payload = res.data;
        this.orders = Array.isArray(payload)
          ? payload
          : Array.isArray(payload?.data)
          ? payload.data
          : [];
      } catch (err) {
        console.error("❌ Failed to load orders:", err.response?.data || err.message);
        this.error = err?.response?.data?.message || 'Unable to load your orders right now. Please try again.';
      } finally {
        this.loading = false;
      }
    },
    formatDate(date) {
      if (!date) return 'N/A';
      return new Date(date).toLocaleDateString("en-IN", {
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      });
    },
    formatEta(date) {
      if (!date) return 'Calculating...';
      return this.formatDate(date);
    },
    formatPrice(value) {
      const n = Number(value) || 0;
      return n.toLocaleString('en-IN');
    },
    formatStatus(status) {
      const value = String(status || 'pending').trim().toLowerCase();
      return value ? value.toUpperCase() : 'PENDING';
    },
    rawLineTotal(item) {
      return Number(item?.price || 0) * Number(item?.quantity || 1);
    },
    orderSubtotal(order) {
      const subtotal = Number(order?.subtotal);
      if (!Number.isNaN(subtotal) && subtotal > 0) return subtotal;

      return this.normalizedItems(order).reduce((sum, item) => sum + this.rawLineTotal(item), 0);
    },
    orderDiscountAmount(order) {
      return Math.max(0, Number(order?.discount_amount || 0));
    },
    orderShippingFee(order) {
      return Math.max(0, Number(order?.shipping_fee || 0));
    },
    lineDiscountShare(order, item) {
      const subtotal = this.orderSubtotal(order);
      const discount = this.orderDiscountAmount(order);
      const lineRaw = this.rawLineTotal(item);

      if (subtotal <= 0 || discount <= 0 || lineRaw <= 0) return 0;
      return (lineRaw / subtotal) * discount;
    },
    discountedLineTotal(order, item) {
      const finalLine = this.rawLineTotal(item) - this.lineDiscountShare(order, item);
      return Math.max(0, finalLine);
    },
    discountedUnitPrice(order, item) {
      const qty = Math.max(1, Number(item?.quantity || 1));
      return this.discountedLineTotal(order, item) / qty;
    },
    orderStatusLabel(order) {
      const status = String(order?.delivery_status || order?.status || '').trim().toLowerCase();
      if (!status) return 'Processing';
      if (status === 'out_for_delivery') return 'Out for delivery';
      if (['delivered', 'shipped', 'out for delivery'].includes(status)) return status;
      if (['cancelled', 'canceled', 'refunded'].includes(status)) return status;
      return 'Processing';
    },
    normalizedItems(order) {
      const source = order?.items_details?.length ? order.items_details : order?.items;

      if (Array.isArray(source)) return source;
      const items = source;

      if (!items) return [];

      if (typeof items === 'string') {
        try {
          const parsed = JSON.parse(items);
          return Array.isArray(parsed) ? parsed : [];
        } catch {
          return [];
        }
      }

      return Array.isArray(items) ? items : [];
    },
    trackingSteps(order) {
      if (Array.isArray(order?.tracking_timeline) && order.tracking_timeline.length) {
        return order.tracking_timeline;
      }

      const status = String(order?.status || '').toLowerCase();
      const completed = {
        ordered: true,
        seller_approved: ['approved'].includes(String(order?.seller_approval_status || '').toLowerCase()),
        processing: ['processing', 'shipped', 'out_for_delivery', 'out for delivery', 'delivered'].includes(status),
        shipped: ['shipped', 'out_for_delivery', 'out for delivery', 'delivered'].includes(status),
        out_for_delivery: ['out_for_delivery', 'out for delivery', 'delivered'].includes(status),
        delivered: ['delivered'].includes(status),
      };

      return [
        { key: 'ordered', label: 'Order placed', completed: completed.ordered, at: order?.created_at },
        { key: 'seller_approved', label: 'Seller approved', completed: completed.seller_approved, at: order?.seller_approved_at },
        { key: 'processing', label: 'Processing', completed: completed.processing, at: order?.processing_at },
        { key: 'shipped', label: 'Shipped', completed: completed.shipped, at: order?.shipped_at },
        { key: 'out_for_delivery', label: 'Out for delivery', completed: completed.out_for_delivery, at: order?.out_for_delivery_at },
        { key: 'delivered', label: 'Delivered', completed: completed.delivered, at: order?.delivered_at },
      ];
    },
    trackingPercent(order) {
      const steps = this.trackingSteps(order);
      if (!steps.length) return 0;
      const done = steps.filter((step) => !!step.completed).length;
      return Math.round((done / steps.length) * 100);
    },
    approvalClass(status) {
      const value = String(status || '').toLowerCase();
      if (value === 'approved') return 'text-emerald-700';
      if (value === 'rejected') return 'text-rose-700';
      return 'text-amber-700';
    },
    statusClass(status) {
      const s = String(status || '').toLowerCase();
      if (s === 'paid' || s === 'completed' || s === 'success') {
        return 'bg-emerald-100 text-emerald-700';
      }
      if (s === 'failed' || s === 'cancelled' || s === 'refunded') {
        return 'bg-rose-100 text-rose-700';
      }
      return 'bg-amber-100 text-amber-700';
    },
    openShippingDetails(order) {
      this.selectedShippingOrder = order;
      this.showShippingModal = true;
    },
    closeShippingDetails() {
      this.showShippingModal = false;
      this.selectedShippingOrder = null;
    },
  },
  computed: {
    orderStats() {
      const list = Array.isArray(this.orders) ? this.orders : []

      return {
        total: list.length,
        pending: list.filter((order) => String(order.payment_status || '').toLowerCase() === 'pending').length,
        paid: list.filter((order) => ['paid', 'completed', 'success'].includes(String(order.payment_status || '').toLowerCase())).length
      }
    }
  },
  mounted() {
    this.fetchOrders();
  },
};
</script>

<style scoped>
/* Tailwind-first page, no additional scoped styles required. */
</style>
