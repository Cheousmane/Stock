<template>
  <AdminLayout>
    <template #header>
      <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div data-intro="welcome">
          <p class="text-sm font-medium text-[var(--dash-muted)]">Bonjour, {{ userName }}</p>
          <h1 class="mt-1 text-2xl sm:text-3xl font-semibold tracking-tight text-[var(--dash-ink)]">Tableau de bord</h1>
          <p class="mt-1 text-sm text-[var(--dash-muted)]">Vue d'ensemble de votre activité</p>
        </div>
        <div class="flex flex-wrap items-center gap-2" data-intro="welcome">
          <div class="inline-flex items-center p-1 rounded-2xl bg-white/40 dark:bg-white/5 border border-white/50 dark:border-white/10 backdrop-blur-sm">
            <button v-for="p in periods" :key="p.value" @click="changePeriod(p.value)"
              :class="['px-3 py-1.5 text-xs font-semibold rounded-xl transition-[background-color,color,box-shadow] duration-150',
                period === p.value ? 'bg-white/80 dark:bg-slate-700/80 text-[var(--dash-ink)] shadow-sm' : 'text-[var(--dash-muted)] hover:text-[var(--dash-ink)]']">
              {{ p.label }}
            </button>
          </div>
          <button @click="exportReport" class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-semibold rounded-xl bg-white/50 dark:bg-white/5 border border-white/50 dark:border-white/10 text-[var(--dash-ink)] hover:bg-white/70 transition-colors">
            <ArrowDownTrayIcon class="w-4 h-4" /> Exporter
          </button>
          <button @click="replayIntro" class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-semibold rounded-xl text-[var(--dash-muted)] hover:text-[var(--dash-ink)] hover:bg-white/40 transition-colors" title="Rejouer l'intro">
            <PlayIcon class="w-4 h-4" />
          </button>
        </div>
      </div>
    </template>

    <div ref="dashRoot" class="relative">
      <div v-if="introPlaying" class="fixed bottom-5 right-5 z-[80]">
        <button @click="skipIntro" class="px-4 py-2 text-xs font-semibold rounded-full bg-slate-900/85 text-white backdrop-blur shadow-lg hover:bg-slate-900 transition-colors">Passer l'intro</button>
      </div>

      <div data-intro="frame" class="dash-mesh rounded-[28px] p-3 sm:p-5 lg:p-6 border border-white/30 dark:border-white/5">
        <div data-intro="scene">
          <div data-intro="content" class="space-y-5">

            <div v-if="loadError" class="rounded-2xl border border-red-200 bg-red-50/80 px-4 py-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300">
              {{ loadError }}
            </div>

            <!-- KPIs -->
            <section>
              <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold text-[var(--dash-ink)]">Indicateurs clés</h2>
                <span class="text-xs text-[var(--dash-muted)]">Période: {{ periodLabel }}</span>
              </div>
              <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div v-for="i in 4" :key="i" class="dash-glass p-5 h-[150px] animate-pulse" />
              </div>
              <div v-else class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <KpiCard
                  label="Valeur du stock"
                  :value="stockValue"
                  :display="formatXOF(stockValue)"
                  format="xof"
                  :delta="null"
                  :sparkline="sparklines.revenue || []"
                  :icon="CubeIcon"
                  color="#4A6FD4"
                />
                <KpiCard
                  label="Chiffre d'affaires"
                  :value="data.total_revenue_xof || 0"
                  :display="formatXOF(data.total_revenue_xof || 0)"
                  format="xof"
                  :delta="deltas.revenue"
                  :sparkline="sparklines.revenue || []"
                  :icon="CurrencyDollarIcon"
                  color="#22a06b"
                />
                <KpiCard
                  label="Factures impayées"
                  :value="data.outstanding || 0"
                  :display="formatXOF(data.outstanding || 0)"
                  format="xof"
                  :delta="deltas.outstanding"
                  :sparkline="sparklines.outstanding || []"
                  :icon="DocumentTextIcon"
                  color="#F4A9B8"
                />
                <KpiCard
                  label="Produits en rupture"
                  :value="data.stock_health?.out_of_stock_count || 0"
                  :display="String(data.stock_health?.out_of_stock_count || 0)"
                  format="number"
                  :delta="null"
                  :sparkline="sparklines.invoices || []"
                  :icon="ExclamationTriangleIcon"
                  color="#f59e0b"
                />
              </div>
            </section>

            <!-- Chart + Activities -->
            <section class="grid grid-cols-1 xl:grid-cols-3 gap-4">
              <ChartCard
                class="xl:col-span-2"
                title="Ventes vs Achats"
                subtitle="Évolution sur 12 mois"
                :legends="[{label:'Ventes', color:'#4A6FD4'}, {label:'Achats/Dépenses', color:'#F4A9B8'}]"
              >
                <div class="relative">
                  <RevenueChart :chart="data.chart || []" :data="data.revenue_by_month || []" />
                  <div v-if="chartTip" data-intro="chart-tip" class="absolute top-4 right-4 px-3 py-2 rounded-xl bg-slate-900/85 text-white text-xs shadow-lg backdrop-blur">
                    <span class="font-semibold">{{ chartTip.label }}</span>: {{ formatXOF(chartTip.value) }}
                  </div>
                </div>
              </ChartCard>

              <ActivityPanel
                title="Dernières activités"
                :tabs="activityTabs"
                v-model="activityTab"
                :items="filteredActivities"
                search-placeholder="Rechercher..."
              />
            </section>

            <!-- Recent invoices -->
            <section class="dash-glass p-5 sm:p-6" data-intro="table">
              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div>
                  <h3 class="text-[15px] font-semibold text-[var(--dash-ink)]">Factures récentes</h3>
                  <p class="text-xs text-[var(--dash-muted)] mt-0.5">Dernières factures émises</p>
                </div>
                <router-link to="/invoices" class="text-xs font-semibold text-[var(--dash-accent)] hover:underline">Voir tout →</router-link>
              </div>
              <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                  <thead>
                    <tr class="text-left text-[11px] uppercase tracking-[0.08em] text-[var(--dash-muted)] border-b border-white/30 dark:border-white/10">
                      <th class="py-2.5 pr-3 w-10">
                        <span class="inline-flex w-4 h-4 rounded border border-[var(--dash-muted)]/40" data-intro="table-check"></span>
                      </th>
                      <th class="py-2.5 pr-3">N°</th>
                      <th class="py-2.5 pr-3">Client</th>
                      <th class="py-2.5 pr-3">Statut</th>
                      <th class="py-2.5 pr-3">Émission</th>
                      <th class="py-2.5 pr-3">Échéance</th>
                      <th class="py-2.5 text-right">Montant</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="inv in recentInvoices" :key="inv.id" data-intro="table-row"
                      class="border-b border-white/20 dark:border-white/5 hover:bg-white/30 dark:hover:bg-white/5 transition-colors cursor-pointer"
                      @click="router.push('/invoices/' + inv.id)">
                      <td class="py-3 pr-3"><span class="inline-flex w-4 h-4 rounded border border-[var(--dash-muted)]/30"></span></td>
                      <td class="py-3 pr-3 font-medium text-[var(--dash-ink)]">{{ inv.number }}</td>
                      <td class="py-3 pr-3 text-[var(--dash-muted)]">{{ inv.customer?.name || '—' }}</td>
                      <td class="py-3 pr-3"><StatusBadge :status="inv.status" :label="statusLabel(inv.status)" /></td>
                      <td class="py-3 pr-3 text-[var(--dash-muted)]">{{ formatDate(inv.issue_date) }}</td>
                      <td class="py-3 pr-3 text-[var(--dash-muted)]">{{ formatDate(inv.due_date) }}</td>
                      <td class="py-3 text-right font-semibold text-[var(--dash-ink)] dash-kpi-value">{{ formatXOF(inv.total_xof) }}</td>
                    </tr>
                    <tr v-if="!recentInvoices.length && !loading">
                      <td colspan="7" class="py-10 text-center text-sm text-[var(--dash-muted)]">Aucune facture récente</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </section>

          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import {
  CurrencyDollarIcon, DocumentTextIcon, CubeIcon, ExclamationTriangleIcon,
  ArrowDownTrayIcon, PlayIcon,
} from '@heroicons/vue/24/outline'
import AdminLayout from '../Components/AdminLayout.vue'
import RevenueChart from '../Components/RevenueChart.vue'
import KpiCard from '../Components/ui/KpiCard.vue'
import ChartCard from '../Components/ui/ChartCard.vue'
import ActivityPanel from '../Components/ui/ActivityPanel.vue'
import StatusBadge from '../Components/ui/StatusBadge.vue'
import { useIntroTimeline } from '../composables/useIntroTimeline'

const router = useRouter()
const dashRoot = ref(null)
const loading = ref(true)
const introPlaying = ref(false)
const period = ref('30d')
const activityTab = ref('today')
const data = ref({})
const recentInvoices = ref([])
const userName = ref('')
const loadError = ref('')

const periods = [
  { value: '30d', label: '30 jours' },
  { value: '90d', label: '90 jours' },
  { value: '12m', label: '12 mois' },
]
const periodLabel = computed(() => periods.find(p => p.value === period.value)?.label || '')

const deltas = computed(() => data.value.deltas || {})
const sparklines = computed(() => data.value.sparklines || {})
const stockValue = computed(() => data.value.stock_health?.total_stock_value_xof || 0)

const activityTabs = [
  { value: 'today', label: "Aujourd'hui" },
  { value: 'yesterday', label: 'Hier' },
  { value: 'week', label: 'Cette semaine' },
]

const filteredActivities = computed(() => {
  const items = data.value.activities || []
  const now = new Date()
  const today = now.toISOString().slice(0, 10)
  const y = new Date(now); y.setDate(y.getDate() - 1)
  const yesterday = y.toISOString().slice(0, 10)
  const weekAgo = new Date(now); weekAgo.setDate(weekAgo.getDate() - 7)
  return items.filter(i => {
    const d = i.date
    if (!d) return activityTab.value === 'week'
    if (activityTab.value === 'today') return d === today
    if (activityTab.value === 'yesterday') return d === yesterday
    return d >= weekAgo.toISOString().slice(0, 10)
  })
})

const chartTip = computed(() => {
  const c = data.value.chart || []
  if (!c.length) return null
  const mid = c[Math.floor(c.length / 2)]
  return mid ? { label: mid.month, value: mid.sales } : null
})

function formatXOF(v) {
  return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF', maximumFractionDigits: 0 }).format(v || 0)
}
function formatDate(d) {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('fr-FR')
}
function statusLabel(s) {
  const map = { paid: 'Payée', sent: 'Envoyée', overdue: 'En retard', draft: 'Brouillon', cancelled: 'Annulée', pending: 'En attente' }
  return map[s] || s || '—'
}

async function fetchStats() {
  loading.value = true
  loadError.value = ''
  try {
    const { data: res } = await axios.get('/dashboard', { params: { period: period.value } })
    data.value = res || {}
    recentInvoices.value = res?.recent_invoices || []
  } catch (e) {
    console.error('Dashboard load failed', e)
    loadError.value = e?.response?.data?.message || 'Impossible de charger les données du tableau de bord.'
  } finally {
    loading.value = false
  }
}

function changePeriod(p) {
  if (period.value === p) return
  period.value = p
  fetchStats()
}

function exportReport() {
  const rows = [['N°','Client','Statut','Émission','Échéance','Montant (XOF)']]
  recentInvoices.value.forEach(i => rows.push([i.number, i.customer?.name||'', statusLabel(i.status), i.issue_date||'', i.due_date||'', i.total_xof]))
  const csv = rows.map(r => r.map(x => `"${String(x).replace(/"/g,'""')}"`).join(';')).join('\n')
  const blob = new Blob(['\ufeff'+csv], { type: 'text/csv;charset=utf-8;' })
  const a = document.createElement('a')
  a.href = URL.createObjectURL(blob)
  a.download = `rapport-dashboard-${period.value}.csv`
  a.click()
  URL.revokeObjectURL(a.href)
}

const { play: playIntro, skip: skipIntro, replay: replayIntro, reduced } = useIntroTimeline(dashRoot, {
  sessionKey: 'dashboard_intro_v2',
  autoPlay: false,
  onComplete: () => { introPlaying.value = false },
})

function startIntroState() {
  try {
    const played = sessionStorage.getItem('dashboard_intro_v2') === '1'
    introPlaying.value = !played && !reduced
  } catch { introPlaying.value = !reduced }
}

let pollTimer
let introLaunched = false
onMounted(async () => {
  try { userName.value = JSON.parse(localStorage.getItem('user') || '{}')?.name || '' } catch {}
  startIntroState()
  await fetchStats()
  // Lance l'intro après chargement des données pour que les éléments KPI soient présents
  if (!introLaunched) {
    introLaunched = true
    await nextTick()
    playIntro(false)
  }
  pollTimer = setInterval(() => fetchStats(), 60000)
})
onBeforeUnmount(() => { if (pollTimer) clearInterval(pollTimer) })
</script>