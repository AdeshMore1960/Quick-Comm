<template>
  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-10">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(14,165,233,0.12),transparent_36%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.14),transparent_48%)]"></div>

    <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
      <div class="rounded-[28px] border border-slate-200 bg-white/90 p-5 shadow-sm backdrop-blur sm:p-7">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
          <div class="max-w-2xl">
            <p class="text-[11px] font-black uppercase tracking-[0.24em] text-sky-700">Returns center</p>
            <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-900 sm:text-[2.6rem]">Returns & Refund Status</h1>
            <p class="mt-3 text-sm leading-6 text-slate-600">
              Raise a return request and track refund status. Refund entries appear after a return is approved and processed.
            </p>
          </div>

          <div class="grid min-w-full gap-3 sm:grid-cols-3 lg:min-w-[420px]">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
              <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500">Eligible orders</p>
              <p class="mt-1 text-2xl font-black text-slate-900">{{ returnStats.eligibleOrders }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
              <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500">Open returns</p>
              <p class="mt-1 text-2xl font-black text-slate-900">{{ returnStats.openReturns }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
              <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500">Refunded</p>
              <p class="mt-1 text-2xl font-black text-slate-900">₹{{ formatPrice(returnStats.refundedAmount) }}</p>
            </div>
          </div>
        </div>
      </div>

      <div v-if="error" class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
        {{ error }}
      </div>

      <div v-if="isScopedToOrder && selectedOrder" class="mt-4 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-medium text-sky-800">
        Return flow is opened for Order #{{ selectedOrder.id }} from My Orders. This page is currently focused on that order only.
      </div>

      <div v-if="success" class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
        {{ success }}
      </div>

      <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1.35fr)_360px]">
        <div class="space-y-6">
          <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start gap-3">
              <div>
                <h2 class="text-xl font-black tracking-tight text-slate-900">Request a return</h2>
                <p class="mt-1 text-sm text-slate-500">
                  {{
                    isScopedToOrder
                      ? 'You are creating a return for the selected order from My Orders.'
                      : 'Choose an order, select the affected items, and send one clean request.'
                  }}
                </p>
              </div>
            </div>

            <div v-if="visibleEligibleOrders.length && !isScopedToOrder" class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-4">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">Quick select</span>
                <button
                  v-for="order in visibleEligibleOrders.slice(0, 4)"
                  :key="order.id"
                  type="button"
                  class="rounded-full border px-3 py-1.5 text-sm font-semibold transition"
                  :class="Number(form.orderId) === Number(order.id) ? 'border-sky-300 bg-sky-100 text-sky-800' : 'border-slate-300 bg-white text-slate-700 hover:border-slate-400'"
                  @click="selectOrder(order.id)"
                >
                  Order #{{ order.id }}
                </button>
              </div>
            </div>

            <form class="mt-5 space-y-5" @submit.prevent="submitReturn">
              <div class="grid gap-4 sm:grid-cols-3">
                <div>
                  <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">
                    {{ isScopedToOrder ? 'Selected order' : 'Select order' }}
                  </label>

                  <div v-if="isScopedToOrder && selectedOrder" class="field bg-slate-100 font-semibold">
                    Order #{{ selectedOrder.id }} · ₹{{ formatPrice(selectedOrder.total_amount) }}
                  </div>

                  <select v-else v-model.number="form.orderId" class="field" required @change="prepareItemsForOrder">
                    <option :value="0">Choose an order</option>
                    <option v-for="order in visibleOrders" :key="order.id" :value="order.id">
                      Order #{{ order.id }} · ₹{{ formatPrice(order.total_amount) }}
                    </option>
                  </select>
                </div>

                <div>
                  <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Request type</label>
                  <select v-model="form.resolutionPreference" class="field" required>
                    <option value="refund">Refund</option>
                    <option value="replacement">Replacement</option>
                  </select>
                </div>

                <div>
                  <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Reason</label>
                  <select v-model="form.reason" class="field" required>
                    <option value="defective">Defective</option>
                    <option value="damaged">Damaged</option>
                    <option value="not_as_described">Not as described</option>
                    <option value="wrong_item">Wrong item</option>
                    <option value="changed_mind">Changed mind</option>
                    <option value="other">Other</option>
                  </select>
                </div>
              </div>

              <div v-if="selectedOrder" class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                  <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500">Selected order</p>
                    <h3 class="mt-1 text-lg font-black text-slate-900">Order #{{ selectedOrder.id }}</h3>
                  </div>
                  <span class="rounded-full px-3 py-1 text-xs font-black uppercase tracking-[0.12em]" :class="selectedOrderContext?.can_return ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'">
                    {{ selectedOrderContext?.can_return ? `${selectedOrderContext.days_left} day(s) left` : 'Window closed' }}
                  </span>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                  <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Order status</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">{{ selectedOrder.delivery_status || selectedOrder.status || 'Pending' }}</p>
                  </div>
                  <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Return window</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">{{ formatDate(selectedOrderContext.return_window_ends_at) }}</p>
                  </div>
                  <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-slate-500">Order total</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">₹{{ formatPrice(selectedOrder.total_amount) }}</p>
                  </div>
                </div>

                <p class="mt-4 text-sm text-slate-600">{{ selectedOrderContext.message }}</p>
              </div>

              <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Description</label>
                <textarea
                  v-model.trim="form.description"
                  rows="4"
                  class="field"
                  placeholder="Briefly describe the issue, for example damage, wrong size, missing accessories, or pickup notes."
                ></textarea>
              </div>

              <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                  <p class="text-xs font-black uppercase tracking-[0.12em] text-slate-500">Items to return</p>
                  <p class="text-xs text-slate-500">Select only the items you want {{ form.resolutionPreference === 'replacement' ? 'replaced' : 'refunded' }}</p>
                </div>

                <div v-if="returnItems.length" class="divide-y divide-slate-200">
                  <div v-for="(item, index) in returnItems" :key="`${item.product_id}-${index}`" class="grid gap-3 px-4 py-4 sm:grid-cols-[minmax(0,1fr)_120px_92px] sm:items-center">
                    <label class="flex min-w-0 items-start gap-3">
                      <input v-model="item.selected" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500" />
                      <span class="min-w-0">
                        <span class="block truncate text-sm font-semibold text-slate-900">{{ item.name }}</span>
                        <span class="mt-1 block text-xs text-slate-500">Qty ordered: {{ item.maxQty }} · ₹{{ formatPrice(item.price || 0) }} each</span>
                      </span>
                    </label>

                    <p class="text-sm font-semibold text-slate-600">{{ item.selected ? 'Selected' : 'Not selected' }}</p>

                    <input
                      v-model.number="item.quantity"
                      type="number"
                      min="1"
                      :max="item.maxQty"
                      class="field"
                      :disabled="!item.selected"
                    />
                  </div>
                </div>

                <div v-else class="px-4 py-5 text-sm text-slate-500">
                  {{ isScopedToOrder ? 'No returnable items are available for this order.' : 'Choose an order to load the items that can be returned.' }}
                </div>
              </div>

              <button
                type="submit"
                class="inline-flex w-full items-center justify-center rounded-2xl bg-slate-900 px-4 py-3 text-sm font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="submitting || !form.orderId || !selectedOrderContext?.can_return"
              >
                {{ submitting ? 'Submitting request...' : `Submit ${form.resolutionPreference === 'replacement' ? 'replacement' : 'refund'} request` }}
              </button>
            </form>
          </div>

          <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-start justify-between gap-3">
              <div>
                <h2 class="text-xl font-black tracking-tight text-slate-900">Return history</h2>
                <p class="mt-1 text-sm text-slate-500">Your latest return requests and refund state in one list.</p>
              </div>
              <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold uppercase tracking-[0.12em] text-slate-700">{{ visibleReturns.length }} requests</span>
            </div>

            <div v-if="loadingReturns" class="mt-4 text-sm text-slate-600">Loading return history...</div>

            <div v-else-if="visibleReturns.length" class="mt-4 space-y-3">
              <article v-for="ret in visibleReturns" :key="ret.id" class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                  <div>
                    <p class="text-sm font-black text-slate-900">Return #{{ ret.id }}</p>
                    <p class="mt-1 text-xs text-slate-500">Order #{{ ret.order_id }} · Requested {{ formatDate(ret.requested_at || ret.created_at) }}</p>
                  </div>
                  <span class="rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-[0.12em]" :class="statusClass(ret.status)">
                    {{ formatStatus(ret.status) }}
                  </span>
                </div>

                <div class="mt-3 grid gap-3 sm:grid-cols-[minmax(0,1fr)_180px] sm:items-start">
                  <div>
                    <p class="text-sm text-slate-700">Request type: <span class="font-semibold text-slate-900">{{ formatResolutionPreference(ret.resolution_preference) }}</span></p>
                    <p class="text-sm text-slate-700">Reason: <span class="font-semibold text-slate-900">{{ formatReason(ret.reason) }}</span></p>
                    <p class="mt-2 text-xs text-slate-500">{{ formatReturnItems(ret) }}</p>
                  </div>

                  <div v-if="ret.refund" class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-xs text-emerald-800">
                    <p class="font-bold uppercase tracking-[0.1em] text-emerald-700">Refund</p>
                    <p class="mt-1">₹{{ formatPrice(ret.refund.amount) }} · {{ formatStatus(ret.refund.status) }}</p>
                  </div>
                </div>
              </article>
            </div>

            <div v-else class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-5 text-sm text-slate-600">
              {{
                isScopedToOrder
                  ? 'No return requests found for this order yet.'
                  : 'No return requests yet. Once an order is eligible, select it above to start the process.'
              }}
            </div>
          </div>
        </div>

        <aside class="space-y-6">
          <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-start justify-between gap-3">
              <div>
                <h2 class="text-lg font-black tracking-tight text-slate-900">Refund summary</h2>
                <p class="mt-1 text-sm text-slate-500">A compact summary for the selected order.</p>
              </div>
              <button
                type="button"
                class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold uppercase tracking-[0.08em] text-slate-700 transition hover:bg-slate-50"
                @click="checkRefundStatus"
                :disabled="!form.orderId || checkingRefund"
              >
                Refresh
              </button>
            </div>

            <div v-if="refundStatus" class="mt-4 space-y-3">
              <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                  <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">Refunded so far</p>
                  <p class="mt-1 text-lg font-black text-slate-900">₹{{ formatPrice(refundStatus.total_refunded) }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                  <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">Refund in progress</p>
                  <p class="mt-1 text-lg font-black" :class="refundStatus.pending_refunds ? 'text-amber-700' : 'text-emerald-700'">
                    {{ refundStatus.pending_refunds ? 'In progress' : 'None pending' }}
                  </p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                  <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">Return window</p>
                  <p class="mt-1 text-lg font-black text-slate-900">{{ formatDate(refundStatus.return_context?.return_window_ends_at) }}</p>
                </div>
              </div>

              <div v-if="refundStatus.refunds?.length" class="space-y-2 border-t border-slate-200 pt-3">
                <div v-for="refund in refundStatus.refunds" :key="refund.id" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                  <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-semibold text-slate-900">₹{{ formatPrice(refund.amount) }}</p>
                    <span class="rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-[0.12em]" :class="statusClass(refund.status)">{{ formatStatus(refund.status) }}</span>
                  </div>
                  <p class="mt-1 text-xs text-slate-500">{{ refund.reason || 'Refund recorded against original payment method.' }}</p>
                </div>
              </div>
            </div>

            <div v-else class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-5 text-sm text-slate-600">
              {{ isScopedToOrder ? 'No refund yet for this order. Refund details appear after return approval/completion. Click Refresh to fetch the latest status.' : 'Select an order to check refund status. Refund details appear after return approval/completion.' }}
            </div>
          </div>

          <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-black tracking-tight text-slate-900">How it works</h2>
            <div class="mt-4 space-y-3">
              <div v-for="step in returnFlowSteps" :key="step.key" class="rounded-2xl border px-3 py-3" :class="step.completed ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-slate-50'">
                <p class="text-xs font-black uppercase tracking-[0.1em]" :class="step.completed ? 'text-emerald-700' : 'text-slate-500'">{{ step.label }}</p>
                <p class="mt-1 text-sm text-slate-700">{{ step.description }}</p>
              </div>
            </div>

            <div class="mt-4 border-t border-slate-200 pt-4 text-sm text-slate-600">
              <p>Returns stay open for 30 days from delivery when available, otherwise from order creation.</p>
              <p class="mt-2">Refunds go back to the original payment method, and coupon reversals can be handled when the return completes.</p>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </section>
</template>

<script>
import api from '../../axios';

export default {
  name: 'Returns',
  data() {
    return {
      loadingReturns: true,
      checkingRefund: false,
      submitting: false,
      orders: [],
      returns: [],
      scopedOrderId: 0,
      returnItems: [],
      refundStatus: null,
      error: '',
      success: '',
      form: {
        orderId: 0,
        resolutionPreference: 'refund',
        reason: 'defective',
        description: '',
      },
    };
  },
  computed: {
    isScopedToOrder() {
      return Number(this.scopedOrderId) > 0;
    },
    visibleOrders() {
      if (!this.isScopedToOrder) return this.orders;
      return this.orders.filter((order) => Number(order.id) === Number(this.scopedOrderId));
    },
    visibleEligibleOrders() {
      if (!this.isScopedToOrder) return this.eligibleOrders;
      return this.eligibleOrders.filter((order) => Number(order.id) === Number(this.scopedOrderId));
    },
    visibleReturns() {
      if (!this.isScopedToOrder) return this.returns;
      return this.returns.filter((ret) => Number(ret.order_id) === Number(this.scopedOrderId));
    },
    selectedOrder() {
      return this.visibleOrders.find((order) => Number(order.id) === Number(this.form.orderId)) || null;
    },
    selectedOrderContext() {
      return this.getReturnContext(this.selectedOrder);
    },
    eligibleOrders() {
      return this.orders.filter((order) => this.getReturnContext(order).can_return);
    },
    selectedReturn() {
      if (!this.form.orderId) return null;
      return this.returns.find((ret) => Number(ret.order_id) === Number(this.form.orderId)) || null;
    },
    returnStats() {
      const refundedAmount = this.visibleReturns.reduce((total, ret) => {
        const refund = ret?.refund;
        if (!refund || String(refund.status || '').toLowerCase() !== 'completed') return total;
        return total + Number(refund.amount || 0);
      }, 0);

      return {
        eligibleOrders: this.visibleEligibleOrders.length,
        openReturns: this.visibleReturns.filter((ret) => !['completed', 'rejected', 'failed'].includes(String(ret.status || '').toLowerCase())).length,
        refundedAmount,
      };
    },
    returnFlowSteps() {
      if (this.selectedReturn?.timeline?.length) {
        return this.selectedReturn.timeline.map((step) => ({
          ...step,
          description: step.completed
            ? `${step.label} completed on ${this.formatDate(step.at)}`
            : 'Waiting for the next step in the return workflow.',
        }));
      }

      const orderStep = {
        key: 'order',
        label: 'Order selected',
        completed: !!this.selectedOrder,
        description: this.selectedOrder
          ? `Order #${this.selectedOrder.id} is loaded with ${this.selectedOrderItems.length} item(s).`
          : 'Select an order to begin the return flow.',
      };

      const itemStep = {
        key: 'items',
        label: 'Items chosen',
        completed: this.returnItems.some((item) => item.selected),
        description: this.returnItems.some((item) => item.selected)
          ? 'At least one product has been marked for return.'
          : 'Pick the product(s) and quantity you want to send back.',
      };

      const refundStep = {
        key: 'refund',
        label: 'Refund tracking',
        completed: !!this.refundStatus,
        description: this.refundStatus
          ? `Refund status loaded for order #${this.refundStatus.order_id}.`
          : 'Refresh the refund summary to see the payout state.',
      };

      return [orderStep, itemStep, refundStep];
    },
    selectedOrderItems() {
      return this.normalizeItems(this.selectedOrder);
    },
  },
  mounted() {
    this.fetchData();
  },
  methods: {
    async fetchData() {
      await Promise.all([this.fetchOrders(), this.fetchReturns()]);

      const requestedOrderId = Number(this.$route.query.orderId || 0);
      if (requestedOrderId) {
        this.scopedOrderId = requestedOrderId;
        const requestedOrderExists = this.orders.some((order) => Number(order.id) === requestedOrderId);

        if (!requestedOrderExists) {
          this.scopedOrderId = 0;
          this.error = `Order #${requestedOrderId} was not found in your account.`;
          return;
        }

        this.form.orderId = requestedOrderId;
        this.prepareItemsForOrder();
        await this.checkRefundStatus(true);
        return;
      }

      this.scopedOrderId = 0;
    },
    async fetchOrders() {
      try {
        const { data } = await api.get('/orders');
        this.orders = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : [];
      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to load orders.';
      }
    },
    async fetchReturns() {
      this.loadingReturns = true;
      try {
        const { data } = await api.get('/returns');
        this.returns = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : [];
      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to load returns.';
      } finally {
        this.loadingReturns = false;
      }
    },
    selectOrder(orderId) {
      this.form.orderId = Number(orderId);
      this.prepareItemsForOrder();
    },
    getReturnContext(order) {
      const fallback = {
        can_return: false,
        days_left: 0,
        return_window_ends_at: null,
        message: 'Select an order to see return eligibility.',
      };

      if (!order) return fallback;

      return order.return_context || order.returnContext || fallback;
    },
    normalizeItems(order) {
      const source = order?.items_details?.length ? order.items_details : order?.items;
      if (Array.isArray(source)) return source;

      if (typeof source === 'string') {
        try {
          const parsed = JSON.parse(source);
          return Array.isArray(parsed) ? parsed : [];
        } catch {
          return [];
        }
      }

      return [];
    },
    prepareItemsForOrder() {
      const order = this.selectedOrder;
      const items = this.normalizeItems(order);

      this.returnItems = items
        .map((item) => {
          const productId = Number(item.product_id || item.product?.id || 0);
          const maxQty = Number(item.quantity || 0);

          if (!productId || maxQty <= 0) return null;

          return {
            product_id: productId,
            name: item.name || item.product?.name || `Product #${productId}`,
            price: Number(item.price || item.product?.price || 0),
            maxQty,
            quantity: 1,
            selected: false,
          };
        })
        .filter(Boolean);

      this.refundStatus = null;
    },
    openReturnSummary(ret) {
      if (ret?.order_id) {
        this.form.orderId = Number(ret.order_id);
        this.prepareItemsForOrder();
        this.checkRefundStatus();
      }
    },
    buildReturnContext(order) {
      const createdAt = order?.delivered_at || order?.created_at;

      if (!createdAt) {
        return {
          can_return: false,
          days_left: 0,
          is_window_open: false,
          return_window_ends_at: null,
          message: 'Order date not available yet.',
        };
      }

      const expiry = new Date(createdAt);
      expiry.setDate(expiry.getDate() + 30);
      const now = new Date();
      const isWindowOpen = expiry.getTime() > now.getTime();
      const daysLeft = Math.max(0, Math.ceil((expiry.getTime() - now.getTime()) / (1000 * 60 * 60 * 24)));

      return {
        can_return: isWindowOpen && !['cancelled', 'canceled'].includes(String(order?.status || '').toLowerCase()),
        days_left: daysLeft,
        is_window_open: isWindowOpen,
        return_window_ends_at: expiry.toISOString(),
        message: isWindowOpen ? 'Return request can be raised from this order.' : 'The return window for this order has expired.',
      };
    },
    statusChipClass(order) {
      const context = this.getReturnContext(order);
      return context.can_return ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600';
    },
    orderBadgeText(order) {
      const context = this.getReturnContext(order);
      return context.can_return ? 'Eligible' : 'Closed';
    },
    returnWindowLabel(order) {
      const context = this.getReturnContext(order);
      if (!context.return_window_ends_at) return context.message || 'Return window unavailable';
      if (!context.can_return) return context.message || 'Return window closed';
      if (context.days_left <= 0) return 'Last day to return';
      if (context.days_left === 1) return '1 day left to return';
      return `${context.days_left} days left to return`;
    },
    async submitReturn() {
      this.submitting = true;
      this.error = '';
      this.success = '';

      try {
        const items = this.returnItems
          .filter((item) => item.selected)
          .map((item) => ({
            product_id: item.product_id,
            quantity: Math.min(Math.max(Number(item.quantity) || 1, 1), item.maxQty),
          }));

        if (!this.form.orderId) {
          throw new Error('Please select an order.');
        }

        if (!this.selectedOrderContext?.can_return) {
          throw new Error('This order is outside the return window.');
        }

        if (!items.length) {
          throw new Error('Select at least one item to return.');
        }

        const { data } = await api.post(`/orders/${this.form.orderId}/return`, {
          resolution_preference: this.form.resolutionPreference,
          reason: this.form.reason,
          description: this.form.description,
          items,
        });

        this.success = data?.message || 'Return request submitted.';
        await this.fetchReturns();
        await this.checkRefundStatus(true);
        this.prepareItemsForOrder();
      } catch (err) {
        this.error = err?.response?.data?.message || err.message || 'Failed to submit return request.';
      } finally {
        this.submitting = false;
      }
    },
    async checkRefundStatus(silent = false) {
      if (!this.form.orderId) return;

      this.checkingRefund = true;
      if (!silent) {
        this.error = '';
      }

      try {
        const { data } = await api.get(`/orders/${this.form.orderId}/refund-status`);
        this.refundStatus = data;
      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to fetch refund status.';
      } finally {
        this.checkingRefund = false;
      }
    },
    formatPrice(value) {
      return (Number(value) || 0).toLocaleString('en-IN');
    },
    formatDate(value) {
      if (!value) return 'N/A';
      const parsed = new Date(value);
      if (Number.isNaN(parsed.getTime())) return 'N/A';
      return parsed.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    },
    formatStatus(value) {
      return String(value || 'pending').replace(/_/g, ' ').toUpperCase();
    },
    formatReason(value) {
      if (!value) return 'Not specified';

      return String(value)
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase());
    },
    formatResolutionPreference(value) {
      const normalized = String(value || 'refund').toLowerCase();
      return normalized === 'replacement' ? 'Replacement' : 'Refund';
    },
    formatReturnItems(returnRecord) {
      const items = Array.isArray(returnRecord?.items) ? returnRecord.items : [];
      if (!items.length) return 'No item data available.';

      return items
        .map((item) => `${item.name || `Product #${item.product_id}`}${item.quantity ? ` × ${item.quantity}` : ''}`)
        .join(', ');
    },
    statusClass(value) {
      const status = String(value || '').toLowerCase();
      if (['completed', 'approved'].includes(status)) return 'bg-emerald-100 text-emerald-700';
      if (['rejected', 'failed'].includes(status)) return 'bg-rose-100 text-rose-700';
      if (['shipped_back', 'processing'].includes(status)) return 'bg-sky-100 text-sky-700';
      return 'bg-amber-100 text-amber-700';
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
  border-color: rgb(14 165 233);
  box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.16);
}
</style>
