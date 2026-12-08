<template>
  <div ref="wrap" class="google-btn-wrap"></div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from 'vue';
import { loadGoogleScript, getGoogleClientId, currentLocale } from '../utils/google';
import { useTheme } from '../composables/useTheme';

const props = defineProps({
  text: { type: String, default: 'continue_with' },
});
const emit = defineEmits(['credential', 'error']);
const wrap = ref(null);
const { isDark } = useTheme();
let ready = false;

function renderButton() {
  if (!wrap.value || !window.google?.accounts?.id) return;
  wrap.value.innerHTML = '';
  const clientId = getGoogleClientId();
  if (!clientId) return;
  window.google.accounts.id.initialize({
    client_id: clientId,
    callback: (resp) => emit('credential', resp?.credential || ''),
    auto_select: false,
    cancel_on_tap_outside: true,
  });
  // Ajuste la largeur au conteneur (GIS accepte 200–400 px) pour éviter tout débordement.
  const width = Math.max(200, Math.min(400, Math.floor(wrap.value.clientWidth || 320)));
  window.google.accounts.id.renderButton(wrap.value, {
    theme: isDark.value ? 'filled_black' : 'outline',
    size: 'large',
    width,
    text: props.text,
    locale: currentLocale(),
  });
}

onMounted(async () => {
  try {
    await loadGoogleScript();
    const clientId = getGoogleClientId();
    if (!clientId) throw new Error('google_not_configured');
    ready = true;
    renderButton();
  } catch (e) {
    emit('error', e);
  }
});

watch(isDark, () => {
  if (ready) renderButton();
});

onBeforeUnmount(() => {
  if (wrap.value) wrap.value.innerHTML = '';
});
</script>

<style scoped>
.google-btn-wrap {
  display: flex;
  justify-content: center;
  min-height: 44px;
}
.google-btn-wrap > div {
  width: 100%;
  display: flex;
  justify-content: center;
}
</style>
