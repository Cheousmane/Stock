<template>
  <div class="dash-glass p-5 sm:p-6" :class="hover ? 'transition-[transform,box-shadow] duration-200 hover:-translate-y-0.5' : ''">
    <div v-if="title || $slots.actions" class="flex items-start justify-between gap-3 mb-4">
      <div>
        <h3 v-if="title" class="text-[15px] font-semibold text-[var(--dash-ink)]">{{ title }}</h3>
        <p v-if="subtitle" class="text-xs text-[var(--dash-muted)] mt-0.5">{{ subtitle }}</p>
      </div>
      <slot name="actions" />
    </div>
    <slot />
  </div>
</template>
<script setup>
defineProps({ title: String, subtitle: String, hover: Boolean })
</script>
