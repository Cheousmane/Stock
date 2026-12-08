<template>
  <div class="relative" v-click-outside="close">
    <button
      @click="toggle"
      class="flex items-center h-9 px-2.5 rounded-lg text-[12px] font-medium uppercase tracking-wide text-text-secondary hover:text-text-primary hover:bg-surface-tertiary transition-colors"
      :title="current?.name"
      :aria-label="current?.name"
    >
      {{ current?.code }}
    </button>

    <Transition name="pop">
    <div v-if="open"
      class="absolute right-0 top-full z-50 mt-2 w-60 bg-surface border border-border/70 rounded-xl shadow-lg shadow-neutral-950/[0.04] overflow-hidden">
      <div class="p-2 border-b border-border/60">
        <div class="relative">
          <MagnifyingGlassIcon class="absolute left-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-text-tertiary" />
          <input v-model="query" ref="searchRef" type="text" :placeholder="$t('common.search')"
            class="w-full pl-8 pr-3 py-2 text-[13px] bg-surface-secondary/50 border border-border/60 rounded-lg focus:bg-surface focus:ring-2 focus:ring-[var(--dash-accent)]/10 focus:border-[var(--dash-accent)]/50 outline-none transition placeholder:text-text-tertiary" />
        </div>
      </div>
      <div class="max-h-60 overflow-y-auto overscroll-contain custom-scrollbar p-1">
        <button
          v-for="lang in filtered"
          :key="lang.code"
          @click="select(lang.code)"
          :class="[
            'flex items-center gap-2.5 w-full px-2.5 py-2 text-[13px] text-left rounded-lg transition-colors',
            lang.code === current?.code
              ? 'bg-surface-tertiary text-text-primary font-medium'
              : 'text-text-secondary hover:bg-surface-tertiary hover:text-text-primary'
          ]"
        >
          <span class="text-base leading-none shrink-0">{{ lang.flag }}</span>
          <span class="flex-1 truncate">{{ lang.name }}</span>
          <CheckIcon v-if="lang.code === current?.code" class="w-4 h-4 text-text-tertiary shrink-0" />
        </button>
        <div v-if="!filtered.length" class="px-3 py-6 text-[13px] text-center text-text-tertiary">
          {{ $t('common.no_results') }}
        </div>
      </div>
    </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref, computed, watch, nextTick } from 'vue';
import { useI18n } from 'vue-i18n';
import { languages, switchLocale } from '../i18n';
import { MagnifyingGlassIcon } from '@heroicons/vue/24/outline';
import { CheckIcon } from '@heroicons/vue/24/solid';

const { locale } = useI18n();
const open = ref(false);
const query = ref('');
const searchRef = ref(null);

const current = computed(() => languages.find((l) => l.code === locale.value) || languages[0]);

const filtered = computed(() => {
  const q = query.value.toLowerCase().trim();
  if (!q) return languages;
  return languages.filter(
    (l) => l.name.toLowerCase().includes(q) || l.code.toLowerCase().includes(q)
  );
});

function toggle() {
  open.value = !open.value;
  if (open.value) {
    query.value = '';
    nextTick(() => searchRef.value?.focus());
  }
}

function close() {
  open.value = false;
}

async function select(code) {
  if (code === current.value.code) {
    close();
    return;
  }
  await switchLocale(code);
  close();
}

watch(open, (val) => {
  if (!val) query.value = '';
});

const vClickOutside = {
  mounted(el, binding) {
    el.__clickOutside = (event) => {
      if (!el.contains(event.target)) binding.value();
    };
    document.addEventListener('click', el.__clickOutside);
  },
  unmounted(el) { document.removeEventListener('click', el.__clickOutside) },
};
</script>

<style scoped>
.pop-enter-active { animation: modal-pop 0.18s ease-out; transform-origin: top right; }
.pop-leave-active { transition: opacity 0.12s ease, transform 0.12s ease; }
.pop-enter-from, .pop-leave-to { opacity: 0; transform: translateY(-4px) scale(0.98); }
</style>