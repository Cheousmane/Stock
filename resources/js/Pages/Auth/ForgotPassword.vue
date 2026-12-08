<template>
  <AuthLayout
    :eyebrow="$t('auth.badge_forgot')"
    :description="$t('auth.forgot_welcome_description')"
    max-width="460"
  >
    <template #aside-title>{{ $t('auth.forgot_welcome_title') }}</template>

    <template #aside>
      <ul class="al-points" :aria-label="$t('auth.how_it_works')">
        <li><span class="al-point-dot" aria-hidden="true"></span><span>{{ $t('auth.forgot_step_email') }}</span></li>
        <li><span class="al-point-dot" aria-hidden="true"></span><span>{{ $t('auth.forgot_step_inbox') }}</span></li>
        <li><span class="al-point-dot" aria-hidden="true"></span><span>{{ $t('auth.forgot_step_link') }}</span></li>
      </ul>
    </template>

    <transition name="fade-scale" mode="out-in">
      <div v-if="success" key="success" class="success-state">
        <div class="success-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
        </div>
        <h2 class="login-title">{{ $t('auth.email_sent') }}</h2>
        <p class="login-sub" role="status" aria-live="polite">{{ success }}</p>
        <p class="success-hint">{{ $t('auth.check_spam') }}</p>

        <div class="auth-form" style="gap:16px">
          <router-link :to="{ name: 'Login' }" class="auth-submit-btn" style="text-decoration:none">
            <span class="btn-inner">{{ $t('auth.back_to_login') }}</span>
          </router-link>
          <div class="success-links">
            <button type="button" class="auth-switch-link resend-btn" :disabled="resending || resendCooldown > 0" @click="resend">
              <template v-if="resending">{{ $t('auth.sending_reset_link') }}</template>
              <template v-else-if="resendCooldown > 0">{{ $t('auth.resend_in', { seconds: resendCooldown }) }}</template>
              <template v-else>{{ $t('auth.resend_link') }}</template>
            </button>
            <span class="al-sep" aria-hidden="true">·</span>
            <button type="button" class="auth-link-muted resend-btn" @click="changeEmail">{{ $t('auth.change_email') }}</button>
          </div>
        </div>
      </div>

      <div v-else key="form">
        <div class="login-head">
          <h2 class="login-title">{{ $t('auth.reset_password') }}</h2>
          <p class="login-sub">{{ $t('auth.enter_email_for_reset') }}</p>
        </div>

        <transition name="slide-down">
          <div v-if="error" class="auth-alert auth-alert-error" role="alert" aria-live="assertive">
            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
            <span>{{ error }}</span>
          </div>
        </transition>

        <form @submit.prevent="submit" class="auth-form">
          <TextInput
            id="forgot-email"
            v-model="email"
            :label="$t('auth.email')"
            type="email"
            autocomplete="email"
            :placeholder="$t('auth.email_placeholder')"
            :required="true"
            :error="errors.email ? errors.email[0] : ''"
            autofocus
          >
            <template #icon>
              <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="2.5" y="4.5" width="15" height="11" rx="2"/><path d="M3 5l7 5 7-5"/></svg>
            </template>
          </TextInput>

          <div class="login-submit">
            <PrimaryButton type="submit" :loading="loading" :loading-text="$t('auth.sending_reset_link')">
              {{ $t('auth.send_reset_link') }}
            </PrimaryButton>
          </div>
        </form>

        <p class="auth-switch-text">
          <router-link :to="{ name: 'Login' }" class="auth-link-muted">
            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17 10a.75.75 0 01-.75.75H5.612l4.158 3.96a.75.75 0 11-1.04 1.08l-5.5-5.25a.75.75 0 010-1.08l5.5-5.25a.75.75 0 111.04 1.08L5.612 9.25H16.25A.75.75 0 0117 10z" clip-rule="evenodd"/></svg>
            {{ $t('auth.back_to_login') }}
          </router-link>
        </p>
      </div>
    </transition>
  </AuthLayout>
</template>

<script setup>
import { ref, reactive, onBeforeUnmount } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import AuthLayout from '../../Components/AuthLayout.vue';
import TextInput from '../../Components/TextInput.vue';
import PrimaryButton from '../../Components/PrimaryButton.vue';

const { t } = useI18n();
const email = ref('');
const loading = ref(false);
const resending = ref(false);
const error = ref('');
const success = ref('');
const errors = reactive({});
const resendCooldown = ref(0);
let cooldownTimer = null;

onBeforeUnmount(() => {
  if (cooldownTimer) clearInterval(cooldownTimer);
});

function startCooldown(seconds = 60) {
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

async function submit() {
  loading.value = true;
  error.value = '';
  success.value = '';
  Object.keys(errors).forEach(k => delete errors[k]);
  try {
    const { data } = await axios.post('/auth/forgot-password', { email: email.value });
    success.value = data.message || t('auth.reset_link_sent');
    startCooldown(60);
  } catch (err) {
    if (err.response?.status === 422) Object.assign(errors, err.response.data.errors || {});
    error.value = err.response?.data?.message || t('auth.generic_error');
  } finally {
    loading.value = false;
  }
}

async function resend() {
  resending.value = true;
  error.value = '';
  Object.keys(errors).forEach(k => delete errors[k]);
  try {
    const { data } = await axios.post('/auth/forgot-password', { email: email.value });
    success.value = data.message || t('auth.reset_link_sent');
    startCooldown(60);
  } catch (err) {
    if (err.response?.status === 422) Object.assign(errors, err.response.data.errors || {});
    error.value = err.response?.data?.message || t('auth.generic_error');
  } finally {
    resending.value = false;
  }
}

function changeEmail() {
  success.value = '';
  error.value = '';
  Object.keys(errors).forEach(k => delete errors[k]);
}
</script>

