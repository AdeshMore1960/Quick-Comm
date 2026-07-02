<template>
  <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
      <div>
        <h1 class="text-xl font-black tracking-tight text-slate-900 sm:text-2xl">{{ title }}</h1>
        <p v-if="subtitle" class="mt-1 text-sm text-slate-500">{{ subtitle }}</p>
      </div>
      <div>
        <slot />
      </div>
    </div>
  </header>
</template>

<script>
export default {
  name: 'AdminHeader',
  props: {
    title: {
      type: String,
      default: 'Admin',
    },
    subtitle: {
      type: String,
      default: '',
    },
  },
};
</script>
