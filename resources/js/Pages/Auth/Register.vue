<template>
  <AuthLayout
    :eyebrow="$t('auth.badge_register')"
    :description="$t('auth.register_welcome_description')"
    max-width="460"
  >
    <template #aside-title>{{ $t('auth.register_welcome_title') }}</template>

    <template #aside>
      <ul class="al-points" :aria-label="$t('auth.register_benefits_aria')">
        <li><span class="al-point-dot" aria-hidden="true"></span><span>{{ $t('auth.register_benefit_1') }}</span></li>
        <li><span class="al-point-dot" aria-hidden="true"></span><span>{{ $t('auth.register_benefit_2') }}</span></li>
        <li><span class="al-point-dot" aria-hidden="true"></span><span>{{ $t('auth.register_benefit_3') }}</span></li>
      </ul>
    </template>

    <div class="login-head">
      <div class="step-indicator">
        <span class="step-count">{{ $t('auth.step_indicator', { current: currentStep, total: 2 }) }}</span>
        <div
          class="step-track"
          role="progressbar"
          aria-valuemin="1"
          aria-valuemax="2"
          :aria-valuenow="currentStep"
          :aria-valuetext="currentStep === 1 ? $t('auth.step_company') : $t('auth.step_account')"
        >
          <span class="step-fill" :style="{ width: `${(currentStep / 2) * 100}%` }"></span>
        </div>
      </div>
      <h2 class="login-title">{{ $t('auth.register') }}</h2>
      <p class="login-sub">{{ currentStep === 1 ? $t('auth.step_company') : $t('auth.your_account') }}</p>
    </div>

    <transition name="slide-down">
      <div v-if="error" class="auth-alert auth-alert-error" role="alert" aria-live="assertive">
        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
        <span>{{ error }}</span>
      </div>
    </transition>

    <form @submit.prevent="onSubmit" novalidate>
      <div class="auth-form">
        <template v-if="googleConfigured && !googleIdToken">
          <GoogleSignInButton @credential="onGoogleCredential" @error="onGoogleError" />
          <div class="auth-divider"><span>{{ $t('auth.or') }}</span></div>
        </template>
        <div v-else-if="googleIdToken" class="google-linked">
          <img v-if="googleAvatar" :src="googleAvatar" alt="" class="google-linked-avatar" referrerpolicy="no-referrer" />
          <span class="google-linked-text">{{ $t('auth.google_signup', { email: form.email }) }}</span>
          <button type="button" class="google-linked-cancel" @click="cancelGoogle" :title="$t('common.cancel')" :aria-label="$t('common.cancel')">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15" stroke-linecap="round"/></svg>
          </button>
        </div>

        <transition :name="transitionName" mode="out-in">
          <div v-if="currentStep === 1" key="step1" class="step-pane">
            <TextInput
              id="reg-company-name"
              v-model="form.company_name"
              :label="$t('auth.company_name')"
              type="text"
              autocomplete="organization"
              :placeholder="$t('auth.company_name_placeholder')"
              :required="true"
              :error="step1Errors.company_name || (errors.company_name ? errors.company_name[0] : '')"
              autofocus
            >
              <template #icon>
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 16.5V4.5A1 1 0 015 3.5h10a1 1 0 011 1v12M3 16.5h14M7 7h2m2 0h2M7 10h2m2 0h2"/></svg>
              </template>
            </TextInput>

            <TextInput
              id="reg-slug"
              v-model="form.company_slug"
              :label="$t('auth.company_domain')"
              type="text"
              :placeholder="$t('auth.company_slug_placeholder')"
              :required="true"
              :error="step1Errors.company_slug || (errors.company_slug ? errors.company_slug[0] : '')"
              @input="slugTouched = true"
            >
              <template #icon>
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M8.5 11.5a2.5 2.5 0 003.54 0l2.12-2.12a2.5 2.5 0 00-3.54-3.54L9.4 7.06M11.5 8.5a2.5 2.5 0 00-3.54 0l-2.12 2.12a2.5 2.5 0 003.54 3.54l1.22-1.22"/></svg>
              </template>
            </TextInput>

            <div class="field-group">
              <label for="reg-industry" class="field-label">{{ $t('auth.industry') }}</label>
              <BaseSelect
                id="reg-industry"
                v-model="form.industry"
                :options="industrySelectOptions"
                :placeholder="$t('auth.choose_industry')"
                :invalid="!!errors.industry"
              />
            </div>

            <div class="field-group">
              <label for="reg-size" class="field-label">{{ $t('auth.company_size') }}</label>
              <BaseSelect
                id="reg-size"
                v-model="form.size"
                :options="sizeSelectOptions"
                :placeholder="$t('auth.choose_size')"
                :invalid="!!errors.size"
              />
            </div>

            <div class="login-submit">
              <PrimaryButton type="button" @click="goNext">
                {{ $t('auth.continue') }}
              </PrimaryButton>
            </div>
          </div>

          <div v-else key="step2" class="step-pane">
            <TextInput
              id="reg-name"
              v-model="form.name"
              :label="$t('auth.name')"
              type="text"
              autocomplete="name"
              :placeholder="$t('auth.full_name_placeholder')"
              :required="true"
              :error="step2Errors.name || (errors.name ? errors.name[0] : '')"
              autofocus
            >
              <template #icon>
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M10 10a3 3 0 100-6 3 3 0 000 6Zm-5 6.5c0-2.5 2.2-4.5 5-4.5s5 2 5 4.5"/></svg>
              </template>
            </TextInput>

            <TextInput
              id="reg-email"
              v-model="form.email"
              :label="$t('auth.email')"
              type="email"
              autocomplete="email"
              :placeholder="$t('auth.email_placeholder')"
              :required="true"
              :disabled="!!googleIdToken"
              :error="step2Errors.email || (errors.email ? errors.email[0] : '')"
            >
              <template #icon>
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="2.5" y="4.5" width="15" height="11" rx="2"/><path d="M3 5l7 5 7-5"/></svg>
              </template>
            </TextInput>

            <div v-if="!googleIdToken" class="field-group">
              <TextInput
                id="reg-password"
                v-model="form.password"
                :label="$t('auth.password')"
                type="password"
                autocomplete="new-password"
                :placeholder="$t('auth.password_minimum')"
                :required="true"
                :error="step2Errors.password || (errors.password ? errors.password[0] : '')"
                :toggle-password="true"
              >
                <template #icon>
                  <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="4" y="8" width="12" height="9" rx="2"/><path d="M7 8V6a3 3 0 016 0v2"/></svg>
                </template>
              </TextInput>
              <div class="pwd-strength" v-if="form.password">
                <div class="pwd-bars">
                  <div v-for="n in 4" :key="n" class="pwd-bar" :class="pwdStrength >= n ? `pwd-lvl-${pwdStrength}` : ''"></div>
                </div>
                <span class="pwd-label" :class="`pwd-lvl-${pwdStrength}-txt`">{{ pwdLabels[pwdStrength - 1] || '' }}</span>
              </div>
              <p class="pwd-hint">{{ $t('auth.password_hint_min') }}</p>
            </div>

            <TextInput
              v-if="!googleIdToken"
              id="reg-confirm"
              v-model="form.password_confirmation"
              :label="$t('auth.confirm_password')"
              type="password"
              autocomplete="new-password"
              placeholder="••••••••"
              :required="true"
              :error="step2Errors.password_confirmation || (form.password_confirmation && form.password !== form.password_confirmation ? $t('auth.passwords_mismatch') : '')"
              :toggle-password="true"
            >
              <template #icon>
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="4" y="8" width="12" height="9" rx="2"/><path d="M7 8V6a3 3 0 016 0v2"/></svg>
              </template>
            </TextInput>

            <div class="login-submit">
              <PrimaryButton type="submit" :loading="loading" :loading-text="$t('auth.register_loading')">
                {{ $t('auth.start_free_trial') }}
              </PrimaryButton>
            </div>
            <button type="button" class="step-back" @click="goBack">
              <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17 10a.75.75 0 01-.75.75H5.612l4.158 3.96a.75.75 0 11-1.04 1.08l-5.5-5.25a.75.75 0 010-1.08l5.5-5.25a.75.75 0 111.04 1.08L5.612 9.25H16.25A.75.75 0 0117 10z" clip-rule="evenodd"/></svg>
              {{ $t('auth.back') }}
            </button>
          </div>
        </transition>
      </div>
    </form>

    <p class="auth-switch-text">
      {{ $t('auth.has_account') }}
      <router-link :to="{ name: 'Login' }" class="auth-switch-link">{{ $t('auth.sign_in') }}</router-link>
    </p>
  </AuthLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import { switchLocale } from '../../i18n';
import { industryOptions } from '../../utils/format';
import { isGoogleConfigured } from '../../utils/google';
import AuthLayout from '../../Components/AuthLayout.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';
import TextInput from '../../Components/TextInput.vue';
import PrimaryButton from '../../Components/PrimaryButton.vue';
import GoogleSignInButton from '../../Components/GoogleSignInButton.vue';

const router = useRouter();
const { t } = useI18n();

const loading = ref(false);
const error = ref('');
const errors = reactive({});
const currentStep = ref(1);
const attemptedStep1 = ref(false);
const attemptedStep2 = ref(false);
const transitionName = ref('step-next');

// Google OAuth state
const googleConfigured = isGoogleConfigured();
const googleIdToken = ref('');
const googleAvatar = ref('');
const form = reactive({
  name: '', email: '', password: '', password_confirmation: '',
  company_name: '', company_slug: '', industry: '', size: '',
});
const slugTouched = ref(false);

function slugify(value) {
  return (value || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
}

watch(() => form.company_name, (name) => {
  if (!slugTouched.value) form.company_slug = slugify(name);
});

const industrySelectOptions = computed(() =>
  industryOptions.map((value, index) => ({
    value,
    label: t(`auth.industry_options.${index}`),
    // Trait de séparation avant « Autre ».
    separator: index === industryOptions.length - 1,
  })),
);

const sizeSelectOptions = computed(() => [
  { value: 'petite', label: `${t('auth.size_petite')} (1-9)` },
  { value: 'moyenne', label: `${t('auth.size_moyenne')} (10-49)` },
  { value: 'grande', label: `${t('auth.size_grande')} (50+)` },
]);

const pwdStrength = computed(() => {
  const p = form.password;
  if (!p) return 0;
  let s = 0;
  if (p.length >= 8) s++;
  if (/[A-Z]/.test(p) && /[a-z]/.test(p)) s++;
  if (/[0-9]/.test(p)) s++;
  if (/[^A-Za-z0-9]/.test(p)) s++;
  return Math.max(1, s);
});
const pwdLabels = computed(() => ['very_weak', 'weak', 'medium', 'strong'].map(key => t(`auth.password_strength.${key}`)));

const req = (field) => {
  const key = 'validation.required';
  const msg = t(key, { attribute: field });
  return msg === key ? `${field} est requis.` : msg;
};

const step1Errors = computed(() => {
  if (!attemptedStep1.value) return {};
  const e = {};
  if (!form.company_name.trim()) e.company_name = req(t('auth.company_name'));
  if (!form.company_slug.trim()) e.company_slug = req(t('auth.company_domain'));
  return e;
});

const step2Errors = computed(() => {
  if (!attemptedStep2.value) return {};
  const e = {};
  if (!form.name.trim()) e.name = req(t('auth.name'));
  if (!form.email.trim()) e.email = req(t('auth.email'));
  if (!googleIdToken.value) {
    if (!form.password) e.password = req(t('auth.password'));
    else if (form.password.length < 8 || !/[A-Z]/.test(form.password) || !/[a-z]/.test(form.password) || !/[0-9]/.test(form.password) || !/[^A-Za-z0-9]/.test(form.password)) {
      e.password = t('auth.password_requirements_error');
    }
    if (!form.password_confirmation) e.password_confirmation = req(t('auth.confirm_password'));
    else if (form.password !== form.password_confirmation) e.password_confirmation = t('auth.passwords_mismatch');
  }
  return e;
});

function step1Valid() {
  return !!(form.company_name.trim() && form.company_slug.trim());
}

function goNext() {
  attemptedStep1.value = true;
  error.value = '';
  if (!step1Valid()) return;
  transitionName.value = 'step-next';
  currentStep.value = 2;
}

function goBack() {
  transitionName.value = 'step-prev';
  currentStep.value = 1;
  error.value = '';
}

function onSubmit() {
  if (currentStep.value === 1) {
    goNext();
    return;
  }
  attemptedStep2.value = true;
  const hasStep2Errors = Object.keys(step2Errors.value).length > 0;
  if (hasStep2Errors) return;
  register();
}

function cancelGoogle() {
  googleIdToken.value = '';
  googleAvatar.value = '';
  form.name = '';
  form.email = '';
}

function onGoogleError() {
  error.value = t('auth.google_error');
}

async function onGoogleCredential(idToken) {
  loading.value = true;
  error.value = '';
  try {
    const { data: profile } = await axios.post('/auth/google/profile', { id_token: idToken });
    if (!profile.is_new) {
      const { data } = await axios.post('/auth/google', { id_token: idToken });
      localStorage.setItem('token', data.access_token);
      localStorage.setItem('user', JSON.stringify(data.user));
      if (data.user?.locale) switchLocale(data.user.locale);
      router.push({ name: 'Dashboard' });
      return;
    }
    form.name = profile.name || '';
    form.email = profile.email || '';
    googleIdToken.value = idToken;
    googleAvatar.value = profile.avatar || '';
  } catch (err) {
    error.value = err.response?.data?.message || t('auth.google_error');
  } finally {
    loading.value = false;
  }
}

onMounted(async () => {
  const pending = sessionStorage.getItem('google_id_token');
  if (pending) {
    sessionStorage.removeItem('google_id_token');
    await onGoogleCredential(pending);
  }
});

function applyServerErrors(apiErrors) {
  Object.assign(errors, apiErrors || {});
  const step1Fields = ['company_name', 'company_slug', 'industry', 'size'];
  const hasStep1Error = step1Fields.some((k) => !!apiErrors?.[k]);
  if (hasStep1Error) {
    attemptedStep1.value = true;
    transitionName.value = 'step-prev';
    currentStep.value = 1;
  } else {
    attemptedStep2.value = true;
    currentStep.value = 2;
  }
}

async function register() {
  loading.value = true;
  error.value = '';
  Object.keys(errors).forEach(k => delete errors[k]);
  try {
    form.company_name = form.company_name.trim();
    form.company_slug = (form.company_slug || slugify(form.company_name)).trim();
    if (googleIdToken.value) {
      const payload = {
        id_token: googleIdToken.value,
        company_name: form.company_name,
        company_slug: form.company_slug,
        industry: form.industry || undefined,
        size: form.size || undefined,
      };
      const { data } = await axios.post('/auth/google', payload);
      localStorage.setItem('token', data.access_token);
      localStorage.setItem('user', JSON.stringify(data.user));
      if (data.user?.locale) switchLocale(data.user.locale);
      router.push({ name: 'Dashboard' });
      return;
    }
    const payload = {
      name: form.name.trim(),
      email: form.email.trim(),
      password: form.password,
      password_confirmation: form.password_confirmation,
      company_name: form.company_name,
      company_slug: form.company_slug,
      industry: form.industry || undefined,
      size: form.size || undefined,
    };
    const { data } = await axios.post('/auth/register', payload);
    localStorage.setItem('user', JSON.stringify(data.user));
    if (data.user?.locale) switchLocale(data.user.locale);
    router.push({ name: 'VerifyEmail', query: { email: form.email, ...(data.email_sent === false ? { mail_failed: '1' } : {}) } });
  } catch (err) {
    const apiErrors = err.response?.data?.errors;
    if (err.response?.status === 422 && apiErrors) applyServerErrors(apiErrors);
    error.value = err.response?.data?.message || t('auth.register_error');
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
.step-pane {
  display: flex;
  flex-direction: column;
  gap: 20px;
}
.step-back {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  align-self: flex-start;
  margin-top: -4px;
  padding: 4px 0;
  border: 0;
  background: transparent;
  color: var(--auth-text-muted);
  font-size: 13px;
  font-weight: 600;
  font-family: inherit;
  cursor: pointer;
  border-radius: 6px;
  transition: color 0.15s ease;
}
.step-back:hover { color: var(--auth-text); }
.step-back svg { width: 16px; height: 16px; }

.step-next-enter-active,
.step-next-leave-active,
.step-prev-enter-active,
.step-prev-leave-active {
  transition: opacity 250ms cubic-bezier(0.23, 1, 0.32, 1), transform 250ms cubic-bezier(0.23, 1, 0.32, 1);
}
.step-next-enter-from,
.step-prev-leave-to { opacity: 0; transform: translateX(10px); }
.step-next-leave-to,
.step-prev-enter-from { opacity: 0; transform: translateX(-10px); }

@media (prefers-reduced-motion: reduce) {
  .step-next-enter-active,
  .step-next-leave-active,
  .step-prev-enter-active,
  .step-prev-leave-active {
    transition: opacity 150ms ease;
    transform: none;
  }
  .step-next-enter-from,
  .step-next-leave-to,
  .step-prev-enter-from,
  .step-prev-leave-to { transform: none; }
}
</style>
