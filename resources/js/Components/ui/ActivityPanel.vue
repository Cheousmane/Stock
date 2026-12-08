<template>
  <div class="dash-glass p-5 sm:p-6 h-full" data-intro="activity">
    <div class="flex flex-col gap-3 mb-4">
      <div class="flex items-center justify-between gap-2">
        <h3 class="text-[15px] font-semibold text-[var(--dash-ink)]">{{ title }}</h3>
        <slot name="actions" />
      </div>
      <div class="flex flex-col sm:flex-row gap-2">
        <PillTabs :tabs="tabs" :model-value="modelValue" @update:model-value="$emit('update:modelValue', $event)" />
        <input v-model="q" type="search" :placeholder="searchPlaceholder" class="sm:ml-auto w-full sm:w-44 px-3 py-1.5 text-xs rounded-xl bg-white/40 dark:bg-white/5 border border-white/50 dark:border-white/10 text-[var(--dash-ink)] placeholder:text-[var(--dash-muted)] focus:outline-none focus:ring-2 focus:ring-[var(--dash-accent)]/30" />
      </div>
    </div>
    <div class="space-y-2 max-h-[340px] overflow-y-auto pr-1">
      <div v-for="item in filtered" :key="item.id" data-intro="activity-item"
        class="flex items-start gap-3 p-2.5 rounded-2xl hover:bg-white/40 dark:hover:bg-white/5 transition-colors duration-150">
        <span class="mt-0.5 w-8 h-8 rounded-xl flex items-center justify-center shrink-0" :style="{ background: item.color + '1f', color: item.color }">
          <component v-if="item.icon" :is="item.icon" class="w-4 h-4" />
          <span v-else class="w-2 h-2 rounded-full" :style="{ background: item.color }" />
        </span>
        <div class="min-w-0 flex-1">
          <p class="text-sm font-medium text-[var(--dash-ink)] truncate">{{ item.title }}</p>
          <p class="text-xs text-[var(--dash-muted)] truncate">{{ item.subtitle }}</p>
        </div>
        <span class="text-[11px] text-[var(--dash-muted)] whitespace-nowrap">{{ item.time }}</span>
      </div>
      <p v-if="!filtered.length" class="text-sm text-[var(--dash-muted)] text-center py-8">Aucune activité</p>
    </div>
  </div>
</template>
<script setup>
import { ref, computed } from 'vue'
import PillTabs from './PillTabs.vue'
const props = defineProps({
  title: { type: String, default: 'Dernières activités' },
  tabs: { type: Array, default: () => [] },
  modelValue: { type: String, default: 'today' },
  items: { type: Array, default: () => [] },
  searchPlaceholder: { type: String, default: 'Rechercher...' },
})
defineEmits(['update:modelValue'])
const q = ref('')
const filtered = computed(() => {
  const s = q.value.toLowerCase().trim()
  if (!s) return props.items
  return props.items.filter(i => (i.title+i.subtitle).toLowerCase().includes(s))
})
</script>
