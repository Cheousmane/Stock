<template>
  <Teleport to="body">
    <Transition name="fade">
      <div v-if="open" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm" @click.self="$emit('close')">
        <div class="w-full max-w-lg rounded-2xl bg-surface border border-border shadow-2xl p-6 space-y-5">
          <div class="flex items-start justify-between gap-3">
            <div>
              <h3 class="text-lg font-extrabold text-text-primary">Sécurité 2FA (TOTP)</h3>
              <p class="text-sm text-text-secondary mt-1">Authenticator + codes de secours. L’OTP email reste disponible en fallback.</p>
            </div>
            <button class="text-text-tertiary hover:text-text-primary" @click="$emit('close')">✕</button>
          </div>

          <div class="rounded-xl border border-border bg-surface-secondary/40 p-4 text-sm">
            <p class="font-semibold text-text-primary">Statut : <span :class="hasTotp ? 'text-emerald-600' : 'text-amber-600'">{{ hasTotp ? 'TOTP activé' : 'TOTP non activé' }}</span></p>
          </div>

          <div v-if="error" class="text-sm font-semibold text-rose-600">{{ error }}</div>
          <div v-if="message" class="text-sm font-semibold text-emerald-600">{{ message }}</div>

          <!-- Setup -->
          <div v-if="!hasTotp" class="space-y-3">
            <button v-if="!setup" class="px-4 py-2.5 rounded-xl bg-[var(--dash-accent)] text-white text-sm font-bold hover:brightness-110" @click="startSetup" :disabled="loading">
              {{ loading ? 'Chargement...' : 'Configurer TOTP' }}
            </button>
            <div v-else class="space-y-3">
              <p class="text-sm text-text-secondary">Ajoutez ce secret dans Google Authenticator / Authy (saisie manuelle), puis entrez le code à 6 chiffres.</p>
              <div class="rounded-xl bg-surface-secondary border border-border p-3">
                <p class="text-[11px] uppercase font-bold text-text-tertiary">Secret</p>
                <p class="font-mono text-sm break-all text-text-primary">{{ setup.secret }}</p>
              </div>
              <div class="rounded-xl bg-surface-secondary border border-border p-3">
                <p class="text-[11px] uppercase font-bold text-text-tertiary">URI otpauth</p>
                <p class="font-mono text-xs break-all text-text-secondary">{{ setup.otpauth_url }}</p>
              </div>
              <input v-model="confirmCode" maxlength="6" inputmode="numeric" placeholder="Code 6 chiffres" class="w-full px-3 py-2.5 rounded-xl border border-border bg-surface text-sm" />
              <div class="flex gap-2">
                <button class="px-4 py-2.5 rounded-xl bg-[var(--dash-accent)] text-white text-sm font-bold hover:brightness-110" @click="confirmSetup" :disabled="loading">Confirmer</button>
                <button class="px-4 py-2.5 rounded-xl border border-border text-sm font-semibold" @click="setup=null;confirmCode=''">Annuler</button>
              </div>
            </div>
          </div>

          <!-- Enabled actions -->
          <div v-else class="space-y-3">
            <div class="flex flex-wrap gap-2">
              <button class="px-4 py-2.5 rounded-xl border border-border text-sm font-semibold" @click="regenCodes" :disabled="loading">Régénérer codes de secours</button>
              <button class="px-4 py-2.5 rounded-xl border border-rose-500/30 text-rose-600 text-sm font-semibold" @click="disableTotp" :disabled="loading">Désactiver TOTP</button>
            </div>
          </div>

          <div v-if="recoveryCodes.length" class="rounded-xl border border-amber-500/30 bg-amber-500/5 p-4">
            <p class="text-sm font-bold text-amber-700 mb-2">Codes de secours (à conserver en lieu sûr)</p>
            <div class="grid grid-cols-2 gap-2 font-mono text-sm text-text-primary">
              <span v-for="c in recoveryCodes" :key="c">{{ c }}</span>
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
// Modal de gestion TOTP/codes de secours pour super-admin.
import { ref, watch } from 'vue'
import axios from 'axios'
import { askAdminPassword } from '@/utils/adminConfirm'

const props = defineProps({ open: Boolean, user: Object })
const emit = defineEmits(['close', 'updated'])

const loading = ref(false)
const error = ref('')
const message = ref('')
const setup = ref(null)
const confirmCode = ref('')
const recoveryCodes = ref([])
const hasTotp = ref(false)

watch(() => props.open, (v) => {
  if (v) {
    error.value = ''; message.value = ''; setup.value = null; confirmCode.value = ''; recoveryCodes.value = []
    hasTotp.value = !!props.user?.has_totp
  }
})

async function startSetup() {
  loading.value = true; error.value = ''; message.value = ''
  try {
    const { data } = await axios.post('/auth/2fa/totp/setup')
    setup.value = data
  } catch (e) { error.value = e.response?.data?.message || 'Erreur lors de la configuration.' }
  finally { loading.value = false }
}

async function confirmSetup() {
  loading.value = true; error.value = ''; message.value = ''
  try {
    const { data } = await axios.post('/auth/2fa/totp/confirm', { code: confirmCode.value })
    recoveryCodes.value = data.recovery_codes || []
    hasTotp.value = true
    setup.value = null
    confirmCode.value = ''
    message.value = 'TOTP activé. Sauvegardez vos codes de secours.'
    emit('updated')
  } catch (e) { error.value = e.response?.data?.errors?.code?.[0] || e.response?.data?.message || 'Code invalide.' }
  finally { loading.value = false }
}

async function regenCodes() {
  const current_password = await askAdminPassword('Mot de passe requis pour régénérer les codes de secours.')
  if (!current_password) return
  loading.value = true; error.value = ''; message.value = ''
  try {
    const { data } = await axios.post('/auth/2fa/totp/recovery-codes', { current_password })
    recoveryCodes.value = data.recovery_codes || []
    message.value = 'Codes de secours régénérés.'
  } catch (e) { error.value = e.response?.data?.message || 'Erreur.' }
  finally { loading.value = false }
}

async function disableTotp() {
  const current_password = await askAdminPassword('Mot de passe requis pour désactiver le TOTP.')
  if (!current_password) return
  loading.value = true; error.value = ''; message.value = ''
  try {
    await axios.post('/auth/2fa/totp/disable', { current_password })
    hasTotp.value = false
    recoveryCodes.value = []
    message.value = 'TOTP désactivé. L’OTP email reste actif en fallback.'
    emit('updated')
  } catch (e) { error.value = e.response?.data?.message || 'Erreur.' }
  finally { loading.value = false }
}
</script>

<style scoped>
.fade-enter-active,.fade-leave-active{transition:opacity .2s ease}
.fade-enter-from,.fade-leave-to{opacity:0}
</style>