<template>
  <div class="ti">
    <div v-if="label || $slots['label-right']" class="ti-label-row">
      <label v-if="label" :for="inputId" class="ti-label">
        {{ label }} <span v-if="required" class="ti-req" aria-hidden="true">*</span>
      </label>
      <slot name="label-right" />
    </div>

    <div class="ti-wrap" :class="{ 'ti-focus': focused, 'ti-error': !!error, 'ti-disabled': disabled }">
      <span v-if="$slots.icon" class="ti-icon" aria-hidden="true"><slot name="icon" /></span>
      <input
        :id="inputId"
        ref="inputEl"
        v-bind="$attrs"
        :type="computedType"
        :value="modelValue"
        :disabled="disabled"
        :required="required"
        :autocomplete="autocomplete"
        :placeholder="placeholder"
        :aria-invalid="!!error"
        :aria-describedby="error ? `${inputId}-error` : (hint ? `${inputId}-hint` : undefined)"
        :list="list || undefined"
        class="ti-input"
        @input="$emit('update:modelValue', $event.target.value)"
        @focus="focused = true; $emit('focus', $event)"
        @blur="focused = false; $emit('blur', $event)"
      />
      <datalist v-if="list && options.length" :id="list">
        <option v-for="opt in options" :key="opt" :value="opt" />
      </datalist>
      <button
        v-if="togglePassword"
        type="button"
        class="ti-toggle"
        :aria-label="showPassword ? $t('auth.hide_password') : $t('auth.show_password')"
        :aria-pressed="showPassword"
        @click="showPassword = !showPassword"
      >
        <svg v-if="!showPassword" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M2.5 10s2.5-4.5 7.5-4.5 7.5 4.5 7.5 4.5-2.5 4.5-7.5 4.5-7.5-4.5-7.5-4.5Z"/><circle cx="10" cy="10" r="2.5"/></svg>
        <svg v-else viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 3l14 14M8.12 8.12A2.5 2.5 0 0010 12.5a2.5 2.5 0 001.77-.73M6.23 6.23C3.78 7.67 2.5 10 2.5 10s2.5 4.5 7.5 4.5a8.4 8.4 0 003.77-.86M10 5.5c5 0 7.5 4.5 7.5 4.5a9.7 9.7 0 01-2.32 2.67"/></svg>
      </button>
      <slot name="right" />
    </div>

    <p v-if="error" :id="`${inputId}-error`" class="ti-error-msg" role="status">{{ error }}</p>
    <p v-else-if="hint" :id="`${inputId}-hint`" class="ti-hint">{{ hint }}</p>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

defineOptions({ inheritAttrs: false });

const { t } = useI18n();

const props = defineProps({
  modelValue: { type: [String, Number], default: '' },
  label: { type: String, default: '' },
  type: { type: String, default: 'text' },
  id: { type: String, default: '' },
  placeholder: { type: String, default: '' },
  autocomplete: { type: String, default: '' },
  error: { type: String, default: '' },
  hint: { type: String, default: '' },
  required: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  togglePassword: { type: Boolean, default: false },
  list: { type: String, default: '' },
  options: { type: Array, default: () => [] },
});

defineEmits(['update:modelValue', 'focus', 'blur']);

const focused = ref(false);
const showPassword = ref(false);
const inputEl = ref(null);
const uid = Math.random().toString(36).slice(2, 9);
const inputId = computed(() => props.id || `ti-${uid}`);
const computedType = computed(() => (props.togglePassword ? (showPassword.value ? 'text' : 'password') : props.type));

defineExpose({ focus: () => inputEl.value?.focus() });
</script>

<style scoped>
.ti { display: flex; flex-direction: column; gap: 7px; }
.ti-label-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.ti-label {
  font-size: 13px;
  font-weight: 600;
  line-height: 1.4;
  color: var(--auth-text, #0f172a);
}
.ti-req { color: var(--auth-error, #c0362c); }
.ti-wrap {
  display: flex;
  align-items: center;
  height: 46px;
  border: 1px solid var(--auth-border, #e2e8f0);
  border-radius: 12px;
  background: var(--auth-input-bg, rgba(255, 255, 255, 0.86));
  transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
}
.ti-wrap:hover:not(.ti-focus):not(.ti-error):not(.ti-disabled) {
  border-color: var(--auth-border-hover, #c6d1e3);
}
.ti-wrap.ti-focus {
  border-color: var(--auth-accent, #3b5fc4);
  box-shadow: 0 0 0 4px var(--auth-accent-ring, rgba(74, 111, 212, 0.18));
}
.ti-wrap.ti-error { border-color: var(--auth-error, #c0362c); }
.ti-wrap.ti-error.ti-focus {
  box-shadow: 0 0 0 4px color-mix(in srgb, var(--auth-error, #c0362c) 16%, transparent);
}
.ti-wrap.ti-disabled { opacity: 0.6; cursor: not-allowed; }
.ti-icon {
  width: 44px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  color: var(--auth-text-subtle, #8a93a6);
  transition: color 0.18s ease;
}
.ti-icon :deep(svg) { width: 17px; height: 17px; }
.ti-focus .ti-icon { color: var(--auth-accent, #3b5fc4); }
.ti-error .ti-icon { color: var(--auth-error, #c0362c); }
.ti-input {
  flex: 1;
  min-width: 0;
  width: 100%;
  height: 100%;
  padding: 0 14px 0 0;
  border: 0;
  outline: none;
  background: transparent !important;
  font-size: 14px;
  line-height: 1.5;
  color: var(--auth-text, #0f172a);
  font-family: inherit;
}
.ti-input:focus-visible { outline: none; }
/* Masque les décorations natives (flèche datalist, icônes d'autofill). */
.ti-input::-webkit-calendar-picker-indicator,
.ti-input::-webkit-contacts-auto-fill-button,
.ti-input::-webkit-credentials-auto-fill-button {
  display: none !important;
  visibility: hidden !important;
  pointer-events: none !important;
}
.ti-input::placeholder { color: var(--auth-text-subtle, #8a93a6); }
.ti-input:disabled { cursor: not-allowed; }
.ti-input:-webkit-autofill,
.ti-input:-webkit-autofill:hover,
.ti-input:-webkit-autofill:focus {
  -webkit-text-fill-color: var(--auth-text, #0f172a);
  -webkit-box-shadow: 0 0 0 1000px var(--auth-input-bg, #ffffff) inset;
  transition: background-color 9999s ease-out 0s;
  caret-color: var(--auth-text, #0f172a);
}
.ti-toggle {
  width: 44px;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--auth-text-subtle, #8a93a6);
  cursor: pointer;
  transition: color 0.15s ease;
}
.ti-toggle:hover { color: var(--auth-text-muted, #5a6478); }
.ti-toggle:focus-visible {
  outline: 2px solid var(--auth-accent, #3b5fc4);
  outline-offset: -4px;
  border-radius: 9px;
}
.ti-toggle svg { width: 18px; height: 18px; }
.ti-error-msg {
  margin: 0;
  font-size: 13px;
  line-height: 1.4;
  color: var(--auth-error, #c0362c);
}
.ti-hint {
  margin: 0;
  font-size: 12px;
  line-height: 1.5;
  color: var(--auth-text-muted, #5a6478);
}
@media (max-width: 560px) {
  .ti-input { font-size: 16px; }
}
@media (prefers-reduced-motion: reduce) {
  .ti-wrap, .ti-icon, .ti-toggle { transition: none; }
}
</style>
