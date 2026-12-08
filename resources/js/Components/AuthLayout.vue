<template>
  <div class="al" :class="{ 'is-dark': isDark }">
    <a class="al-skip" href="#auth-form">{{ $t('auth.skip_to_form') }}</a>

    <!-- ── Panneau de marque ── -->
    <aside class="al-aside" :aria-label="$t('auth.overview_aria')">
      <span class="al-aside-orb al-aside-orb--blue" aria-hidden="true"></span>
      <span class="al-aside-orb al-aside-orb--pink" aria-hidden="true"></span>
      <span class="al-aside-grid" aria-hidden="true"></span>

      <div class="al-aside-inner">
        <router-link to="/" class="al-brand" :aria-label="$t('auth.home_aria')">
          <AppLogo :size="42" />
          <span class="al-brand-text">
            <span class="al-brand-name">Gestio</span>
            <span class="al-brand-sub">{{ $t('auth.brand_subtitle') }}</span>
          </span>
        </router-link>

        <div class="al-aside-body">
          <p v-if="eyebrow" class="al-eyebrow">
            <span class="al-eyebrow-dot" aria-hidden="true"></span>
            {{ eyebrow }}
          </p>
          <h1 class="al-hero">
            <slot name="aside-title">{{ title }}</slot>
          </h1>
          <p v-if="description || $slots['aside-description']" class="al-hero-sub">
            <slot name="aside-description">{{ description }}</slot>
          </p>
          <div v-if="$slots.aside" class="al-aside-extra">
            <slot name="aside" />
          </div>
        </div>

        <footer class="al-aside-footer">
          <span class="al-secure">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
              <rect x="4" y="8.5" width="12" height="8.5" rx="2.2" />
              <path d="M7 8.5V6.4a3 3 0 016 0v2.1" stroke-linecap="round" />
            </svg>
            {{ $t('auth.aside_reassurance') }}
          </span>
          <span class="al-copy">© {{ year }} Gestio · {{ $t('auth.aside_footer') }}</span>
        </footer>
      </div>
    </aside>

    <!-- ── Formulaire ── -->
    <main class="al-main">
      <span class="al-main-glow" aria-hidden="true"></span>

      <header class="al-topbar">
        <router-link to="/" class="al-mobile-brand" :aria-label="$t('auth.home_aria')">
          <AppLogo :size="34" />
          <span class="al-mobile-brand-text">
            <span class="al-mobile-brand-name">Gestio</span>
            <span class="al-mobile-brand-sub">{{ $t('auth.brand_subtitle') }}</span>
          </span>
        </router-link>
        <div class="al-topbar-actions">
          <ThemeToggle
            button-class="al-theme-btn"
            menu-class="al-theme-menu absolute right-0 z-50 mt-2 w-44 p-1 rounded-xl"
          />
        </div>
      </header>

      <div class="al-main-body">
        <div id="auth-form" class="al-form-wrap auth-form-container" :style="formStyle" tabindex="-1">
          <slot />
        </div>
        <footer class="al-mobile-footer">
          <span class="al-secure">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
              <rect x="4" y="8.5" width="12" height="8.5" rx="2.2" />
              <path d="M7 8.5V6.4a3 3 0 016 0v2.1" stroke-linecap="round" />
            </svg>
            {{ $t('auth.aside_reassurance') }}
          </span>
          <span class="al-copy">© {{ year }} Gestio · {{ $t('auth.aside_footer') }}</span>
        </footer>
      </div>
    </main>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';
import ThemeToggle from './ThemeToggle.vue';
import { useTheme } from '../composables/useTheme';

const { isDark } = useTheme();

const props = defineProps({
  title: { type: String, default: '' },
  description: { type: String, default: '' },
  eyebrow: { type: String, default: '' },
  maxWidth: { type: [Number, String], default: 460 },
});

const year = new Date().getFullYear();
const formStyle = computed(() => {
  const mw = props.maxWidth;
  if (typeof mw === 'number') return { maxWidth: `${mw}px` };
  const n = Number(mw);
  return { maxWidth: Number.isFinite(n) ? `${n}px` : mw };
});
</script>

<style scoped>
/* ═══════════════════════════════════════════════════════════
   TOKENS — clair / sombre (le mode auto suit le système)
   ═══════════════════════════════════════════════════════════ */
.al {
  --auth-accent: #3b5fc4;
  --auth-accent-hover: #3352b0;
  --auth-accent-soft: rgba(74, 111, 212, 0.1);
  --auth-accent-ring: rgba(74, 111, 212, 0.18);
  --auth-on-accent: #ffffff;

  --auth-bg: #f4f6fb;
  --auth-surface: #ffffff;
  --auth-card: rgba(255, 255, 255, 0.78);
  --auth-card-border: rgba(255, 255, 255, 0.9);
  --auth-input-bg: rgba(255, 255, 255, 0.86);
  --auth-text: #0f172a;
  --auth-text-muted: #4d586c;
  --auth-text-subtle: #5f6a7f;
  --auth-border: #e2e8f0;
  --auth-border-hover: #c6d1e3;
  --auth-error: #c0362c;
  --auth-error-soft: #fef2f2;
  --auth-success: #157a4b;
  --auth-success-soft: #ecfdf5;
  --auth-warning: #9a5b00;
  --auth-warning-soft: #fffbeb;

  --auth-glow-blue: rgba(74, 111, 212, 0.12);
  --auth-glow-pink: rgba(244, 169, 184, 0.14);

  --auth-panel-text: #0f172a;
  --auth-panel-muted: #3d485d;
  --auth-panel-accent: #3354c0;
  --auth-panel-border: rgba(15, 23, 42, 0.08);
  --auth-panel-glass: rgba(255, 255, 255, 0.55);

  --pwd-1: #dc2626;
  --pwd-2: #b45309;
  --pwd-3: #2563eb;
  --pwd-4: #047857;

  display: grid;
  grid-template-columns: minmax(360px, 44%) 1fr;
  min-height: 100vh;
  min-height: 100dvh;
  font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
  background: var(--auth-bg);
  color: var(--auth-text);
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
}

.al.is-dark {
  --auth-accent: #8fa8f0;
  --auth-accent-hover: #a6baf5;
  --auth-accent-soft: rgba(143, 168, 240, 0.12);
  --auth-accent-ring: rgba(143, 168, 240, 0.26);
  --auth-on-accent: #0b1220;

  --auth-bg: #070a11;
  --auth-surface: #0e1420;
  --auth-card: rgba(17, 24, 39, 0.62);
  --auth-card-border: rgba(255, 255, 255, 0.08);
  --auth-input-bg: rgba(11, 17, 28, 0.72);
  --auth-text: #f1f5f9;
  --auth-text-muted: #a3afc2;
  --auth-text-subtle: #7c8798;
  --auth-border: rgba(255, 255, 255, 0.1);
  --auth-border-hover: rgba(255, 255, 255, 0.22);
  --auth-error: #fca5a5;
  --auth-error-soft: rgba(127, 29, 29, 0.22);
  --auth-success: #86efac;
  --auth-success-soft: rgba(20, 83, 45, 0.24);
  --auth-warning: #fcd34d;
  --auth-warning-soft: rgba(120, 53, 15, 0.24);

  --auth-glow-blue: rgba(74, 111, 212, 0.22);
  --auth-glow-pink: rgba(244, 169, 184, 0.1);

  --auth-panel-text: #f1f5f9;
  --auth-panel-muted: #a9b6ce;
  --auth-panel-accent: #a9bdf7;
  --auth-panel-border: rgba(255, 255, 255, 0.1);
  --auth-panel-glass: rgba(255, 255, 255, 0.06);

  --pwd-1: #f87171;
  --pwd-2: #fbbf24;
  --pwd-3: #60a5fa;
  --pwd-4: #34d399;
}

/* ── Skip link ── */
.al-skip {
  position: absolute;
  left: 16px;
  top: -80px;
  z-index: 200;
  padding: 10px 16px;
  border-radius: 10px;
  background: var(--auth-text);
  color: var(--auth-bg);
  font-size: 13px;
  font-weight: 600;
  text-decoration: none;
  transition: top 0.2s cubic-bezier(0.23, 1, 0.32, 1);
}
.al-skip:focus {
  top: 16px;
}

/* ═══════════════════════════════════════════════════════════
   PANNEAU DE MARQUE
   ═══════════════════════════════════════════════════════════ */
.al-aside {
  position: relative;
  overflow: hidden;
  isolation: isolate;
  color: var(--auth-panel-text);
  border-right: 1px solid var(--auth-panel-border);
  background:
    radial-gradient(1000px 620px at 8% -12%, #dbe6ff 0%, rgba(219, 230, 255, 0) 58%),
    radial-gradient(820px 620px at 112% 18%, #ffe3ee 0%, rgba(255, 227, 238, 0) 55%),
    linear-gradient(155deg, #f3f7ff 0%, #faf7ff 46%, #fff5f9 100%);
}
.al.is-dark .al-aside {
  border-right-color: rgba(255, 255, 255, 0.07);
  background:
    radial-gradient(1000px 640px at 6% -12%, rgba(74, 111, 212, 0.4) 0%, transparent 60%),
    radial-gradient(820px 620px at 112% 18%, rgba(244, 169, 184, 0.16) 0%, transparent 55%),
    linear-gradient(155deg, #0b1220 0%, #0d1526 48%, #151227 100%);
}

.al-aside-orb {
  position: absolute;
  z-index: -1;
  border-radius: 50%;
  filter: blur(72px);
  pointer-events: none;
}
.al-aside-orb--blue {
  width: 430px;
  height: 430px;
  left: -130px;
  top: -150px;
  background: #7b9cff;
  opacity: 0.5;
}
.al-aside-orb--pink {
  width: 360px;
  height: 360px;
  right: -130px;
  bottom: -90px;
  background: #f4a9b8;
  opacity: 0.42;
}
.al.is-dark .al-aside-orb--blue { opacity: 0.34; }
.al.is-dark .al-aside-orb--pink { opacity: 0.22; }

.al-aside-grid {
  position: absolute;
  inset: 0;
  z-index: -1;
  pointer-events: none;
  background-image:
    linear-gradient(to right, rgba(15, 23, 42, 0.045) 1px, transparent 1px),
    linear-gradient(to bottom, rgba(15, 23, 42, 0.045) 1px, transparent 1px);
  background-size: 56px 56px;
  -webkit-mask-image: radial-gradient(ellipse 92% 72% at 28% 18%, #000 0%, transparent 76%);
  mask-image: radial-gradient(ellipse 92% 72% at 28% 18%, #000 0%, transparent 76%);
}
.al.is-dark .al-aside-grid {
  background-image:
    linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
    linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
}

.al-aside-inner {
  position: relative;
  z-index: 1;
  display: flex;
  flex-direction: column;
  min-height: 100%;
  padding: clamp(28px, 3.4vw, 46px) clamp(28px, 4vw, 58px);
}

.al-brand {
  display: inline-flex;
  align-items: center;
  gap: 14px;
  align-self: flex-start;
  border-radius: 14px;
  color: inherit;
  text-decoration: none;
}
.al-brand-text {
  display: flex;
  flex-direction: column;
  line-height: 1.05;
}
.al-brand-name {
  font-size: 23px;
  font-weight: 700;
  letter-spacing: -0.035em;
  color: var(--auth-panel-text);
}
.al-brand-sub {
  margin-top: 5px;
  font-size: 10.5px;
  font-weight: 600;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--auth-panel-muted);
}

.al-aside-body {
  /* Centre le bloc (badge + titre + points) entre le logo et le pied de page. */
  margin: auto 0;
  padding: clamp(34px, 5vh, 56px) 0 clamp(30px, 4.5vh, 48px);
  max-width: 470px;
}

.al-eyebrow {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  padding: 6px 12px 6px 10px;
  border-radius: 999px;
  border: 1px solid var(--auth-panel-border);
  background: var(--auth-panel-glass);
  -webkit-backdrop-filter: blur(10px);
  backdrop-filter: blur(10px);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--auth-panel-accent);
}
.al-eyebrow-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
  box-shadow: 0 0 10px currentColor;
}

.al-hero {
  margin: 20px 0 0;
  font-size: clamp(34px, 3.4vw, 46px);
  line-height: 1.06;
  font-weight: 700;
  letter-spacing: -0.04em;
  color: var(--auth-panel-text);
  white-space: pre-line;
  text-wrap: balance;
}
.al-hero-sub {
  margin: 18px 0 0;
  max-width: 42ch;
  font-size: 15.5px;
  line-height: 1.65;
  color: var(--auth-panel-muted);
  text-wrap: pretty;
}
.al-aside-extra {
  margin-top: 34px;
}

.al-aside-footer {
  margin-top: 0;
  padding-top: 26px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  border-top: 1px solid var(--auth-panel-border);
}
.al-secure {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  font-weight: 500;
  color: var(--auth-panel-muted);
}
.al-secure svg {
  width: 14px;
  height: 14px;
  flex-shrink: 0;
  color: var(--auth-panel-accent);
}
.al-copy {
  font-size: 12px;
  color: var(--auth-panel-muted);
}

/* ═══════════════════════════════════════════════════════════
   COLONNE FORMULAIRE
   ═══════════════════════════════════════════════════════════ */
.al-main {
  position: relative;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  min-height: 100dvh;
  overflow: hidden;
  background: var(--auth-bg);
}
.al-main-glow {
  position: absolute;
  inset: 0;
  pointer-events: none;
  background:
    radial-gradient(720px 440px at 94% -8%, var(--auth-glow-blue) 0%, transparent 62%),
    radial-gradient(620px 400px at 2% 106%, var(--auth-glow-pink) 0%, transparent 60%);
}

.al-topbar {
  position: relative;
  z-index: 2;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 20px clamp(20px, 4vw, 40px);
}
.al-mobile-brand {
  display: none;
  align-items: center;
  gap: 11px;
  border-radius: 14px;
  color: inherit;
  text-decoration: none;
}
.al-mobile-brand-text {
  display: flex;
  flex-direction: column;
  line-height: 1.05;
}
.al-mobile-brand-name {
  font-size: 19px;
  font-weight: 700;
  letter-spacing: -0.035em;
  color: var(--auth-text);
}
.al-mobile-brand-sub {
  margin-top: 4px;
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  color: var(--auth-text-muted);
}
.al-topbar-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-left: auto;
}

/* Bouton apparence */
:deep(.al-theme-btn) {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  padding: 0;
  border: 1px solid var(--auth-border);
  border-radius: 12px;
  background: var(--auth-surface);
  color: var(--auth-text-muted);
  cursor: pointer;
  transition: color 0.18s ease, border-color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
}
:deep(.al-theme-btn:hover) {
  color: var(--auth-text);
  border-color: color-mix(in srgb, var(--auth-accent) 45%, var(--auth-border));
  transform: translateY(-1px);
  box-shadow: 0 8px 18px -12px rgba(15, 23, 42, 0.4);
}
:deep(.al-theme-btn:active) {
  transform: translateY(0) scale(0.98);
}
:deep(.al-theme-btn:focus-visible) {
  outline: 2px solid var(--auth-accent);
  outline-offset: 2px;
}
:deep(.al-theme-btn svg) {
  width: 19px;
  height: 19px;
}
:deep(.al-theme-menu) {
  background: var(--auth-surface);
  border: 1px solid var(--auth-border);
  box-shadow: 0 20px 44px -20px rgba(15, 23, 42, 0.4);
}

.al-main-body {
  position: relative;
  z-index: 1;
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 8px clamp(20px, 5vw, 64px) 36px;
}

.al-form-wrap {
  position: relative;
  width: 100%;
  padding: clamp(26px, 3.2vw, 42px);
  border: 1px solid var(--auth-card-border);
  border-radius: 26px;
  background: var(--auth-card);
  box-shadow:
    0 28px 70px -38px rgba(15, 23, 42, 0.4),
    0 2px 10px -4px rgba(15, 23, 42, 0.06);
  -webkit-backdrop-filter: blur(18px);
  backdrop-filter: blur(18px);
}
.al-form-wrap:focus {
  outline: none;
}

.al-mobile-footer {
  display: none;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  margin-top: 26px;
  text-align: center;
}

/* ═══════════════════════════════════════════════════════════
   PRIMITIVES PARTAGÉES (formulaires, alertes, liens…)
   ═══════════════════════════════════════════════════════════ */
:deep(.auth-card-header) { margin-bottom: 30px; }
:deep(.login-head) { margin-bottom: 28px; }
:deep(.login-title),
:deep(.auth-card-title) {
  margin: 0 0 8px;
  font-size: clamp(24px, 2.1vw, 29px);
  line-height: 1.18;
  font-weight: 700;
  letter-spacing: -0.035em;
  color: var(--auth-text);
}
:deep(.login-sub),
:deep(.auth-card-sub) {
  margin: 0;
  font-size: 14px;
  line-height: 1.6;
  color: var(--auth-text-muted);
}

/* Alertes */
:deep(.auth-alert) {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin-bottom: 22px;
  padding: 12px 14px;
  border: 1px solid transparent;
  border-radius: 12px;
  font-size: 13px;
  line-height: 1.5;
}
:deep(.auth-alert svg) {
  width: 17px;
  height: 17px;
  flex-shrink: 0;
  margin-top: 1px;
}
:deep(.auth-alert-error) {
  background: var(--auth-error-soft);
  color: var(--auth-error);
  border-color: color-mix(in srgb, var(--auth-error) 22%, transparent);
}
:deep(.auth-alert-success) {
  background: var(--auth-success-soft);
  color: var(--auth-success);
  border-color: color-mix(in srgb, var(--auth-success) 22%, transparent);
}
:deep(.auth-alert-warning) {
  background: var(--auth-warning-soft);
  color: var(--auth-warning);
  border-color: color-mix(in srgb, var(--auth-warning) 24%, transparent);
}

/* Formulaire */
:deep(.auth-form) {
  display: flex;
  flex-direction: column;
  gap: 20px;
}
:deep(.field-group) {
  display: flex;
  flex-direction: column;
  gap: 7px;
}
:deep(.field-label-row) {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}
:deep(.field-label) {
  font-size: 13px;
  font-weight: 600;
  line-height: 1.4;
  color: var(--auth-text);
}
:deep(.field-req) { color: var(--auth-error); }
:deep(.field-optional) { color: var(--auth-text-subtle); font-weight: 400; }
:deep(.field-hint),
:deep(.pwd-hint),
:deep(.login-hint) {
  margin: 0;
  font-size: 12px;
  line-height: 1.5;
  color: var(--auth-text-muted);
}
:deep(.login-submit) { margin-top: 4px; }

/* Champs natifs (select du formulaire d'inscription) */
:deep(.field-wrap) {
  display: flex;
  align-items: center;
  height: 46px;
  border: 1px solid var(--auth-border);
  border-radius: 12px;
  background: var(--auth-input-bg);
  transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
}
:deep(.field-wrap:hover:not(.field-focused):not(.field-error)) {
  border-color: var(--auth-border-hover);
}
:deep(.field-wrap.field-focused),
:deep(.field-wrap:focus-within) {
  border-color: var(--auth-accent);
  box-shadow: 0 0 0 4px var(--auth-accent-ring);
}
:deep(.field-wrap.field-error) { border-color: var(--auth-error); }
:deep(.field-wrap.field-error.field-focused) {
  box-shadow: 0 0 0 4px color-mix(in srgb, var(--auth-error) 16%, transparent);
}
:deep(.field-input) {
  flex: 1;
  min-width: 0;
  width: 100%;
  height: 100%;
  padding: 0 14px;
  border: 0;
  outline: none;
  background: transparent;
  font-size: 14px;
  line-height: 1.5;
  color: var(--auth-text);
  font-family: inherit;
}
:deep(.field-input::placeholder) { color: var(--auth-text-subtle); }

/* Mémo + mot de passe oublié */
:deep(.form-meta) {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}
:deep(.field-remember) { display: flex; align-items: center; }
:deep(.remember-label) {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 8px 0;
  margin: -8px 0;
  cursor: pointer;
  font-size: 13px;
  color: var(--auth-text-muted);
  -webkit-tap-highlight-color: transparent;
}
:deep(.remember-check) {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
  pointer-events: none;
}
:deep(.remember-box) {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 18px;
  height: 18px;
  border: 1px solid var(--auth-border-hover);
  border-radius: 5px;
  background: var(--auth-surface);
  transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
}
:deep(.remember-check:checked + .remember-box) {
  background: var(--auth-accent);
  border-color: var(--auth-accent);
}
:deep(.remember-check:checked + .remember-box::after) {
  content: '';
  width: 9px;
  height: 5px;
  border-left: 2px solid var(--auth-on-accent);
  border-bottom: 2px solid var(--auth-on-accent);
  transform: rotate(-45deg) translate(0.5px, -1px);
}
:deep(.remember-check:focus-visible + .remember-box) {
  box-shadow: 0 0 0 4px var(--auth-accent-ring);
}
:deep(.remember-text) { font-size: 13px; color: var(--auth-text-muted); }
:deep(.forgot-link) {
  font-size: 13px;
  font-weight: 600;
  color: var(--auth-accent);
  text-decoration: none;
  border-radius: 6px;
  transition: color 0.15s ease;
}
:deep(.forgot-link:hover) {
  color: var(--auth-accent-hover);
  text-decoration: underline;
  text-underline-offset: 3px;
}

/* Bouton principal (variante lien) */
:deep(.auth-submit-btn) {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 46px;
  padding: 0 20px;
  border: 0;
  border-radius: 12px;
  background: var(--auth-accent);
  color: var(--auth-on-accent);
  font-size: 14px;
  font-weight: 600;
  font-family: inherit;
  text-decoration: none;
  cursor: pointer;
  box-shadow: 0 10px 24px -12px color-mix(in srgb, var(--auth-accent) 70%, transparent);
  transition: background-color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
}
:deep(.auth-submit-btn:hover) {
  background: var(--auth-accent-hover);
  transform: translateY(-1px);
  box-shadow: 0 14px 30px -14px color-mix(in srgb, var(--auth-accent) 80%, transparent);
}
:deep(.auth-submit-btn:active) { transform: translateY(0); }
:deep(.auth-submit-btn:focus-visible) {
  outline: 2px solid var(--auth-accent);
  outline-offset: 2px;
  box-shadow: 0 0 0 4px var(--auth-accent-ring);
}
:deep(.btn-inner),
:deep(.btn-loader) {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}
:deep(.btn-inner svg),
:deep(.btn-loader svg) { width: 18px; height: 18px; }
:deep(.spin) { animation: al-spin 0.8s linear infinite; }

/* Divider + liens secondaires */
:deep(.auth-divider) {
  display: flex;
  align-items: center;
  gap: 14px;
  margin: 2px 0;
  color: var(--auth-text-subtle);
  font-size: 12px;
  font-weight: 500;
}
:deep(.auth-divider::before),
:deep(.auth-divider::after) {
  content: '';
  flex: 1;
  height: 1px;
  background: var(--auth-border);
}
:deep(.auth-switch-text) {
  margin: 22px 0 0;
  text-align: center;
  font-size: 13.5px;
  color: var(--auth-text-muted);
}
:deep(.auth-switch-link) {
  color: var(--auth-accent);
  font-weight: 600;
  text-decoration: none;
  border-radius: 6px;
}
:deep(.auth-switch-link:hover) {
  color: var(--auth-accent-hover);
  text-decoration: underline;
  text-underline-offset: 3px;
}
:deep(.auth-link-muted) {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 0;
  border: 0;
  background: none;
  color: var(--auth-text-muted);
  font-size: 13px;
  font-weight: 600;
  font-family: inherit;
  text-decoration: none;
  cursor: pointer;
  border-radius: 6px;
}
:deep(.auth-link-muted:hover) { color: var(--auth-text); }
:deep(.auth-link-muted svg) { width: 16px; height: 16px; }

/* Liste de points (panneau de marque) */
:deep(.al-points) {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 14px;
}
:deep(.al-points li) {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  font-size: 14px;
  line-height: 1.55;
  color: var(--auth-panel-muted);
}
:deep(.al-points li svg) {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
  margin-top: 1px;
  color: var(--auth-panel-accent);
}
:deep(.al-point-dot) {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 18px;
  height: 18px;
  margin-top: 1px;
  flex-shrink: 0;
  border: 1px solid var(--auth-panel-border);
  border-radius: 6px;
  background: var(--auth-panel-glass);
}
:deep(.al-point-dot::after) {
  content: '';
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--auth-panel-accent);
  box-shadow: 0 0 8px var(--auth-panel-accent);
}

/* Stepper */
:deep(.step-indicator) {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 18px;
}
:deep(.step-count) {
  flex-shrink: 0;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--auth-text-muted);
}
:deep(.step-track) {
  flex: 1;
  height: 4px;
  border-radius: 999px;
  background: var(--auth-border);
  overflow: hidden;
}
:deep(.step-fill) {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: var(--auth-accent);
  transition: width 0.35s cubic-bezier(0.23, 1, 0.32, 1);
}

/* Force du mot de passe */
:deep(.pwd-strength) {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-top: 2px;
}
:deep(.pwd-bars) { display: flex; gap: 4px; flex: 1; }
:deep(.pwd-bar) {
  flex: 1;
  height: 4px;
  border-radius: 99px;
  background: var(--auth-border);
  transition: background-color 0.25s ease;
}
:deep(.pwd-lvl-1) { background: var(--pwd-1); }
:deep(.pwd-lvl-2) { background: var(--pwd-2); }
:deep(.pwd-lvl-3) { background: var(--pwd-3); }
:deep(.pwd-lvl-4) { background: var(--pwd-4); }
:deep(.pwd-label) {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.02em;
  white-space: nowrap;
}
:deep(.pwd-lvl-1-txt) { color: var(--pwd-1); }
:deep(.pwd-lvl-2-txt) { color: var(--pwd-2); }
:deep(.pwd-lvl-3-txt) { color: var(--pwd-3); }
:deep(.pwd-lvl-4-txt) { color: var(--pwd-4); }
:deep(.pwd-rules) {
  list-style: none;
  margin: 2px 0 0;
  padding: 0;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px 14px;
}
:deep(.pwd-rules li) {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  line-height: 1.4;
  color: var(--auth-text-subtle);
  transition: color 0.2s ease;
}
:deep(.pwd-rules li.ok) { color: var(--auth-success); }
:deep(.pwd-rules svg) { width: 14px; height: 14px; flex-shrink: 0; }

/* Bloc Google lié */
:deep(.google-linked) {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border: 1px solid color-mix(in srgb, var(--auth-success) 24%, transparent);
  border-radius: 12px;
  background: var(--auth-success-soft);
  color: var(--auth-success);
  font-size: 13px;
}
:deep(.google-linked-avatar) {
  width: 28px;
  height: 28px;
  flex-shrink: 0;
  border-radius: 50%;
}
:deep(.google-linked-text) {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
:deep(.google-linked-cancel) {
  padding: 2px;
  border: 0;
  background: transparent;
  color: inherit;
  font-size: 14px;
  line-height: 1;
  cursor: pointer;
  opacity: 0.7;
}
:deep(.google-linked-cancel:hover) { opacity: 1; }
:deep(.google-linked-cancel svg) { width: 16px; height: 16px; }

/* État succès */
:deep(.success-state) { text-align: center; }
:deep(.success-icon) {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 56px;
  margin: 0 auto 20px;
  border: 1px solid color-mix(in srgb, var(--auth-accent) 22%, transparent);
  border-radius: 18px;
  background: var(--auth-accent-soft);
  color: var(--auth-accent);
}
:deep(.success-icon svg) { width: 26px; height: 26px; }
:deep(.success-hint) {
  margin: 8px 0 24px;
  font-size: 13px;
  line-height: 1.6;
  color: var(--auth-text-muted);
}
:deep(.success-links) {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-wrap: wrap;
  gap: 10px;
  font-size: 13px;
}
:deep(.al-sep) { color: var(--auth-text-subtle); }

/* Renvoi / code */
:deep(.resend-block) { margin-top: 22px; text-align: center; }
:deep(.resend-text) {
  margin: 0 0 6px;
  font-size: 13px;
  color: var(--auth-text-muted);
}
:deep(.resend-btn) {
  padding: 0;
  border: 0;
  background: none;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  border-radius: 6px;
}
:deep(.resend-btn:disabled) { opacity: 0.55; cursor: not-allowed; }
:deep(.login-2fa-actions) {
  display: flex;
  justify-content: center;
  gap: 22px;
  margin-top: -2px;
}
:deep(.login-2fa-actions .auth-link-muted) { color: var(--auth-accent); }
:deep(.login-2fa-actions .auth-link-muted:hover) { color: var(--auth-accent-hover); }
:deep(.link-missing) {
  margin: 0;
  font-size: 14px;
  line-height: 1.6;
  color: var(--auth-text-muted);
}
:deep(.code-field) {
  letter-spacing: 0.32em;
  font-variant-numeric: tabular-nums;
  font-weight: 600;
}

/* Lignes de champs */
:deep(.field-row) {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}

/* Focus visible cohérent */
.al :deep(a:focus-visible),
.al :deep(button:focus-visible),
.al :deep([tabindex]:focus-visible) {
  outline: 2px solid var(--auth-accent);
  outline-offset: 2px;
}

/* Transitions */
:deep(.slide-down-enter-active),
:deep(.slide-down-leave-active) { transition: opacity 0.2s ease, transform 0.2s ease; }
:deep(.slide-down-enter-from),
:deep(.slide-down-leave-to) { opacity: 0; transform: translateY(-6px); }
:deep(.fade-scale-enter-active),
:deep(.fade-scale-leave-active) { transition: opacity 0.25s ease, transform 0.25s ease; }
:deep(.fade-scale-enter-from),
:deep(.fade-scale-leave-to) { opacity: 0; transform: scale(0.98); }

/* ═══════════════════════════════════════════════════════════
   ANIMATION D'ENTRÉE
   ═══════════════════════════════════════════════════════════ */
@keyframes al-rise {
  from { opacity: 0; transform: translateY(14px); }
  to { opacity: 1; transform: none; }
}
.al-brand,
.al-aside-body,
.al-aside-footer,
.al-form-wrap {
  animation: al-rise 0.55s cubic-bezier(0.23, 1, 0.32, 1) both;
}
.al-brand { animation-delay: 0.02s; }
.al-aside-body { animation-delay: 0.08s; }
.al-aside-footer { animation-delay: 0.16s; }
.al-form-wrap { animation-delay: 0.1s; }

@keyframes al-spin {
  to { transform: rotate(360deg); }
}

/* ═══════════════════════════════════════════════════════════
   RESPONSIVE
   ═══════════════════════════════════════════════════════════ */
@media (max-width: 1023px) {
  .al {
    grid-template-columns: 1fr;
  }
  .al-aside {
    display: none;
  }
  .al-mobile-brand {
    display: inline-flex;
  }
  .al-topbar {
    padding: 16px 20px;
  }
  .al-main-body {
    justify-content: flex-start;
    padding: 8px 20px 32px;
  }
  .al-form-wrap {
    margin: 0 auto;
    padding: 0;
    border: 0;
    background: transparent;
    box-shadow: none;
    -webkit-backdrop-filter: none;
    backdrop-filter: none;
    animation-delay: 0.02s;
  }
  .al-mobile-footer {
    display: flex;
  }
}

@media (max-width: 560px) {
  .al-topbar {
    padding: 14px 16px;
  }
  .al-main-body {
    padding: 4px 16px 28px;
  }
  :deep(.login-title),
  :deep(.auth-card-title) {
    font-size: 24px;
  }
  :deep(.field-row) {
    grid-template-columns: 1fr;
  }
  :deep(.pwd-rules) {
    grid-template-columns: 1fr;
  }
  :deep(.field-input) {
    font-size: 16px;
  }
}

@media (max-height: 760px) and (min-width: 1024px) {
  .al-aside-body {
    padding-top: 24px;
    padding-bottom: 20px;
  }
  .al-hero {
    font-size: clamp(30px, 3vw, 38px);
  }
  .al-aside-extra {
    margin-top: 24px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .al-brand,
  .al-aside-body,
  .al-aside-footer,
  .al-form-wrap {
    animation: none !important;
  }
  .al *,
  .al *::before,
  .al *::after {
    transition-duration: 0.01ms !important;
    animation-duration: 0.01ms !important;
  }
}
</style>
