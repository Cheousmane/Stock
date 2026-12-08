<template>
  <div class="bs-root" :class="[`bs-size-${size}`, { 'bs-has-label': !!label }]">
    <label v-if="label" :for="selectId" class="bs-label">
      {{ label }}
      <span v-if="required" class="bs-required">*</span>
    </label>

    <div ref="root" class="bs" :class="{ 'is-open': open, 'is-disabled': disabled }">
      <button
        :id="selectId"
        type="button"
        class="bs__trigger"
        :class="{ 'is-open': open, 'is-invalid': isInvalid, 'is-empty': !selectedOption, 'is-disabled': disabled }"
        :disabled="disabled"
        role="combobox"
        aria-haspopup="listbox"
        :aria-expanded="open ? 'true' : 'false'"
        :aria-controls="listId"
        :aria-activedescendant="activeDescendant"
        :aria-invalid="isInvalid || undefined"
        :aria-describedby="error ? `${selectId}-error` : undefined"
        :title="selectedOption ? selectedOption.label : placeholder"
        @click="open ? closeMenu() : openMenu()"
        @keydown="onKeydown"
      >
        <span class="bs__value">{{ selectedOption ? selectedOption.label : placeholder }}</span>
        <svg class="bs__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="m6 9 6 6 6-6" />
        </svg>
      </button>

      <Teleport to="body">
        <Transition name="bs-pop">
          <ul v-if="open" :id="listId" ref="listEl" class="bs__list" :class="[`bs-size-${size}`]" role="listbox" :style="listStyle">
            <template v-for="(o, i) in normalized" :key="keyFor(o, i)">
              <li v-if="o.separator" class="bs__sep" role="presentation" aria-hidden="true" />
              <li
                :id="optionId(i)"
                role="option"
                class="bs__option"
                :class="{ 'is-selected': isSelected(o), 'is-disabled': !!o.disabled }"
                :aria-selected="isSelected(o)"
                :aria-disabled="o.disabled || undefined"
                :data-active="i === active"
                @mouseenter="!o.disabled && (active = i)"
                @mousedown.prevent="choose(i)"
              >
                <span class="bs__option-label">{{ o.label }}</span>
                <svg v-if="isSelected(o)" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M20 6 9 17l-5-5" />
                </svg>
              </li>
            </template>
          </ul>
        </Transition>
      </Teleport>
    </div>

    <p v-if="error" :id="`${selectId}-error`" class="bs-error">{{ error }}</p>
  </div>
</template>

<script setup>
import { computed, ref, watch, nextTick, onMounted, onBeforeUnmount, useId } from 'vue';

const props = defineProps({
  modelValue: { type: [String, Number, Boolean, Object], default: '' },
  options: { type: Array, default: () => [] },
  label: { type: String, default: '' },
  placeholder: { type: String, default: '' },
  error: { type: String, default: '' },
  required: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  size: { type: String, default: 'md' },
  id: { type: String, default: '' },
  invalid: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'change']);

const uid = useId();
const selectId = computed(() => props.id || `select-${uid}`);
const listId = computed(() => `${selectId.value}-list`);

const root = ref(null);
const listEl = ref(null);
const open = ref(false);
const active = ref(-1);
const listStyle = ref({});
let typed = '';
let typedTimer = null;

const isInvalid = computed(() => props.invalid || !!props.error);

const normalized = computed(() =>
  (props.options || []).map((o) => {
    if (typeof o === 'object' && o !== null) {
      return {
        value: o.value,
        label: o.label ?? String(o.value ?? ''),
        disabled: !!o.disabled,
        separator: !!o.separator,
      };
    }
    return { value: o, label: String(o ?? ''), disabled: false, separator: false };
  }),
);

function isSelected(o) {
  return !o.separator && !o.disabled && o.value === props.modelValue;
}

const selectedOption = computed(() =>
  normalized.value.find((o) => !o.separator && o.value === props.modelValue),
);

const activeDescendant = computed(() =>
  open.value && active.value >= 0 && !normalized.value[active.value]?.separator
    ? optionId(active.value)
    : undefined,
);

function optionId(i) {
  return `${selectId.value}-opt-${i}`;
}
function keyFor(o, i) {
  if (o.separator) return `sep-${i}`;
  return `opt-${i}-${String(o.value ?? '')}`;
}
function firstEnabled() {
  return normalized.value.findIndex((o) => !o.separator && !o.disabled);
}
function lastEnabled() {
  for (let i = normalized.value.length - 1; i >= 0; i--) {
    const o = normalized.value[i];
    if (!o.separator && !o.disabled) return i;
  }
  return -1;
}

function updateListPosition() {
  const trigger = root.value?.querySelector('.bs__trigger');
  if (!trigger) return;
  const rect = trigger.getBoundingClientRect();
  const spaceBelow = window.innerHeight - rect.bottom - 8;
  const spaceAbove = rect.top - 8;
  const maxH = 264;
  const placeAbove = spaceBelow < 180 && spaceAbove > spaceBelow;
  const available = Math.max(120, Math.min(maxH, placeAbove ? spaceAbove : spaceBelow));
  listStyle.value = {
    position: 'fixed',
    top: placeAbove ? undefined : `${rect.bottom + 6}px`,
    bottom: placeAbove ? `${window.innerHeight - rect.top + 6}px` : undefined,
    left: `${rect.left}px`,
    minWidth: `${rect.width}px`,
    width: 'max-content',
    maxWidth: `min(360px, calc(100vw - 32px))`,
    maxHeight: `${available}px`,
    zIndex: 9999,
  };
}

function openMenu() {
  if (props.disabled) return;
  updateListPosition();
  open.value = true;
  const i = normalized.value.findIndex((o) => !o.separator && !o.disabled && o.value === props.modelValue);
  active.value = i >= 0 ? i : firstEnabled();
  nextTick(updateListPosition);
}
function closeMenu() {
  open.value = false;
  active.value = -1;
}

function commitValue(value) {
  if (value === props.modelValue) {
    closeMenu();
    root.value?.querySelector('.bs__trigger')?.focus();
    return;
  }
  emit('update:modelValue', value);
  emit('change', value);
  closeMenu();
  root.value?.querySelector('.bs__trigger')?.focus();
}

function choose(i) {
  const item = normalized.value[i];
  if (!item || item.separator || item.disabled) return;
  commitValue(item.value);
}

function move(delta) {
  const n = normalized.value.length;
  if (!n) return;
  let i = active.value;
  let steps = 0;
  if (i < 0) i = delta > 0 ? -1 : 0;
  while (steps < n) {
    i = (i + delta + n) % n;
    const item = normalized.value[i];
    if (!item.separator && !item.disabled) {
      active.value = i;
      return;
    }
    steps++;
  }
}

function onKeydown(e) {
  if (props.disabled) return;
  switch (e.key) {
    case 'ArrowDown':
      e.preventDefault();
      if (open.value) move(1);
      else openMenu();
      break;
    case 'ArrowUp':
      e.preventDefault();
      if (open.value) move(-1);
      else {
        openMenu();
        if (!selectedOption.value) active.value = lastEnabled();
      }
      break;
    case 'Home':
      if (open.value) {
        e.preventDefault();
        active.value = firstEnabled();
      }
      break;
    case 'End':
      if (open.value) {
        e.preventDefault();
        active.value = lastEnabled();
      }
      break;
    case 'Enter':
    case ' ':
      e.preventDefault();
      if (open.value) choose(active.value);
      else openMenu();
      break;
    case 'Escape':
      if (open.value) {
        e.preventDefault();
        closeMenu();
      }
      break;
    case 'Tab':
      closeMenu();
      break;
    default:
      // Type-ahead
      if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
        typed += e.key.toLowerCase();
        clearTimeout(typedTimer);
        typedTimer = setTimeout(() => { typed = ''; }, 600);
        const i = normalized.value.findIndex(
          (o) => !o.separator && !o.disabled && String(o.label ?? '').toLowerCase().startsWith(typed),
        );
        if (i >= 0) {
          if (!open.value) openMenu();
          active.value = i;
        }
      }
  }
}

function onPointerDownOutside(e) {
  const t = e.target;
  if (root.value && root.value.contains(t)) return;
  if (listEl.value && listEl.value.contains(t)) return;
  closeMenu();
}
function onWindowResize() {
  if (open.value) updateListPosition();
}
function onWindowScroll(e) {
  if (open.value && !listEl.value?.contains(e.target)) updateListPosition();
}

onMounted(() => {
  document.addEventListener('pointerdown', onPointerDownOutside);
  window.addEventListener('resize', onWindowResize);
  window.addEventListener('scroll', onWindowScroll, true);
});
onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onPointerDownOutside);
  window.removeEventListener('resize', onWindowResize);
  window.removeEventListener('scroll', onWindowScroll, true);
  clearTimeout(typedTimer);
});

watch(active, async () => {
  await nextTick();
  const list = listEl.value;
  const el = list?.querySelector('[data-active="true"]');
  if (!list || !el) return;
  const listRect = list.getBoundingClientRect();
  const elRect = el.getBoundingClientRect();
  const top = elRect.top - listRect.top + list.scrollTop;
  const bottom = top + elRect.height;
  if (top < list.scrollTop) list.scrollTop = top;
  else if (bottom > list.scrollTop + list.clientHeight) {
    list.scrollTop = bottom - list.clientHeight;
  }
});
</script>

<style scoped>
.bs-root,
.bs__list {
  --bs-primary: #3b5fc4;
  --bs-primary-soft: #eef2fd;
  --bs-border: #e3e7f0;
  --bs-border-hover: #c9d1e3;
  --bs-text: #121a2f;
  --bs-muted: #7a8398;
  --bs-bg: #ffffff;
  --bs-ring: rgba(59, 95, 196, 0.15);
  --bs-error: #dc2626;
  --bs-radius: 12px;
  --bs-trigger-h: 42px;
  --bs-trigger-px: 14px;
  --bs-font: 14px;
}
.bs-root {
  min-width: 0;
}
.bs-size-sm {
  --bs-trigger-h: 36px;
  --bs-trigger-px: 12px;
  --bs-font: 13px;
  --bs-radius: 10px;
}
.bs-size-lg {
  --bs-trigger-h: 48px;
  --bs-trigger-px: 16px;
  --bs-font: 14px;
}

.bs-label {
  display: block;
  margin-bottom: 6px;
  font-size: 13px;
  font-weight: 700;
  color: var(--bs-text);
  line-height: 1.4;
}
.bs-required { color: #ef4444; }

.bs {
  position: relative;
  width: 100%;
  min-width: 0;
}

.bs__trigger {
  width: 100%;
  min-width: 0;
  height: var(--bs-trigger-h);
  padding: 0 calc(var(--bs-trigger-px) + 22px) 0 var(--bs-trigger-px);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  font: inherit;
  font-size: var(--bs-font);
  color: var(--bs-text);
  background: var(--bs-bg);
  border: 1px solid var(--bs-border);
  border-radius: var(--bs-radius);
  cursor: pointer;
  text-align: left;
  box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
  transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
}
.bs__trigger.is-empty .bs__value { color: var(--bs-muted); }
.bs__trigger:hover:not(:disabled) { border-color: var(--bs-border-hover); }
.bs__trigger:focus-visible,
.bs__trigger.is-open {
  outline: none;
  border-color: var(--bs-primary);
  box-shadow: 0 0 0 4px var(--bs-ring);
}
.bs__trigger.is-invalid { border-color: #f87171; }
.bs__trigger.is-invalid:focus-visible,
.bs__trigger.is-invalid.is-open {
  border-color: var(--bs-error);
  box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.12);
}
.bs__trigger:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  background: #f8fafc;
}
.bs__value {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  flex: 1;
}
.bs__chevron {
  position: absolute;
  right: 12px;
  top: 50%;
  margin-top: -8px;
  flex: none;
  color: var(--bs-muted);
  pointer-events: none;
  transition: transform 0.2s cubic-bezier(0.23, 1, 0.32, 1), color 0.18s ease;
}
.bs__trigger.is-open .bs__chevron,
.bs__trigger:focus-visible .bs__chevron { color: var(--bs-primary); }
.bs__trigger.is-open .bs__chevron { transform: rotate(180deg); }

.bs__list {
  position: fixed;
  z-index: 9999;
  min-width: 100%;
  width: max-content;
  max-width: min(360px, calc(100vw - 32px));
  max-height: 264px;
  overflow-y: auto;
  overscroll-behavior: contain;
  margin: 0;
  padding: 6px;
  list-style: none;
  background: var(--bs-bg);
  border: 1px solid var(--bs-border);
  border-radius: 14px;
  box-shadow:
    0 18px 40px -18px rgba(15, 23, 42, 0.35),
    0 2px 8px -4px rgba(15, 23, 42, 0.12);
  scrollbar-width: thin;
}
.bs__list::-webkit-scrollbar { width: 10px; }
.bs__list::-webkit-scrollbar-thumb {
  background: var(--bs-border-hover);
  border: 3px solid var(--bs-bg);
  border-radius: 999px;
}
.bs__option {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 9px 12px;
  font-size: 14px;
  line-height: 1.45;
  color: var(--bs-text);
  border-radius: 8px;
  cursor: pointer;
  transition: background-color 0.12s ease, color 0.12s ease;
}
.bs-size-sm .bs__option,
.bs-size-sm.bs__list .bs__option {
  padding: 7px 10px;
  font-size: 13px;
}
.bs__option-label {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.bs__option[data-active='true'] { background: var(--bs-primary-soft); }
.bs__option.is-selected { color: var(--bs-primary); font-weight: 600; }
.bs__option.is-disabled {
  opacity: 0.45;
  cursor: not-allowed;
}
.bs__option svg { flex: none; }
.bs__sep {
  height: 1px;
  margin: 6px 4px;
  background: var(--bs-border);
}

.bs-error {
  margin-top: 6px;
  font-size: 12px;
  font-weight: 500;
  color: var(--bs-error);
  line-height: 1.4;
}

.bs-pop-enter-active,
.bs-pop-leave-active {
  transition: opacity 0.14s ease, transform 0.14s cubic-bezier(0.23, 1, 0.32, 1);
}
.bs-pop-enter-from,
.bs-pop-leave-to { opacity: 0; transform: translateY(-4px); }

/* Mode sombre (le projet utilise .dark sur <html>) */
:global(.dark) .bs-root,
:global(.dark) .bs__list {
  --bs-primary: #8fa8f0;
  --bs-primary-soft: rgba(143, 168, 240, 0.16);
  --bs-border: #2f3a52;
  --bs-border-hover: #42506d;
  --bs-text: #e8ecf8;
  --bs-muted: #9aa3b8;
  --bs-bg: #161c2d;
  --bs-ring: rgba(143, 168, 240, 0.22);
  --bs-error: #f87171;
}
:global(.dark) .bs__trigger:disabled {
  background: #111827;
}

@media (prefers-reduced-motion: reduce) {
  .bs__trigger,
  .bs__chevron,
  .bs__option,
  .bs-pop-enter-active,
  .bs-pop-leave-active {
    transition: none;
  }
}
</style>
