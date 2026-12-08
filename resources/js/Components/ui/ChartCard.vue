<template>
  <div class="dash-glass p-5 sm:p-6" data-intro="chart">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-4">
      <div>
        <h3 class="text-[15px] font-semibold text-[var(--dash-ink)]">{{ title }}</h3>
        <p v-if="subtitle" class="text-xs text-[var(--dash-muted)] mt-0.5">{{ subtitle }}</p>
      </div>
      <div class="flex items-center gap-3 text-xs text-[var(--dash-muted)]">
        <span v-for="l in legends" :key="l.label" class="inline-flex items-center gap-1.5">
          <span class="w-2.5 h-2.5 rounded-sm" :style="{ background: l.color }" />
          {{ l.label }}
        </span>
        <slot name="actions" />
      </div>
    </div>
    <slot />
  </div>
</template>
<script setup>
defineProps({ title: String, subtitle: String, legends: { type: Array, default: () => [] } })
</script>
