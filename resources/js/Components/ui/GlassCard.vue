<template>
  <div class="dash-glass p-5 sm:p-6" :class="hover ? 'transition-[transform,box-shadow] duration-200 hover:-translate-y-0.5 hover:shadow-lg' : ''">
    <slot />
  </div>
</template>
<script setup>
defineProps({ hover: { type: Boolean, default: false } })
</script>
