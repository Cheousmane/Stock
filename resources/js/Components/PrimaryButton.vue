<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    class="pb"
    :class="{ 'pb-loading': loading }"
    :aria-busy="loading || undefined"
  >
    <span v-if="loading" class="pb-inner">
      <svg class="pb-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity="0.25"/>
        <path d="M22 12a10 10 0 00-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
      </svg>
      <span>{{ loadingText || 'Chargement...' }}</span>
    </span>
    <span v-else class="pb-inner"><slot /></span>
  </button>
</template>

<script setup>
defineProps({
  type: { type: String, default: 'submit' },
  loading: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  loadingText: { type: String, default: '' },
});
</script>

<style scoped>
.pb {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 46px;
  padding: 0 20px;
  border: 0;
  border-radius: 12px;
  background: var(--auth-accent, #3b5fc4);
  color: var(--auth-on-accent, #ffffff);
  font-size: 14px;
  font-weight: 600;
  font-family: inherit;
  letter-spacing: -0.005em;
  cursor: pointer;
  box-shadow: 0 10px 24px -12px color-mix(in srgb, var(--auth-accent, #3b5fc4) 70%, transparent);
  transition: background-color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease, opacity 0.18s ease;
}
.pb:hover:not(:disabled) {
  background: var(--auth-accent-hover, #3352b0);
  transform: translateY(-1px);
  box-shadow: 0 14px 30px -14px color-mix(in srgb, var(--auth-accent, #3b5fc4) 80%, transparent);
}
.pb:active:not(:disabled) { transform: translateY(0); }
.pb:focus-visible {
  outline: 2px solid var(--auth-accent, #3b5fc4);
  outline-offset: 2px;
  box-shadow: 0 0 0 4px var(--auth-accent-ring, rgba(74, 111, 212, 0.18));
}
.pb:disabled {
  opacity: 0.55;
  cursor: not-allowed;
  box-shadow: none;
  transform: none;
  background: var(--auth-accent, #3b5fc4);
}
.pb-inner { display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
.pb-spin { width: 18px; height: 18px; animation: pb-spin 0.8s linear infinite; }
@keyframes pb-spin { to { transform: rotate(360deg); } }
@media (prefers-reduced-motion: reduce) {
  .pb, .pb-spin { transition: none; animation: none; }
}
</style>
