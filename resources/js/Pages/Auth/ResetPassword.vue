<template>
  <AuthLayout
    :eyebrow="$t('auth.badge_reset')"
    :description="$t('auth.choose_secure_password')"
    max-width="460"
  >
    <template #aside-title>{{ $t('auth.new_password') }}</template>

    <template #aside>
      <ul class="al-points" :aria-label="$t('auth.security_tips_aria')">
        <li><span class="al-point-dot" aria-hidden="true"></span><span>{{ $t('auth.security_tip_1') }}</span></li>
        <li><span class="al-point-dot" aria-hidden="true"></span><span>{{ $t('auth.security_tip_2') }}</span></li>
        <li><span class="al-point-dot" aria-hidden="true"></span><span>{{ $t('auth.security_tip_3') }}</span></li>
      </ul>
    </template>

    <div class="login-head">
      <h2 class="login-title">{{ $t('auth.reset_password') }}</h2>
      <p class="login-sub">{{ $t('auth.choose_new_password') }}</p>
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

    <div v-if="!hasValidLink" class="auth-form">
      <p class="link-missing">{{ $t('auth.reset_link_invalid') }}</p>
      <router-link :to="{ name: 'ForgotPassword' }" class="auth-submit-btn" style="text-decoration:none">
        <span class="btn-inner">{{ $t('auth.request_new_link') }}</span>
      </router-link>
    </div>

    <form v-else @submit.prevent="submit" class="auth-form">
      <div class="field-group">
        <TextInput
          id="reset-password"
          v-model="password"
          :label="$t('auth.new_password')"
          type="password"
          autocomplete="new-password"
          placeholder="••••••••"
          :required="true"
          :error="errors.password ? errors.password[0] : ''"
          :toggle-password="true"
          autofocus
        >
          <template #icon>
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="4" y="8" width="12" height="9" rx="2"/><path d="M7 8V6a3 3 0 016 0v2"/></svg>
          </template>
        </TextInput>
        <div class="pwd-strength" v-if="password">
          <div class="pwd-bars">
            <div v-for="n in 4" :key="n" class="pwd-bar" :class="pwdStrength >= n ? `pwd-lvl-${pwdStrength}` : ''"></div>
          </div>
          <span class="pwd-label" :class="`pwd-lvl-${pwdStrength}-txt`">{{ pwdLabels[pwdStrength - 1] || '' }}</span>
        </div>
        <ul v-if="password" class="pwd-rules" :aria-label="$t('auth.password_requirements_aria')">
          <li v-for="rule in pwdRules" :key="rule.key" :class="{ ok: rule.ok }">
            <svg v-if="rule.ok" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/></svg>
            <svg v-else viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><circle cx="10" cy="10" r="6" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
            <span>{{ rule.label }}</span>
          </li>
        </ul>
      </div>

      <TextInput
        id="reset-confirm"
        v-model="passwordConfirmation"
        :label="$t('auth.confirm_password')"
        type="password"
        autocomplete="new-password"
        placeholder="••••••••"
        :required="true"
        :error="errors.password_confirmation ? errors.password_confirmation[0] : (passwordConfirmation && password !== passwordConfirmation ? $t('auth.passwords_mismatch') : '')"
      >
        <template #icon>
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="4" y="8" width="12" height="9" rx="2"/><path d="M7 8V6a3 3 0 016 0v2"/></svg>
        </template>
      </TextInput>

      <div class="login-submit">
        <PrimaryButton type="submit" :loading="loading" :loading-text="$t('auth.resetting_password')">
          {{ $t('auth.reset_password') }}
        </PrimaryButton>
      </div>
    </form>

    <p class="auth-switch-text">
      <router-link :to="{ name: 'Login' }" class="auth-link-muted">
        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17 10a.75.75 0 01-.75.75H5.612l4.158 3.96a.75.75 0 11-1.04 1.08l-5.5-5.25a.75.75 0 010-1.08l5.5-5.25a.75.75 0 111.04 1.08L5.612 9.25H16.25A.75.75 0 0117 10z" clip-rule="evenodd"/></svg>
        {{ $t('auth.back_to_login') }}
      </router-link>
    </p>
  </AuthLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import axios from 'axios';
import AuthLayout from '../../Components/AuthLayout.vue';
import TextInput from '../../Components/TextInput.vue';
import PrimaryButton from '../../Components/PrimaryButton.vue';

// Récupération du token et email depuis l'URL (query params)
const route = useRoute();
const router = useRouter();
const { t } = useI18n();

// État du formulaire
const password = ref('');
const passwordConfirmation = ref('');
const loading = ref(false);
const error = ref('');
const success = ref('');
const errors = reactive({});
const hasValidLink = computed(() => !!(route.query.email && route.query.token));

const pwdStrength = computed(() => {
  const p = password.value;
  if (!p) return 0;
  let s = 0;
  if (p.length >= 8) s++;
  if (/[A-Z]/.test(p) && /[a-z]/.test(p)) s++;
  if (/[0-9]/.test(p)) s++;
  if (/[^A-Za-z0-9]/.test(p)) s++;
  return Math.max(1, s);
});
const pwdLabels = computed(() => ['very_weak', 'weak', 'medium', 'strong'].map(key => t(`auth.password_strength.${key}`)));
const pwdRules = computed(() => {
  const p = password.value || '';
  return [
    { key: 'len', label: t('auth.pwd_rule_len'), ok: p.length >= 8 },
    { key: 'case', label: t('auth.pwd_rule_case'), ok: /[A-Z]/.test(p) && /[a-z]/.test(p) },
    { key: 'num', label: t('auth.pwd_rule_num'), ok: /[0-9]/.test(p) },
    { key: 'sym', label: t('auth.pwd_rule_sym'), ok: /[^A-Za-z0-9]/.test(p) },
  ];
});

// Envoie le nouveau mot de passe au backend avec le token
async function submit() {
  // Validation côté client : vérifie que les deux mots de passe correspondent
  if (password.value !== passwordConfirmation.value) {
    error.value = t('auth.passwords_mismatch');
    return;
  }
  const invalidRule = pwdRules.value.find((r) => !r.ok);
  if (invalidRule) {
    error.value = t('auth.password_requirements_error');
    return;
  }

  loading.value = true;
  error.value = '';
  success.value = '';
  Object.keys(errors).forEach(k => delete errors[k]);
  try {
    const { data } = await axios.post('/auth/reset-password', {
      email: route.query.email,
      token: route.query.token,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    });
    success.value = data.message;
    // Redirige vers la page de connexion après 2 secondes
    setTimeout(() => router.push({ name: 'Login' }), 2000);
  } catch (err) {
    if (err.response?.status === 422) Object.assign(errors, err.response.data.errors || {});
    error.value = err.response?.data?.message || t('auth.generic_error');
  } finally {
    loading.value = false;
  }
}
</script>

