<template>
  <div ref="root" class="relative">
    <button
      ref="buttonRef"
      type="button"
      @click="onButtonClick"
      :class="buttonClasses"
      :title="simple ? simpleLabel : label"
      :aria-label="simple ? simpleLabel : label"
      :aria-haspopup="simple ? undefined : 'menu'"
      :aria-expanded="simple ? undefined : open"
    >
      <component :is="currentIcon" class="w-5 h-5" />
    </button>

    <Transition name="dropdown-in">
      <div v-if="open && !simple" :class="menuClasses" role="menu">
        <button
          v-for="opt in options"
          :key="opt.value"
          type="button"
          role="menuitemradio"
          :aria-checked="current === opt.value"
          @click="select(opt.value)"
          :class="[
            'flex items-center gap-2.5 w-full px-2.5 py-2 text-[13px] text-left rounded-lg transition-colors',
            current === opt.value
              ? 'bg-surface-tertiary text-text-primary font-medium'
              : 'text-text-secondary hover:bg-surface-tertiary hover:text-text-primary'
          ]"
        >
          <component :is="opt.icon" class="w-4 h-4 shrink-0" />
          <span class="flex-1">{{ $t(opt.label) }}</span>
          <CheckIcon v-if="current === opt.value" class="w-4 h-4 shrink-0 text-text-tertiary" />
        </button>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import {
  CheckIcon,
  ComputerDesktopIcon,
  MoonIcon,
  SunIcon,
} from '@heroicons/vue/24/outline';
import { useTheme } from '../composables/useTheme';

const props = defineProps({
  buttonClass: { type: String, default: '' },
  menuClass: { type: String, default: '' },
  simple: { type: Boolean, default: false },
});

const { t } = useI18n();
const { current, isDark, setTheme } = useTheme();

const root = ref(null);
const buttonRef = ref(null);
const open = ref(false);

const options = [
  { value: 'system', label: 'component.theme.auto', icon: ComputerDesktopIcon },
  { value: 'light', label: 'component.theme.light', icon: SunIcon },
  { value: 'dark', label: 'component.theme.dark', icon: MoonIcon },
];

const currentIcon = computed(() => {
  if (current.value === 'dark') return MoonIcon;
  if (current.value === 'light') return SunIcon;
  return ComputerDesktopIcon;
});

const label = computed(() => {
  if (current.value === 'system') return t('component.theme.auto');
  return t(`component.theme.${current.value}`);
});

const simpleLabel = computed(() => isDark.value ? t('component.theme.light') : t('component.theme.dark'));

function onButtonClick() {
  if (props.simple) {
    setTheme(isDark.value ? 'light' : 'dark');
    return;
  }
  open.value = !open.value;
}

const buttonClasses = computed(() => props.buttonClass || [
  'flex items-center justify-center w-9 h-9 rounded-lg',
  'text-text-secondary hover:text-text-primary',
  'hover:bg-surface-tertiary transition-colors',
].join(' '));

const menuClasses = computed(() => props.menuClass || [
  'absolute right-0 z-50 mt-2 w-44 p-1',
  'bg-surface border border-border/70 rounded-xl',
  'shadow-lg shadow-neutral-950/[0.04]',
].join(' '));

function select(value) {
  setTheme(value);
  open.value = false;
  buttonRef.value?.focus();
}

function onDocumentClick(event) {
  if (!open.value) return;
  if (root.value && !root.value.contains(event.target)) open.value = false;
}

function onKeydown(event) {
  if (event.key === 'Escape' && open.value) {
    open.value = false;
    buttonRef.value?.focus();
  }
}

onMounted(() => {
  document.addEventListener('click', onDocumentClick);
  document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', onDocumentClick);
  document.removeEventListener('keydown', onKeydown);
});
</script>
