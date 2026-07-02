<template>
  <article class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
    <div class="absolute right-0 top-0 h-16 w-16 translate-x-4 -translate-y-4 rounded-full bg-sky-100/70 blur-xl"></div>
    <p class="text-xs font-bold uppercase tracking-[0.1em] text-slate-500">{{ title }}</p>
    <p class="mt-2 text-3xl font-black tracking-tight text-slate-900">{{ formattedValue }}</p>
    <p v-if="hint" class="mt-2 text-xs text-slate-500">{{ hint }}</p>
  </article>
</template>

<script>
export default {
  name: 'AdminCard',
  props: {
    title: {
      type: String,
      default: 'Metric',
    },
    value: {
      type: [String, Number],
      default: '-',
    },
    hint: {
      type: String,
      default: '',
    },
  },
  computed: {
    formattedValue() {
      if (typeof this.value === 'number') {
        return this.value.toLocaleString('en-IN');
      }
      return this.value;
    },
  },
};
</script>
