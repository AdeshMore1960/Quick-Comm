<template>

  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-12">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.16),transparent_52%)]"></div>
    <div class="pointer-events-none absolute -left-20 top-12 -z-10 h-52 w-52 rounded-full bg-sky-200/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 bottom-8 -z-10 h-56 w-56 rounded-full bg-slate-200/40 blur-3xl"></div>

    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="grid gap-5 lg:grid-cols-[1fr_320px]">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
          <h1 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">Seller Application</h1>
          <p class="mt-1 text-sm text-slate-500">Submit your store details to request seller access.</p>

          <div v-if="error" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
            {{ error }}
          </div>

          <div v-if="success" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
            {{ success }}
          </div>

          <form class="mt-5 space-y-4" @submit.prevent="submitApplication">
            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Store Name</label>
                <input v-model.trim="form.store_name" type="text" required class="field" placeholder="Your store name" />
              </div>
              <div>
                <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Phone</label>
                <input v-model.trim="form.phone" type="text" required class="field" placeholder="Contact number" />
              </div>
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">GST Number</label>
              <input v-model.trim="form.gst_number" type="text" required class="field" placeholder="GST number" />
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Business Address</label>
              <textarea v-model.trim="form.address" rows="3" required class="field" placeholder="Business address"></textarea>
            </div>

            <div>
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-slate-500">Store Description</label>
              <textarea v-model.trim="form.description" rows="4" required class="field" placeholder="What do you sell?"></textarea>
            </div>

            <button
              type="submit"
              class="inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
              :disabled="submitting || !canSubmit"
            >
              {{ submitLabel }}
            </button>
          </form>
        </div>

        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <h2 class="text-lg font-black tracking-tight text-slate-900">Application Status</h2>

          <div v-if="loadingStatus" class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
            Loading status...
          </div>

          <div v-else class="mt-4 space-y-3">
            <div class="rounded-xl border px-3 py-2.5" :class="statusBoxClass">
              <p class="text-[11px] font-bold uppercase tracking-[0.1em]">Current Status</p>
              <p class="mt-1 text-sm font-black">{{ normalizedStatusLabel }}</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700">
              <p><span class="font-semibold">Applied At:</span> {{ formatDate(status.applied_at) }}</p>
              <p class="mt-1"><span class="font-semibold">Approved At:</span> {{ formatDate(status.approved_at) }}</p>
              <p class="mt-1"><span class="font-semibold">Rejected At:</span> {{ formatDate(status.rejected_at) }}</p>
            </div>

            <div v-if="status.rejection_reason" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-sm text-rose-700">
              <p class="font-semibold">Rejection Reason</p>
              <p class="mt-1">{{ status.rejection_reason }}</p>
            </div>

            <div class="rounded-xl border border-slate-200 px-3 py-2.5 text-xs text-slate-500">
              Approved users can access the seller dashboard at /seller/dashboard.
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
  name: 'SellerApplication',
  data() {
    return {
      loadingStatus: true,
      submitting: false,
      error: '',
      success: '',
      status: {
        status: null,
        applied_at: null,
        approved_at: null,
        rejected_at: null,
        rejection_reason: null,
      },
      form: {
        store_name: '',
        phone: '',
        gst_number: '',
        address: '',
        description: '',
      },
    };
  },
  computed: {
    normalizedStatus() {
      return String(this.status?.status || '').toLowerCase();
    },
    normalizedStatusLabel() {
      return this.normalizedStatus ? this.normalizedStatus.toUpperCase() : 'NOT APPLIED';
    },
    canSubmit() {
      return !!(
        this.form.store_name &&
        this.form.phone &&
        this.form.gst_number &&
        this.form.address &&
        this.form.description
      );
    },
    canReapply() {
      return this.normalizedStatus === 'rejected';
    },
    statusBoxClass() {
      if (this.normalizedStatus === 'approved') return 'border-emerald-200 bg-emerald-50 text-emerald-700';
      if (this.normalizedStatus === 'rejected') return 'border-rose-200 bg-rose-50 text-rose-700';
      if (this.normalizedStatus === 'pending') return 'border-amber-200 bg-amber-50 text-amber-700';
      return 'border-slate-200 bg-white text-slate-700';
    },
    submitLabel() {
      if (this.submitting) return this.canReapply ? 'Reapplying...' : 'Submitting...';
      return this.canReapply ? 'Reapply as Seller' : 'Apply as Seller';
    },
  },
  mounted() {
    this.fetchStatus();
  },
  methods: {
    async fetchStatus() {
      this.loadingStatus = true;
      this.error = '';
      try {
        const { data } = await api.get('/seller/application-status');
        this.status = {
          status: data?.status || null,
          applied_at: data?.applied_at || null,
          approved_at: data?.approved_at || null,
          rejected_at: data?.rejected_at || null,
          rejection_reason: data?.rejection_reason || null,
        };

        if (data?.application && typeof data.application === 'object') {
          this.form.store_name = data.application.store_name || this.form.store_name;
          this.form.phone = data.application.phone || this.form.phone;
          this.form.gst_number = data.application.gst_number || this.form.gst_number;
          this.form.address = data.application.address || this.form.address;
          this.form.description = data.application.description || this.form.description;
        }
      } catch (err) {
        this.error = err?.response?.data?.message || 'Failed to load seller application status.';
      } finally {
        this.loadingStatus = false;
      }
    },
    async submitApplication() {
      this.submitting = true;
      this.error = '';
      this.success = '';

      const endpoint = this.canReapply ? '/seller/reapply' : '/seller/apply';

      try {
        const { data } = await api.post(endpoint, this.form);
        this.success = data?.message || (this.canReapply ? 'Reapplication submitted.' : 'Application submitted.');
        await this.fetchStatus();
      } catch (err) {
        const validation = err?.response?.data?.errors;
        const validationText = validation ? Object.values(validation).flat().join(' ') : null;
        this.error = validationText || err?.response?.data?.message || 'Failed to submit seller application.';
      } finally {
        this.submitting = false;
      }
    },
    formatDate(value) {
      if (!value) return 'N/A';
      const parsed = new Date(value);
      if (Number.isNaN(parsed.getTime())) return 'N/A';
      return parsed.toLocaleString('en-IN', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
      });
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
