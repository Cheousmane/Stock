<template>
  <div class="inline-flex items-center gap-1 p-1 rounded-2xl bg-white/30 dark:bg-white/5 border border-white/40 dark:border-white/10 backdrop-blur-sm">
    <button v-for="tab in tabs" :key="tab.value" type="button" @click="$emit('update:modelValue', tab.value)"
      :class="['relative px-3.5 py-1.5 text-xs font-semibold rounded-xl transition-[color,background-color,box-shadow] duration-200',
        modelValue === tab.value ? 'bg-white/80 dark:bg-slate-700/80 text-[var(--dash-ink)] shadow-sm' : 'text-[var(--dash-muted)] hover:text-[var(--dash-ink)]']">
      {{ tab.label }}
    </button>
  </div>
</template>
<script setup>
defineProps({ tabs: { type: Array, default: () => [] }, modelValue: { type: String, default: '' } })
defineEmits(['update:modelValue'])
</script>
