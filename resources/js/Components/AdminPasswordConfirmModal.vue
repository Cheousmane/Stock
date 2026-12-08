<template>
  <Teleport to="body">
    <Transition name="fade">
      <div
        v-if="adminConfirmState.open"
        class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        @click.self="cancelAdminPassword"
      >
        <div class="w-full max-w-md rounded-2xl bg-surface border border-border shadow-2xl p-6" role="dialog" aria-modal="true">
          <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V7.875a4.5 4.5 0 10-9 0V10.5m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
            </div>
            <div class="min-w-0">
              <h3 class="text-base font-extrabold text-text-primary">Confirmation administrateur</h3>
              <p class="text-sm text-text-secondary mt-1">{{ adminConfirmState.message }}</p>
            </div>
          </div>

          <form class="mt-5 space-y-4" @submit.prevent="resolveAdminPassword">
            <div>
              <label class="block text-xs font-bold uppercase tracking-wider text-text-tertiary mb-1.5">Mot de passe</label>
              <input
                ref="inputRef"
                v-model="adminConfirmState.password"
                :type="show ? 'text' : 'password'"
                autocomplete="current-password"
                class="w-full px-3 py-2.5 rounded-xl border border-border bg-surface text-sm text-text-primary focus:outline-none focus:ring-2 focus:ring-[var(--dash-accent)]/40 focus:border-[var(--dash-accent)]"
                placeholder="Votre mot de passe admin"
                @keydown.esc.prevent="cancelAdminPassword"
              />
              <button type="button" class="mt-2 text-xs font-semibold text-text-tertiary hover:text-text-primary" @click="show = !show">
                {{ show ? 'Masquer' : 'Afficher' }} le mot de passe
              </button>
              <p v-if="adminConfirmState.error" class="mt-2 text-xs font-semibold text-rose-600">{{ adminConfirmState.error }}</p>
            </div>

            <div class="flex items-center justify-end gap-2">
              <button type="button" class="px-4 py-2.5 rounded-xl border border-border text-sm font-semibold text-text-secondary hover:bg-surface-secondary" @click="cancelAdminPassword">
                Annuler
              </button>
              <button type="submit" class="px-4 py-2.5 rounded-xl bg-[var(--dash-accent)] text-white text-sm font-bold hover:brightness-110">
                Confirmer
              </button>
            </div>
          </form>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
// Modal global de confirmation mot de passe pour les actions admin sensibles.
import { nextTick, ref, watch } from 'vue'
import { adminConfirmState, cancelAdminPassword, resolveAdminPassword } from '@/utils/adminConfirm'

const show = ref(false)
const inputRef = ref(null)

watch(() => adminConfirmState.open, async (open) => {
  if (open) {
    show.value = false
    await nextTick()
    inputRef.value?.focus()
  }
})
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity .2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>