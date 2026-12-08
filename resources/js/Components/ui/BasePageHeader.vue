<template>
  <div data-tour="page-header" class="flex flex-col gap-4 pb-1 xl:flex-row xl:items-end xl:justify-between">
    <div class="min-w-0">
      <p v-if="eyebrow" class="pro-eyebrow">{{ eyebrow }}</p>
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <h1 class="pro-title min-w-0">{{ title }}</h1>
        <slot name="badge" />
      </div>
      <p v-if="subtitle" class="pro-subtitle">{{ subtitle }}</p>
    </div>
    <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2.5 xl:justify-end">
      <slot name="actions" />
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  eyebrow: { type: String, default: '' },
})
</script>
