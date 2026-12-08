import { watch, nextTick, onBeforeUnmount } from 'vue'

// Gestion basique du focus des modals : focus initial + restauration au close.
export function useModalFocus(openRef, containerRef) {
  let previous = null

  watch(openRef, async (open) => {
    if (open) {
      previous = document.activeElement instanceof HTMLElement ? document.activeElement : null
      await nextTick()
      const el = containerRef.value
      if (!el) return
      const focusable = el.querySelector('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')
      ;(focusable || el).focus?.()
    } else if (previous) {
      previous.focus?.()
      previous = null
    }
  })

  onBeforeUnmount(() => { if (previous) previous.focus?.() })
}
