<template>
  <div class="dash-glass p-5 transition-[transform,box-shadow] duration-200 hover:-translate-y-0.5 hover:shadow-lg" data-intro="kpi">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[var(--dash-muted)]">{{ label }}</p>
        <p class="mt-2 text-2xl sm:text-[28px] font-semibold text-[var(--dash-ink)] dash-kpi-value" data-intro="kpi-value" :data-value="value" :data-format="format">
          {{ display }}
        </p>
        <div v-if="delta !== null && delta !== undefined" class="mt-2 inline-flex items-center gap-1 text-xs font-medium"
          :class="delta >= 0 ? 'text-[var(--dash-positive)]' : 'text-[var(--dash-negative)]'">
          <svg class="w-3.5 h-3.5" :class="delta < 0 ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25"/></svg>
          <span>{{ delta >= 0 ? '+' : '' }}{{ delta }}%</span>
          <span class="text-[var(--dash-muted)] font-normal">vs période préc.</span>
        </div>
      </div>
      <div class="shrink-0 w-10 h-10 rounded-2xl flex items-center justify-center" :style="{ background: `linear-gradient(135deg, ${color}, ${color}cc)`, color: '#fff' }">
        <component v-if="icon" :is="icon" class="w-5 h-5" />
      </div>
    </div>
    <div class="mt-4">
      <Sparkline :data="sparkline" :color="color" :width="220" :height="40" class="w-full h-10" />
    </div>
  </div>
</template>
<script setup>
import Sparkline from './Sparkline.vue'
defineProps({
  label: String, value: { type: Number, default: 0 }, display: String,
  delta: { type: Number, default: null }, sparkline: { type: Array, default: () => [] },
  icon: [Object, Function], color: { type: String, default: '#4A6FD4' }, format: { type: String, default: 'number' },
})
</script>
