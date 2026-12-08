import { reactive } from 'vue'

// État partagé du modal de confirmation mot de passe admin.
export const adminConfirmState = reactive({
  open: false,
  message: '',
  password: '',
  error: '',
  loading: false,
  _resolve: null,
})

// Ouvre le modal et retourne une Promise résolue avec le mot de passe ou null.
export function askAdminPassword(message = 'Confirmez votre mot de passe administrateur pour continuer.') {
  // Si un modal est déjà ouvert, refuser pour éviter les conflits.
  if (adminConfirmState.open) return Promise.resolve(null)

  adminConfirmState.message = message
  adminConfirmState.password = ''
  adminConfirmState.error = ''
  adminConfirmState.loading = false
  adminConfirmState.open = true

  return new Promise((resolve) => {
    adminConfirmState._resolve = resolve
  })
}

// Confirme la saisie et résout la Promise avec le mot de passe.
export function resolveAdminPassword() {
  const pwd = String(adminConfirmState.password || '')
  if (!pwd) {
    adminConfirmState.error = 'Le mot de passe est requis.'
    return
  }
  const resolve = adminConfirmState._resolve
  adminConfirmState.open = false
  adminConfirmState.password = ''
  adminConfirmState.error = ''
  adminConfirmState._resolve = null
  resolve?.(pwd)
}

// Annule la confirmation.
export function cancelAdminPassword() {
  const resolve = adminConfirmState._resolve
  adminConfirmState.open = false
  adminConfirmState.password = ''
  adminConfirmState.error = ''
  adminConfirmState._resolve = null
  resolve?.(null)
}

// Ajoute current_password au payload d'une action admin sensible.
export async function withAdminPassword(payload = {}, message) {
  const current_password = await askAdminPassword(message)
  if (!current_password) return null
  return { ...payload, current_password }
}