<template>
  <span :class="['inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold whitespace-nowrap', cls]">
    <span class="w-1.5 h-1.5 rounded-full" :class="dotCls" />
    <slot>{{ label }}</slot>
  </span>
</template>
<script setup>
import { computed } from 'vue'
const props = defineProps({ status: { type: String, default: '' }, label: { type: String, default: '' } })
const map = {
  paid: ['bg-emerald-500/12 text-emerald-700 dark:text-emerald-300', 'bg-emerald-500'],
  payee: ['bg-emerald-500/12 text-emerald-700 dark:text-emerald-300', 'bg-emerald-500'],
  pending: ['bg-amber-500/12 text-amber-700 dark:text-amber-300', 'bg-amber-500'],
  sent: ['bg-blue-500/12 text-blue-700 dark:text-blue-300', 'bg-blue-500'],
  overdue: ['bg-red-500/12 text-red-700 dark:text-red-300', 'bg-red-500'],
  late: ['bg-red-500/12 text-red-700 dark:text-red-300', 'bg-red-500'],
  draft: ['bg-slate-500/12 text-slate-600 dark:text-slate-300', 'bg-slate-400'],
  cancelled: ['bg-slate-500/12 text-slate-600 dark:text-slate-300', 'bg-slate-400'],
}
const norm = computed(() => String(props.status || '').toLowerCase())
const cls = computed(() => (map[norm.value] || map.draft)[0])
const dotCls = computed(() => (map[norm.value] || map.draft)[1])
</script>
