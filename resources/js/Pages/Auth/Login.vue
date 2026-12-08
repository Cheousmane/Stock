<template>
  <AuthLayout
    :eyebrow="$t('auth.badge_login')"
    :description="$t('auth.login_welcome_description')"
  >
    <template #aside-title>{{ $t('auth.login_welcome_title') }}</template>

    <template #aside>
      <ul class="al-points" :aria-label="$t('auth.how_it_works')">
        <li v-for="(f, i) in features" :key="i">
          <span class="al-point-dot" aria-hidden="true"></span>
          <span>{{ f }}</span>
        </li>
      </ul>
    </template>

    <div class="login-head">
      <h2 class="login-title">
        {{ twoFactorRequired ? $t('auth.two_factor_code') : $t('auth.login') }}
      </h2>
      <p class="login-sub">
        {{ twoFactorRequired ? $t('auth.two_factor_hint') : $t('auth.login_description') }}
      </p>
    </div>

    <transition name="slide-down">
      <div v-if="error" class="auth-alert auth-alert-error" role="alert" aria-live="assertive">
        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
        <span>{{ error }}</span>
      </div>
    </transition>
    <transition name="slide-down">
      <div v-if="info" class="auth-alert auth-alert-success" role="status" aria-live="polite">
        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/></svg>
        <span>{{ info }}</span>
      </div>
    </transition>

    <!-- 2FA super-admin -->
    <form v-if="twoFactorRequired" class="auth-form" @submit.prevent="verifyTwoFactor">
      <TextInput
        id="login-2fa"
        v-model="twoFactorCode"
        :label="$t('auth.two_factor_code')"
        type="text"
        inputmode="text"
        autocomplete="one-time-code"
        :placeholder="$t('auth.two_factor_placeholder')"
        :required="true"
        autofocus
      >
        <template #icon>
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="4" y="8" width="12" height="9" rx="2"/><path d="M7 8V6a3 3 0 016 0v2"/></svg>
        </template>
      </TextInput>

      <PrimaryButton type="submit" :loading="twoFactorLoading" :loading-text="$t('auth.verifying')">
        {{ $t('auth.verify_code') }}
      </PrimaryButton>

      <div class="login-2fa-actions">
        <button type="button" class="auth-link-muted" :disabled="resendingTwoFactor" @click="resendTwoFactor">{{ $t('auth.resend_code') }}</button>
        <button type="button" class="auth-link-muted" @click="cancelTwoFactor">{{ $t('common.back') }}</button>
      </div>
    </form>

    <!-- Login form -->
    <form v-else class="auth-form" @submit.prevent="login">
      <template v-if="googleConfigured">
        <GoogleSignInButton text="signin_with" @credential="onGoogleCredential" @error="onGoogleError" />
        <div class="auth-divider"><span>{{ $t('auth.or') }}</span></div>
      </template>

      <TextInput
        id="login-email"
        v-model="form.email"
        :label="$t('auth.email')"
        type="email"
        autocomplete="email"
        :placeholder="$t('auth.email_placeholder')"
        :required="true"
        :error="errors.email ? errors.email[0] : ''"
        autofocus
        list="login-email-list"
        :options="emailSuggestions"
      >
        <template #icon>
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="2.5" y="4.5" width="15" height="11" rx="2"/><path d="M3 5l7 5 7-5"/></svg>
        </template>
      </TextInput>

      <TextInput
        id="login-password"
        v-model="form.password"
        :label="$t('auth.password')"
        type="password"
        autocomplete="current-password"
        placeholder="••••••••"
        :required="true"
        :error="errors.password ? errors.password[0] : ''"
        :toggle-password="true"
      >
        <template #icon>
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="4" y="8" width="12" height="9" rx="2"/><path d="M7 8V6a3 3 0 016 0v2"/></svg>
        </template>
      </TextInput>

      <div class="form-meta">
        <label class="remember-label">
          <input type="checkbox" v-model="form.remember" class="remember-check" />
          <span class="remember-box" aria-hidden="true"></span>
          <span class="remember-text">{{ $t('auth.remember_me') }}</span>
        </label>
        <router-link :to="{ name: 'ForgotPassword' }" class="forgot-link">{{ $t('auth.forgot_password') }}</router-link>
      </div>

      <div class="login-submit">
        <PrimaryButton type="submit" :loading="loading" :loading-text="$t('auth.login_loading')">
          {{ $t('auth.sign_in') }}
        </PrimaryButton>
      </div>
    </form>

    <p v-if="hasRegister && !twoFactorRequired" class="auth-switch-text">
      {{ $t('auth.no_account') }}
      <router-link :to="{ name: 'Register' }" class="auth-switch-link">{{ $t('auth.create_account') }}</router-link>
    </p>
  </AuthLayout>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import { switchLocale } from '../../i18n';
import { useSuggestions } from '../../composables/useSuggestions';
import { isGoogleConfigured } from '../../utils/google';
import AuthLayout from '../../Components/AuthLayout.vue';
import TextInput from '../../Components/TextInput.vue';
import PrimaryButton from '../../Components/PrimaryButton.vue';
import GoogleSignInButton from '../../Components/GoogleSignInButton.vue';

const REMEMBER_EMAIL_KEY = 'remembered_email';
const { saveValue: saveEmailSuggestion } = useSuggestions('login_email');
const router = useRouter();
const { t } = useI18n();

const loading = ref(false);
const error = ref('');
const info = ref('');
const errors = reactive({});
const form = reactive({ email: '', password: '', remember: false });
const googleConfigured = isGoogleConfigured();
// État du challenge 2FA obligatoire pour les super-admins.
const twoFactorRequired = ref(false);
const challengeToken = ref('');
const twoFactorCode = ref('');
const twoFactorLoading = ref(false);
const resendingTwoFactor = ref(false);

const hasRegister = computed(() => router.hasRoute('Register'));
const features = computed(() => [1, 2, 3].map(number => t(`auth.features.${number}`)));

const emailSuggestions = computed(() => {
  const all = JSON.parse(localStorage.getItem('form_suggestions') || '{}');
  return all.login_email || [];
});

onMounted(() => {
  const saved = localStorage.getItem(REMEMBER_EMAIL_KEY);
  if (saved) { form.email = saved; form.remember = true; }
  const suspended = sessionStorage.getItem('account_suspended');
  if (suspended) {
    error.value = suspended;
    sessionStorage.removeItem('account_suspended');
  }
});

function onGoogleError() {
  error.value = t('auth.google_error');
}

async function onGoogleCredential(idToken) {
  loading.value = true;
  error.value = '';
  info.value = '';
  try {
    const { data } = await axios.post('/auth/google', { id_token: idToken });
    if (data.requires_2fa) {
      twoFactorRequired.value = true;
      challengeToken.value = data.challenge_token;
      twoFactorCode.value = '';
      info.value = data.message || t('auth.two_factor_sent');
      return;
    }
    completeLogin(data);
  } catch (err) {
    // Nouveau compte Google sans entreprise : bascule vers l'inscription pré-remplie.
    if (err.response?.status === 422 && err.response?.data?.errors?.company_name) {
      sessionStorage.setItem('google_id_token', idToken);
      router.push({ name: 'Register' });
      return;
    }
    error.value = err.response?.data?.message || t('auth.google_error');
  } finally {
    loading.value = false;
  }
}

// Finalise la connexion après authentification réussie (ou après 2FA).
function completeLogin(data) {
  saveEmailSuggestion(form.email);
  if (form.remember) localStorage.setItem(REMEMBER_EMAIL_KEY, form.email);
  else localStorage.removeItem(REMEMBER_EMAIL_KEY);
  localStorage.setItem('token', data.access_token);
  localStorage.setItem('user', JSON.stringify(data.user));
  if (data.user?.locale) switchLocale(data.user.locale);
  router.push({ name: 'Dashboard' });
}

async function login() {
  loading.value = true;
  error.value = '';
  info.value = '';
  Object.keys(errors).forEach(k => delete errors[k]);
  try {
    const { data } = await axios.post('/auth/login', form);
    if (data.requires_2fa) {
      twoFactorRequired.value = true;
      challengeToken.value = data.challenge_token;
      twoFactorCode.value = '';
      info.value = data.message || t('auth.two_factor_sent');
      return;
    }
    completeLogin(data);
  } catch (err) {
    const apiErrors = err.response?.data?.errors;
    if (apiErrors?.email_verification) {
      await axios.post('/auth/resend-verification', { email: form.email }).catch(() => {});
      router.push({ name: 'VerifyEmail', query: { email: form.email } });
      return;
    }
    if (apiErrors) Object.assign(errors, apiErrors);
    error.value = err.response?.data?.message || t('auth.invalid_credentials');
  } finally {
    loading.value = false;
  }
}

function cancelTwoFactor() {
  twoFactorRequired.value = false;
  challengeToken.value = '';
  twoFactorCode.value = '';
  info.value = '';
  error.value = '';
}

// Vérifie le code OTP 2FA et récupère le token admin final.
async function verifyTwoFactor() {
  twoFactorLoading.value = true;
  error.value = '';
  info.value = '';
  try {
    const { data } = await axios.post('/auth/2fa/verify', { code: twoFactorCode.value }, {
      headers: { Authorization: `Bearer ${challengeToken.value}` },
    });
    completeLogin(data);
  } catch (err) {
    error.value = err.response?.data?.errors?.code?.[0] || err.response?.data?.message || t('auth.two_factor_invalid');
  } finally {
    twoFactorLoading.value = false;
  }
}

// Renvoie un code OTP 2FA.
async function resendTwoFactor() {
  resendingTwoFactor.value = true;
  error.value = '';
  info.value = '';
  try {
    const { data } = await axios.post('/auth/2fa/resend', {}, {
      headers: { Authorization: `Bearer ${challengeToken.value}` },
    });
    info.value = data?.message || t('auth.two_factor_resent');
  } catch (err) {
    error.value = err.response?.data?.message || t('auth.two_factor_resend_error');
  } finally {
    resendingTwoFactor.value = false;
  }
}
</script>

