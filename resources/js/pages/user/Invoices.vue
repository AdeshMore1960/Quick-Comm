<template>
  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-10">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(56,189,248,0.12),transparent_45%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.14),transparent_48%)]"></div>

    <div class="mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8">
      <div class="rounded-[28px] border border-slate-200 bg-white/90 p-5 shadow-sm backdrop-blur sm:p-7">
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div class="max-w-2xl">
            <p class="text-[11px] font-black uppercase tracking-[0.24em] text-sky-700">Invoices</p>
            <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-900 sm:text-[2.5rem]">My Invoices</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Track invoice status, open details quickly, and download PDF copies for your orders.</p>
          </div>
          <button class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50" @click="fetchInvoices" :disabled="loading">
            {{ loading ? 'Refreshing...' : 'Refresh' }}
          </button>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-3">
          <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500">Total invoices</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ invoiceStats.total }}</p>
          </div>
          <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500">Paid invoices</p>
            <p class="mt-1 text-2xl font-black text-emerald-700">{{ invoiceStats.paid }}</p>
          </div>
          <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500">Invoice value</p>
            <p class="mt-1 text-2xl font-black text-slate-900">₹{{ formatPrice(invoiceStats.totalAmount) }}</p>
          </div>
        </div>
      </div>

      <div v-if="error" class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
        {{ error }}
      </div>

      <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1.35fr)_360px]">
        <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
          <div class="flex items-start justify-between gap-3">
            <div>
              <h2 class="text-xl font-black tracking-tight text-slate-900">Invoice list</h2>
              <p class="mt-1 text-sm text-slate-500">Download invoice PDFs for your orders.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold uppercase tracking-[0.12em] text-slate-700">{{ invoices.length }} items</span>
          </div>

          <div v-if="loading" class="mt-4 text-sm text-slate-600">Loading invoices...</div>

          <div v-else-if="invoices.length" class="mt-4 overflow-auto rounded-2xl border border-slate-200">
            <table class="min-w-full border-collapse">
              <thead>
                <tr class="bg-slate-50 text-left text-xs font-bold uppercase tracking-[0.08em] text-slate-500">
                  <th class="px-3 py-2.5">Invoice</th>
                  <th class="px-3 py-2.5">Order</th>
                  <th class="px-3 py-2.5">Amount</th>
                  <th class="px-3 py-2.5">Status</th>
                  <th class="px-3 py-2.5">Date</th>
                  <th class="px-3 py-2.5">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="invoice in invoices" :key="invoice.id" class="border-t border-slate-100 text-sm text-slate-700">
                  <td class="px-3 py-3 font-semibold text-slate-900">{{ invoice.invoice_number || ('INV-' + invoice.id) }}</td>
                  <td class="px-3 py-3">#{{ invoice.order_id }}</td>
                  <td class="px-3 py-3">₹{{ formatPrice(invoice.total_amount || invoice.amount) }}</td>
                  <td class="px-3 py-3">
                    <span class="rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-[0.12em]" :class="statusClass(invoice.status)">
                      {{ formatStatus(invoice.status) }}
                    </span>
                  </td>
                  <td class="px-3 py-3">{{ formatDate(invoice.invoice_date || invoice.created_at) }}</td>
                  <td class="px-3 py-3">
                    <div class="flex flex-wrap gap-2">
                      <button class="rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50" @click="downloadInvoice(invoice)">Download</button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div v-else class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4 text-sm text-slate-600">
            No invoices available yet.
          </div>
        </div>

        <aside class="space-y-6">
          <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-black tracking-tight text-slate-900">Quick notes</h2>
            <div class="mt-3 space-y-2 text-sm text-slate-600">
              <p>Invoice PDFs are downloaded from your order-linked invoice record.</p>
              <p>Status updates are visible here after the backend marks them as sent or paid.</p>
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
  name: 'Invoices',
  data() {
    return {
      invoices: [],
      loading: true,
      error: '',
    };
  },
  computed: {
    invoiceStats() {
      const totalAmount = this.invoices.reduce((sum, invoice) => sum + Number(invoice.total_amount || invoice.amount || 0), 0);
      const paid = this.invoices.filter((invoice) => String(invoice.status || '').toLowerCase() === 'paid').length;

      return {
        total: this.invoices.length,
        paid,
        totalAmount,
      };
    },
  },
  mounted() {
    this.fetchInvoices();
  },
  methods: {
    async fetchInvoices() {
      this.loading = true;
      this.error = '';
      try {
        const { data } = await api.get('/invoices');
        this.invoices = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : [];

      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to load invoices.';
      } finally {
        this.loading = false;
      }
    },
    async downloadInvoice(invoice) {
      try {
        const identifier = Number(invoice?.order_id || invoice?.order?.id || 0) || Number(invoice?.id || 0);
        if (!identifier) {
          throw new Error('Invoice identifier is missing.');
        }

        const response = await api.get(`/invoices/${identifier}/download`, { responseType: 'blob' });
        const blob = new Blob([response.data], { type: response.headers['content-type'] || 'application/pdf' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `${invoice.invoice_number || 'invoice-' + (invoice.order_id || invoice.id)}.pdf`;
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
      } catch (err) {
        this.error = err?.response?.data?.message || 'Invoice PDF is not available yet.';
      }
    },
    formatStatus(value) {
      const raw = String(value || 'draft').replace(/_/g, ' ');
      return raw ? raw.toUpperCase() : 'DRAFT';
    },
    statusClass(value) {
      const status = String(value || '').toLowerCase();
      if (status === 'paid') return 'bg-emerald-100 text-emerald-700';
      if (status === 'sent') return 'bg-sky-100 text-sky-700';
      if (status === 'overdue') return 'bg-rose-100 text-rose-700';
      return 'bg-amber-100 text-amber-700';
    },
    formatDate(value) {
      if (!value) return 'N/A';
      const parsed = new Date(value);
      if (Number.isNaN(parsed.getTime())) return 'N/A';
      return parsed.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    },
    formatPrice(value) {
      return (Number(value) || 0).toLocaleString('en-IN');
    },
  },
};
</script>
