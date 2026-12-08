import { onMounted, onBeforeUnmount, nextTick } from 'vue'
import gsap from 'gsap'

/**
 * Timeline d'intro dashboard (GSAP) - joue une seule fois par session.
 * Respecte prefers-reduced-motion et expose replay/skip.
 */
export function useIntroTimeline(rootRef, options = {}) {
  let ctx
  const reduced = typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches
  const sessionKey = options.sessionKey || 'dashboard_intro_played'
  const duration = options.duration ?? 20.5

  function hasPlayed() {
    try { return sessionStorage.getItem(sessionKey) === '1' } catch { return false }
  }
  function markPlayed() {
    try { sessionStorage.setItem(sessionKey, '1') } catch {}
  }

  function buildTimeline() {
    if (!rootRef.value) return null
    const q = gsap.utils.selector(rootRef.value)
    const tl = gsap.timeline({
      defaults: { ease: 'cubic-bezier(.22,1,.36,1)' },
      onComplete: () => { markPlayed(); options.onComplete?.() },
    })

    const frame = q('[data-intro="frame"]')
    const scene = q('[data-intro="scene"]')
    const content = q('[data-intro="content"]')
    const sidebar = q('[data-intro="sidebar"]')
    const navItems = q('[data-intro="nav-item"]')
    const navActive = q('[data-intro="nav-active"]')
    const welcome = q('[data-intro="welcome"]')
    const kpis = q('[data-intro="kpi"]')
    const kpiValues = q('[data-intro="kpi-value"]')
    const sparklines = q('[data-intro="sparkline-path"]')
    const chartCard = q('[data-intro="chart"]')
    const chartAreas = q('[data-intro="chart-area"]')
    const chartLine = q('[data-intro="chart-line"]')
    const chartTip = q('[data-intro="chart-tip"]')
    const activity = q('[data-intro="activity"]')
    const activityItems = q('[data-intro="activity-item"]')
    const table = q('[data-intro="table"]')
    const tableRows = q('[data-intro="table-row"]')
    const tableCheck = q('[data-intro="table-check"]')

    // État initial
    gsap.set(frame, { autoAlpha: 1, scale: 1, x: 0, y: 0, transformOrigin: 'center center' })
    gsap.set(content, { autoAlpha: 1 })
    if (sidebar.length) gsap.set(sidebar, { autoAlpha: 1 })
    if (navItems.length) gsap.set(navItems, { autoAlpha: 0, x: -12 })
    if (navActive.length) gsap.set(navActive, { scaleX: 0, transformOrigin: 'left center' })
    if (welcome.length) gsap.set(welcome, { autoAlpha: 0, y: 16 })
    if (kpis.length) gsap.set(kpis, { autoAlpha: 0, y: 18, scale: 0.98 })
    if (chartCard.length) gsap.set(chartCard, { autoAlpha: 0, y: 20 })
    if (chartAreas.length) gsap.set(chartAreas, { clipPath: 'inset(0 100% 0 0)' })
    if (chartLine.length) gsap.set(chartLine, { autoAlpha: 0 })
    if (chartTip.length) gsap.set(chartTip, { autoAlpha: 0, scale: 0.8, y: 6 })
    if (activity.length) gsap.set(activity, { autoAlpha: 0, y: 16 })
    if (activityItems.length) gsap.set(activityItems, { autoAlpha: 0, x: 12 })
    if (table.length) gsap.set(table, { autoAlpha: 0, y: 16 })
    if (tableRows.length) gsap.set(tableRows, { autoAlpha: 0, y: 10 })
    if (tableCheck.length) gsap.set(tableCheck, { scale: 0, autoAlpha: 0 })

    // 0-1.5s: plan large
    tl.to({}, { duration: 1.5 })
    // 1.5-2.5s: zoom coin haut-gauche
    tl.to(content, { autoAlpha: 0.35, duration: 0.4 }, 1.5)
      .to(frame, { scale: 1.35, xPercent: 18, yPercent: 12, duration: 1, ease: 'power3.inOut' }, 1.5)
    // 2.5-6s: sidebar cascade
    tl.to(content, { autoAlpha: 1, duration: 0.3 }, 2.5)
    if (navItems.length) tl.to(navItems, { autoAlpha: 1, x: 0, stagger: 0.08, duration: 0.45 }, 2.6)
    if (navActive.length) tl.to(navActive, { scaleX: 1, duration: 0.35, ease: 'power2.out' }, 2.6 + navItems.length * 0.08)
    // 6-8s: travelling droite, welcome
    tl.to(frame, { scale: 1.18, xPercent: -8, yPercent: 8, duration: 1.2, ease: 'power2.inOut' }, 6)
    if (welcome.length) tl.to(welcome, { autoAlpha: 1, y: 0, stagger: 0.12, duration: 0.6 }, 6.2)
    // 8-11s: KPIs + compteurs + sparklines
    tl.to(frame, { scale: 1.08, xPercent: -4, yPercent: 5, duration: 1.2, ease: 'power2.inOut' }, 8)
    if (kpis.length) tl.to(kpis, { autoAlpha: 1, y: 0, scale: 1, stagger: 0.1, duration: 0.5 }, 8.1)
    kpiValues.forEach((el) => {
      const target = Number(el.dataset.value || 0)
      const fmt = el.dataset.format || 'number'
      const obj = { v: 0 }
      tl.to(obj, {
        v: target, duration: 1.4, ease: 'power2.out',
        onUpdate: () => { el.textContent = formatIntroValue(obj.v, fmt) }
      }, 8.3)
    })
    if (sparklines.length) {
      sparklines.forEach((p) => {
        const len = p.getTotalLength?.() || 120
        gsap.set(p, { strokeDasharray: len, strokeDashoffset: len })
        tl.to(p, { strokeDashoffset: 0, duration: 1, ease: 'power2.out' }, 8.5)
      })
    }
    // 11-14s: graphique
    tl.to(frame, { scale: 1.12, xPercent: -10, yPercent: 2, duration: 1.2, ease: 'power2.inOut' }, 11)
    if (chartCard.length) tl.to(chartCard, { autoAlpha: 1, y: 0, duration: 0.5 }, 11.1)
    if (chartAreas.length) tl.to(chartAreas, { clipPath: 'inset(0 0% 0 0)', duration: 1.2, stagger: 0.15, ease: 'power2.inOut' }, 11.3)
    if (chartLine.length) tl.to(chartLine, { autoAlpha: 1, duration: 0.4 }, 12.4)
    if (chartTip.length) tl.to(chartTip, { autoAlpha: 1, scale: 1, y: 0, duration: 0.45, ease: 'back.out(1.6)' }, 12.7)
    // 14-16.5s: activités
    tl.to(frame, { scale: 1.15, xPercent: -22, yPercent: 0, duration: 1.2, ease: 'power2.inOut' }, 14)
    if (activity.length) tl.to(activity, { autoAlpha: 1, y: 0, duration: 0.45 }, 14.2)
    if (activityItems.length) tl.to(activityItems, { autoAlpha: 1, x: 0, stagger: 0.15, duration: 0.4 }, 14.4)
    // 16.5-18s: table
    tl.to(frame, { scale: 1.1, xPercent: -12, yPercent: -8, duration: 1, ease: 'power2.inOut' }, 16.5)
    if (table.length) tl.to(table, { autoAlpha: 1, y: 0, duration: 0.4 }, 16.6)
    if (tableRows.length) tl.to(tableRows, { autoAlpha: 1, y: 0, stagger: 0.08, duration: 0.35 }, 16.8)
    if (tableCheck.length) tl.to(tableCheck, { scale: 1, autoAlpha: 1, duration: 0.3, ease: 'back.out(2)' }, 17.4)
    // 18-20.5s: dézoom
    tl.to(frame, { scale: 1, xPercent: 0, yPercent: 0, duration: 1.5, ease: 'power3.inOut' }, 18)
      .to(content, { autoAlpha: 1, duration: 0.4 }, 18)
      .to({}, { duration: 1 }) // maintien

    return tl
  }

  function formatIntroValue(v, fmt) {
    if (fmt === 'xof') return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF', maximumFractionDigits: 0 }).format(v)
    return new Intl.NumberFormat('fr-FR').format(Math.round(v))
  }

  function play(force = false) {
    if (reduced) { options.onComplete?.(); return }
    if (!force && hasPlayed()) { options.onComplete?.(); return }
    ctx?.revert()
    ctx = gsap.context(() => { buildTimeline()?.play(0) }, rootRef.value)
  }

  function skip() {
    ctx?.revert()
    if (rootRef.value) {
      const q = gsap.utils.selector(rootRef.value)
      gsap.set(q('[data-intro]'), { clearProps: 'all' })
      gsap.set(q('[data-intro="nav-item"],[data-intro="welcome"],[data-intro="kpi"],[data-intro="chart"],[data-intro="activity"],[data-intro="activity-item"],[data-intro="table"],[data-intro="table-row"]'), { autoAlpha: 1, x: 0, y: 0, scale: 1 })
      gsap.set(q('[data-intro="chart-area"]'), { clipPath: 'inset(0 0% 0 0)' })
      gsap.set(q('[data-intro="table-check"]'), { autoAlpha: 1, scale: 1 })
    }
    markPlayed()
    options.onComplete?.()
  }

  function replay() {
    try { sessionStorage.removeItem(sessionKey) } catch {}
    play(true)
  }

  if (options.autoPlay !== false) {
    onMounted(() => { nextTick(() => play(false)) })
  }
  onBeforeUnmount(() => { ctx?.revert() })

  return { play, skip, replay, reduced, hasPlayed }
}
