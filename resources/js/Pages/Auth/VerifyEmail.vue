<template>
  <AuthLayout
    :eyebrow="$t('auth.badge_verify')"
    :description="$t('auth.verify_email_description')"
    max-width="460"
  >
    <template #aside-title>{{ $t('auth.verify_email_heading') }}</template>

    <template #aside>
      <ul class="al-points" :aria-label="$t('auth.how_it_works')">
        <li><span class="al-point-dot" aria-hidden="true"></span><span>{{ $t('auth.verify_step_inbox') }}</span></li>
        <li><span class="al-point-dot" aria-hidden="true"></span><span>{{ $t('auth.verify_step_code') }}</span></li>
        <li><span class="al-point-dot" aria-hidden="true"></span><span>{{ $t('auth.verify_step_resend') }}</span></li>
      </ul>
    </template>

    <div class="login-head">
      <h2 class="login-title">{{ $t('auth.verify_email') }}</h2>
      <p class="login-sub">{{ $t('auth.verify_email_title') }}</p>
    </div>

    <transition name="slide-down">
      <div v-if="success" class="auth-alert auth-alert-success" role="status" aria-live="polite">
        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/></svg>
        <span>{{ success }}</span>
      </div>
    </transition>

    <transition name="slide-down">
      <div v-if="error" class="auth-alert auth-alert-error" role="alert" aria-live="assertive">
        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
        <span>{{ error }}</span>
      </div>
    </transition>

    <div v-if="route.query.mail_failed" class="auth-alert auth-alert-warning" role="status" aria-live="polite">
      <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
      <span>{{ $t('auth.email_not_sent') }}</span>
    </div>

    <form @submit.prevent="verify" class="auth-form">
      <TextInput
        id="verify-email"
        v-model="email"
        :label="$t('auth.email')"
        type="email"
        autocomplete="email"
        :placeholder="$t('auth.email_placeholder')"
        :required="true"
        :disabled="!!prefilledEmail"
        :autofocus="!prefilledEmail"
        :error="errors.email ? errors.email[0] : ''"
      >
        <template #icon>
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="2.5" y="4.5" width="15" height="11" rx="2"/><path d="M3 5l7 5 7-5"/></svg>
        </template>
      </TextInput>

      <TextInput
        id="verify-code"
        v-model="code"
        :label="$t('auth.verification_code')"
        type="text"
        inputmode="numeric"
        autocomplete="one-time-code"
        placeholder="••••••"
        :required="true"
        :autofocus="!!prefilledEmail"
        :error="errors.code ? errors.code[0] : ''"
        maxlength="6"
        pattern="\d{6}"
        class="code-field"
      >
        <template #icon>
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="4" y="8" width="12" height="9" rx="2"/><path d="M7 8V6a3 3 0 016 0v2"/></svg>
        </template>
      </TextInput>

      <div class="login-submit">
        <PrimaryButton type="submit" :loading="loading" :loading-text="$t('auth.verifying')">
          {{ $t('auth.confirm_email') }}
        </PrimaryButton>
      </div>
    </form>

    <div class="resend-block">
      <p class="resend-text">{{ $t('auth.no_code_received') }}</p>
      <button type="button" :disabled="resending || resendCooldown > 0" @click="resend" class="auth-switch-link resend-btn">
        <template v-if="resending">{{ $t('auth.sending_code') }}</template>
        <template v-else-if="resendCooldown > 0">{{ $t('auth.resend_in', { seconds: resendCooldown }) }}</template>
        <template v-else>{{ $t('auth.resend_code') }}</template>
      </button>
    </div>

    <p class="auth-switch-text">
      {{ $t('auth.has_account') }}
      <router-link :to="{ name: 'Login' }" class="auth-switch-link">{{ $t('auth.sign_in') }}</router-link>
    </p>
  </AuthLayout>
</template>

<script setup>
import { ref, reactive, onMounted, onBeforeUnmount, computed, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import { switchLocale } from '../../i18n';
import AuthLayout from '../../Components/AuthLayout.vue';
import TextInput from '../../Components/TextInput.vue';
import PrimaryButton from '../../Components/PrimaryButton.vue';

const route = useRoute();
const router = useRouter();
const { t } = useI18n();

const email = ref('');
const prefilledEmail = computed(() => route.query.email || '');
const code = ref('');
const loading = ref(false);
const resending = ref(false);
const error = ref('');
const success = ref('');
const errors = reactive({});
const resendCooldown = ref(0);
let cooldownTimer = null;

watch(code, (val) => {
  const digits = (val || '').replace(/\D/g, '').slice(0, 6);
  if (digits !== val) {
    code.value = digits;
    return;
  }
  if (digits.length === 6 && email.value && !loading.value && !success.value) {
    verify();
  }
});

onMounted(() => {
  if (prefilledEmail.value) {
    email.value = prefilledEmail.value;
  } else {
    const user = JSON.parse(localStorage.getItem('user') || '{}');
    if (user.email) email.value = user.email;
  }
});

onBeforeUnmount(() => {
  if (cooldownTimer) clearInterval(cooldownTimer);
});

async function verify() {
  loading.value = true;
  error.value = '';
  success.value = '';
  Object.keys(errors).forEach(k => delete errors[k]);
  try {
    const { data } = await axios.post('/auth/verify-email', { email: email.value, code: code.value });
    localStorage.setItem('token', data.access_token);
    localStorage.setItem('user', JSON.stringify(data.user));
    if (data.user?.locale) switchLocale(data.user.locale);
    router.push({ name: 'Dashboard' });
  } catch (err) {
    if (err.response?.status === 422) Object.assign(errors, err.response.data.errors || {});
    error.value = err.response?.data?.message || t('auth.verification_error');
  } finally {
    loading.value = false;
  }
}

async function resend() {
  resending.value = true;
  error.value = '';
  success.value = '';
  try {
    await axios.post('/auth/resend-verification', { email: email.value });
    success.value = t('auth.code_resent');
    startCooldown(60);
  } catch (err) {
    if (err.response?.status === 429) {
      error.value = t('auth.resend_throttled');
    } else if (err.response?.data?.errors?.email) {
      error.value = err.response.data.errors.email[0];
    } else {
      error.value = err.response?.data?.message || t('auth.resend_error');
    }
  } finally {
    resending.value = false;
  }
}

function startCooldown(seconds) {
  resendCooldown.value = seconds;
  if (cooldownTimer) clearInterval(cooldownTimer);
  cooldownTimer = setInterval(() => {
    resendCooldown.value -= 1;
    if (resendCooldown.value <= 0) {
      clearInterval(cooldownTimer);
      cooldownTimer = null;
    }
  }, 1000);
}
</script>

