<template>
  <span
    class="app-logo"
    :style="{ width: size + 'px', height: size + 'px', borderRadius: Math.round(size * 0.28) + 'px' }"
    role="img"
    aria-label="Gestio"
  >
    <svg :width="size" :height="size" viewBox="0 0 48 48" fill="none" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
      <rect x="3" y="3" width="42" height="42" :rx="radius" fill="#4A6FD4" />
      <rect x="3.75" y="3.75" width="40.5" height="40.5" :rx="radius - 1" stroke="#ffffff" stroke-opacity="0.28" stroke-width="1.5" />
      <!-- G monogram -->
      <path
        d="M31 17.5a8.5 8.5 0 1 0 0 13l.2-.2V25h-5.2"
        stroke="#ffffff"
        stroke-width="4.2"
        stroke-linecap="round"
        stroke-linejoin="round"
      />
      <!-- accent dot -->
      <circle cx="34.5" cy="31.5" r="2.2" fill="#F4A9B8" />
    </svg>
  </span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  size: { type: Number, default: 40 },
})

const radius = computed(() => Math.round(props.size * 0.28))
</script>

<style scoped>
.app-logo {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  filter: drop-shadow(0 4px 10px rgb(74 111 212 / 0.3));
  transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), filter 0.25s ease;
}
a:hover > .app-logo, button:hover > .app-logo, .group:hover .app-logo {
  transform: scale(1.04);
  filter: drop-shadow(0 6px 14px rgb(74 111 212 / 0.38));
}
a:active > .app-logo, button:active > .app-logo {
  transform: scale(0.97);
}
</style>
