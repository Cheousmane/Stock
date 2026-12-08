import { watch } from 'vue'

// Persiste et restaure les filtres d'une liste dans localStorage.
export function usePersistedFilters(storageKey, refs) {
  const key = `filters:${storageKey}`

  // Restaure les filtres sauvegardés (si présents).
  function restore() {
    try {
      const raw = localStorage.getItem(key)
      if (!raw) return
      const saved = JSON.parse(raw)
      Object.entries(refs).forEach(([name, r]) => {
        if (saved[name] !== undefined && r && 'value' in r) r.value = saved[name]
      })
    } catch {
      // Ignore un état local corrompu.
    }
  }

  // Sauvegarde automatiquement à chaque changement.
  function persist() {
    watch(Object.values(refs), () => {
      try {
        const payload = {}
        Object.entries(refs).forEach(([name, r]) => { payload[name] = r?.value })
        localStorage.setItem(key, JSON.stringify(payload))
      } catch {
        // Ignore les erreurs de quota/storage.
      }
    }, { deep: true })
  }

  return { restore, persist }
}