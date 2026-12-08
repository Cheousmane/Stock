<template>
  <SuperAdminLayout>
    <div class="admin-page">
      <div v-if="error" class="admin-card p-4 border-border bg-surface-secondary/50 flex flex-col sm:flex-row sm:items-center gap-3">
        <p class="text-sm text-text-secondary flex-1">{{ error }}</p>
        <button @click="reload" class="admin-btn admin-btn-secondary">Réessayer</button>
      </div>
      <!-- Hero -->
      <div class="admin-hero">
        <div class="relative flex flex-col xl:flex-row xl:items-start gap-6">
          <div class="flex-1 min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-white/65">{{ $t('admin.super_admin') }}</p>
            <h2 class="mt-2 text-2xl sm:text-[28px] font-semibold tracking-tight">{{ $t('adminPages.dashboard.greeting') }}</h2>
            <p class="mt-1.5 text-sm text-white/75 max-w-2xl">{{ $t('adminPages.dashboard.subtitle', { companies: stats.total_companies, users: stats.total_users }) }}</p>
            <div class="mt-5 flex flex-wrap items-center gap-2">
              <router-link to="/admin/companies" @click="trackNavigationClick('/admin/companies', 'hero_companies')" class="inline-flex items-center justify-center gap-2 h-9 px-4 text-[13px] font-medium rounded-lg bg-white text-[var(--dash-accent)] hover:bg-white/90 transition-colors">{{ $t('adminPages.dashboard.view_companies') }}</router-link>
              <router-link to="/admin/subscriptions" @click="trackNavigationClick('/admin/subscriptions', 'hero_subscriptions')" class="inline-flex items-center justify-center gap-2 h-9 px-4 text-[13px] font-medium rounded-lg text-white/90 hover:bg-white/10 transition-colors">{{ $t('admin.subscriptions') }}</router-link>
              <button @click="reload" class="inline-flex items-center justify-center gap-2 h-9 px-3 text-[13px] font-medium rounded-lg text-white/70 hover:text-white hover:bg-white/10 transition-colors" :disabled="loading">
                <svg class="w-4 h-4" :class="{ 'animate-spin': loading }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992V4.356m-4.992 4.992l2.121-2.121a9 9 0 11-3.464 8.193" /></svg>
                {{ $t('adminPages.dashboard.refresh') }}
              </button>
            </div>
          </div>
          <div class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-2 gap-2 xl:w-[320px] shrink-0">
            <div v-for="m in heroMetrics" :key="m.label" class="rounded-lg bg-white/[0.08] border border-white/10 px-3.5 py-3">
              <p class="text-[11px] font-medium uppercase tracking-[0.06em] text-white/75">{{ m.label }}</p>
              <p class="mt-1 text-lg font-semibold tabular-nums tracking-tight">{{ m.value }}</p>
            </div>
          </div>
        </div>
        <div class="relative mt-5 pt-4 border-t border-white/10 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-white/80">
          <span class="inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400" />{{ $t('adminPages.dashboard.system_operational') }}</span>
          <span>{{ $t('adminPages.dashboard.login_24h', { total: stats.recent_logins, failed: stats.failed_logins }) }}</span>
          <span class="ml-auto tabular-nums">{{ todayLabel }}</span>
        </div>
      </div>

      <!-- KPIs -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
        <div v-for="card in statCards" :key="card.label" class="admin-kpi">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <p class="admin-kpi-label">{{ card.label }}</p>
              <p class="admin-kpi-value" :class="card.color">{{ card.value }}</p>
              <p class="text-xs text-text-tertiary mt-1.5 truncate">{{ card.sublabel }}</p>
            </div>
            <div class="flex flex-col items-end gap-2 shrink-0">
              <span class="flex items-center justify-center w-9 h-9 rounded-lg" :class="card.iconBg">
                <component :is="card.icon" class="w-[18px] h-[18px]" />
              </span>
              <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium border" :class="card.trendTone">{{ card.trend }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Graphiques -->
      <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <section class="xl:col-span-2 admin-card p-5 sm:p-6">
          <div class="flex items-start justify-between gap-3 mb-5">
            <div>
              <h3 class="admin-section-title">{{ $t('adminPages.dashboard.registrations_30d') }}</h3>
              <p class="admin-section-sub">{{ $t('adminPages.dashboard.new_companies_daily') }}</p>
            </div>
            <span class="admin-pill admin-pill-accent">30 jours</span>
          </div>
          <div class="h-64 sm:h-72">
            <Line v-if="chartDataRegistrations" :data="chartDataRegistrations" :options="chartOptionsRegistrations" />
            <div v-else class="h-full rounded-2xl bg-surface-secondary/50 animate-pulse" />
          </div>
        </section>

        <section class="admin-card p-5 sm:p-6">
          <div class="flex items-start justify-between gap-3 mb-5">
            <div>
              <h3 class="admin-section-title">{{ $t('adminPages.dashboard.logins_7d') }}</h3>
              <p class="admin-section-sub">{{ $t('adminPages.dashboard.success_failures') }}</p>
            </div>
            <span class="admin-pill" :class="stats.failed_logins > 0 ? 'admin-pill-danger' : 'admin-pill-success'">{{ stats.failed_logins > 0 ? stats.failed_logins + ' échecs' : 'OK' }}</span>
          </div>
          <div class="h-64 sm:h-72">
            <Bar v-if="chartDataLogins" :data="chartDataLogins" :options="chartOptionsLogins" />
            <div v-else class="h-full rounded-2xl bg-surface-secondary/50 animate-pulse" />
          </div>
          <div class="mt-4 flex items-center gap-4 text-[11px] font-bold text-text-tertiary">
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[var(--dash-accent)]/75" />{{ $t('adminPages.logins.success') }}</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-slate-400/60" />{{ $t('adminPages.logins.failures') }}</span>
          </div>
        </section>
      </div>

      <!-- Alertes + Répartition plans -->
      <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <section class="admin-card p-5 sm:p-6">
          <div class="flex items-start justify-between gap-3 mb-4">
            <div>
              <h3 class="admin-section-title">{{ $t('adminPages.dashboard.attention_required') }}</h3>
              <p class="admin-section-sub">{{ $t('adminPages.dashboard.critical_points') }}</p>
            </div>
            <span class="admin-pill" :class="alerts.length ? 'admin-pill-warning' : 'admin-pill-success'">{{ alerts.length || '0' }}</span>
          </div>
          <div v-if="loading" class="space-y-3"><div v-for="i in 3" :key="i" class="admin-skeleton h-16 rounded-2xl" /></div>
          <div v-else-if="alerts.length" class="space-y-2.5">
            <router-link v-for="alert in alerts" :key="alert.title + alert.link" :to="alert.link" @click="trackAlertClick(alert.title, alert.severity)" class="flex items-center gap-3 p-3 rounded-xl border transition-colors" :class="alertTone(alert.severity).card">
              <span class="flex items-center justify-center w-9 h-9 rounded-lg shrink-0" :class="alertTone(alert.severity).icon"><component :is="alertTone(alert.severity).iconCmp" class="w-[18px] h-[18px]" /></span>
              <div class="min-w-0 flex-1">
                <p class="text-[13px] font-medium text-text-primary leading-snug">{{ alert.title }}</p>
                <p class="text-xs text-text-tertiary mt-0.5 line-clamp-1">{{ alert.description }}</p>
              </div>
              <span class="hidden sm:inline-flex text-xs font-medium shrink-0" :class="alertTone(alert.severity).pill">{{ $t('adminPages.dashboard.see') }} →</span>
            </router-link>
          </div>
          <div v-else class="admin-empty !py-10">
            <div class="admin-empty-icon !bg-emerald-500/10 !text-emerald-500 !border-emerald-500/15"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg></div>
            <p class="text-sm font-bold text-text-primary">{{ $t('adminPages.dashboard.all_clear') }}</p>
            <p class="text-xs text-text-tertiary mt-1">{{ $t('adminPages.dashboard.no_alerts') }}</p>
          </div>
        </section>

        <section class="admin-card p-5 sm:p-6">
          <div class="flex items-start justify-between gap-3 mb-4">
            <div>
              <h3 class="admin-section-title">{{ $t('adminPages.dashboard.plan_distribution') }}</h3>
              <p class="admin-section-sub">{{ $t('adminPages.dashboard.companies_per_plan') }}</p>
            </div>
            <span class="admin-pill admin-pill-neutral">{{ planDistribution.length }} plans</span>
          </div>
          <div v-if="loading" class="space-y-3"><div v-for="i in 4" :key="i" class="admin-skeleton h-12 rounded-2xl" /></div>
          <div v-else class="space-y-4">
            <div v-for="plan in planDistribution" :key="plan.id">
              <div class="flex items-center justify-between gap-3 mb-1.5">
                <div class="flex items-center gap-2 min-w-0">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium border shrink-0" :class="planBadgeClass(plan.slug)">{{ plan.name }}</span>
                  <span class="text-xs text-text-tertiary truncate">{{ plan.slug === 'free' ? t('adminPages.dashboard.free') : formatXof(plan.price_xof) + '/' + t('adminPages.dashboard.month') }}</span>
                </div>
                <span class="text-sm font-semibold tabular-nums text-text-primary">{{ plan.companies_count }}</span>
              </div>
              <div class="h-2 rounded-full bg-surface-tertiary/80 overflow-hidden">
                <div class="h-full rounded-full transition-all duration-700" :class="planBarClass(plan.slug)" :style="{ width: planPct(plan.companies_count) + '%' }" />
              </div>
            </div>
            <div v-if="stats.companies_without_plan > 0" class="pt-3 border-t border-border/60">
              <div class="flex items-center justify-between gap-3 mb-1.5">
                <div class="flex items-center gap-2 min-w-0">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium border bg-[var(--dash-accent)]/[0.07] text-[var(--dash-accent)] border-[var(--dash-accent)]/15 shrink-0">{{ $t('adminPages.dashboard.no_plan') }}</span>
                  <span class="text-xs text-text-tertiary truncate">{{ $t('adminPages.dashboard.action_required') }}</span>
                </div>
                <span class="text-sm font-semibold tabular-nums text-text-primary">{{ stats.companies_without_plan }}</span>
              </div>
              <div class="h-2 rounded-full bg-surface-tertiary/80 overflow-hidden"><div class="h-full rounded-full bg-[var(--dash-accent)]/50 transition-all duration-700" :style="{ width: planPct(stats.companies_without_plan) + '%' }" /></div>
              <div v-if="companiesWithoutPlanList.length" class="mt-3 flex flex-wrap gap-1.5">
                <router-link v-for="c in companiesWithoutPlanList" :key="c.id" :to="`/admin/companies?search=${encodeURIComponent(c.name)}`" @click="trackNavigationClick('/admin/companies', 'no_plan_company')" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[var(--dash-accent)]/[0.06] border border-[var(--dash-accent)]/15 text-[11px] font-medium text-[var(--dash-accent)] hover:bg-[var(--dash-accent)]/10 transition max-w-full">
                  <span class="w-1.5 h-1.5 rounded-full bg-[var(--dash-accent)] shrink-0" /><span class="truncate">{{ c.name }}</span>
                </router-link>
              </div>
            </div>
          </div>
        </section>
      </div>

      <!-- Activité + Top entreprises -->
      <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <section class="admin-card p-5 sm:p-6">
          <div class="flex items-center justify-between gap-3 mb-4">
            <div>
              <h3 class="admin-section-title">{{ $t('adminPages.dashboard.recent_activity') }}</h3>
              <p class="admin-section-sub">{{ $t('adminPages.dashboard.latest_logins') }}</p>
            </div>
            <router-link to="/admin/login-logs" @click="trackNavigationClick('/admin/login-logs', 'recent_activity_view_all')" class="text-xs font-medium text-[var(--dash-accent)] hover:text-[var(--dash-accent)]/80 transition-colors">{{ $t('adminPages.dashboard.view_all') }}</router-link>
          </div>
          <div v-if="loading" class="space-y-3"><div v-for="i in 5" :key="i" class="flex items-center gap-3"><div class="admin-skeleton w-10 h-10 rounded-xl" /><div class="flex-1 space-y-2"><div class="admin-skeleton h-3 w-2/3" /><div class="admin-skeleton h-2.5 w-1/2" /></div></div></div>
          <div v-else class="space-y-1">
            <div v-for="log in logins.slice(0, 8)" :key="log.id" class="flex items-center gap-3 p-2.5 -mx-2.5 rounded-lg hover:bg-surface-secondary/50 transition-colors">
              <span class="flex items-center justify-center w-9 h-9 rounded-lg text-xs font-semibold shrink-0" :class="log.success ? 'bg-[var(--dash-accent)]/[0.07] text-[var(--dash-accent)]' : 'bg-surface-tertiary text-text-secondary'">{{ (log.email || '?').charAt(0).toUpperCase() }}</span>
              <div class="min-w-0 flex-1">
                <p class="text-[13px] font-medium text-text-primary truncate">{{ log.email }}</p>
                <p class="text-xs text-text-tertiary truncate">{{ log.company?.name || $t('adminPages.dashboard.unknown_company') }} · {{ log.ip_address || '—' }}</p>
              </div>
              <div class="text-right shrink-0">
                <span class="inline-flex items-center gap-1.5 text-xs font-medium" :class="log.success ? 'text-[var(--dash-accent)]' : 'text-text-tertiary'"><span class="w-1.5 h-1.5 rounded-full" :class="log.success ? 'bg-[var(--dash-accent)]' : 'bg-slate-400'" />{{ log.success ? 'OK' : t('adminPages.dashboard.fail') }}</span>
                <p class="text-[11px] text-text-tertiary tabular-nums mt-0.5">{{ timeAgo(log.created_at) }}</p>
              </div>
            </div>
            <p v-if="logins.length === 0" class="py-8 text-center text-sm font-semibold text-text-tertiary">{{ $t('adminPages.dashboard.no_recent_activity') }}</p>
          </div>
        </section>

        <section class="admin-card p-5 sm:p-6">
          <div class="flex items-center justify-between gap-3 mb-4">
            <div>
              <h3 class="admin-section-title">{{ $t('adminPages.dashboard.top_companies') }}</h3>
              <p class="admin-section-sub">{{ $t('adminPages.dashboard.by_invoiced_volume') }}</p>
            </div>
            <span class="admin-pill admin-pill-accent">Top {{ topCompanies.length || 0 }}</span>
          </div>
          <div v-if="loading" class="space-y-3"><div v-for="i in 5" :key="i" class="admin-skeleton h-14 rounded-2xl" /></div>
          <div v-else class="space-y-3">
            <div v-for="(c, i) in topCompanies" :key="c.id" class="flex items-center gap-3">
              <span class="flex items-center justify-center w-8 h-8 rounded-lg text-xs font-semibold shrink-0 bg-[var(--dash-accent)]/[0.07] text-[var(--dash-accent)]">{{ i + 1 }}</span>
              <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-2">
                  <p class="text-[13px] font-medium text-text-primary truncate">{{ c.name }}</p>
                  <span class="text-[13px] font-semibold tabular-nums text-text-primary shrink-0">{{ formatXof(c.volume) }}</span>
                </div>
                <p class="text-xs text-text-tertiary mt-0.5 tabular-nums">{{ c.invoices_count }} facture(s)</p>
                <div class="mt-1.5 h-1 rounded-full bg-surface-tertiary overflow-hidden">
                  <div class="h-full rounded-full bg-[var(--dash-accent)]/70 transition-all duration-500" :style="{ width: `${volumePct(c.volume)}%` }" />
                </div>
              </div>
            </div>
            <p v-if="topCompanies.length === 0" class="py-8 text-center text-sm font-semibold text-text-tertiary">{{ $t('adminPages.dashboard.no_data') }}</p>
          </div>
        </section>
      </div>
    </div>
  </SuperAdminLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch, inject } from 'vue'
import axios from 'axios'
import SuperAdminLayout from './SuperAdminLayout.vue'
import { useI18n } from 'vue-i18n'
import {
  Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, BarElement, Title, Tooltip, Legend, Filler
} from 'chart.js'
import { Line, Bar } from 'vue-chartjs'
import { trackEvent } from '@/composables/useAnalytics'
import { useTheme } from '@/composables/useTheme'
import {
  BuildingOfficeIcon, BanknotesIcon, ReceiptPercentIcon, UsersIcon,
  ExclamationTriangleIcon, ClockIcon, ShieldExclamationIcon, InformationCircleIcon
} from '@heroicons/vue/24/outline'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, BarElement, Title, Tooltip, Legend, Filler)

const loading = ref(true)
const error = ref('')
const showToast = inject('showToast', () => {})
const setAdminAlertCount = inject('setAdminAlertCount', () => {})
const logins = ref([])
const recentCompanies = ref([])
const topCompanies = ref([])
const alerts = ref([])
const planDistribution = ref([])
const companiesWithoutPlanList = ref([])
const { t, locale } = useI18n()
const todayLabel = computed(() => new Date().toLocaleDateString(locale.value, { weekday: 'long', day: 'numeric', month: 'long' }))
const stats = reactive({
  total_companies: 0, active_companies: 0, suspended_companies: 0,
  total_users: 0, active_users: 0, adoption_rate: 0,
  total_revenue: 0, paying_companies: 0, total_invoices: 0,
  trial_companies: 0, trial_expired_companies: 0,
  invoiced_volume_30d: 0, invoices_count_30d: 0,
  recent_logins: 0, failed_logins: 0,
  companies_without_plan: 0, companies_with_plan: 0,
})

function trackDashboardView() {
  trackEvent('super_admin_dashboard_view', {
    total_companies: stats.total_companies, active_companies: stats.active_companies,
    total_users: stats.total_users, total_revenue: stats.total_revenue,
  })
}
function trackNavigationClick(destination, label) { trackEvent('super_admin_navigation_click', { destination, label }) }
function trackAlertClick(alertTitle, alertSeverity) { trackEvent('super_admin_alert_click', { alert_title: alertTitle, alert_severity: alertSeverity }) }

const chartDataRegistrations = ref(null)
const chartDataLogins = ref(null)
const { isDark } = useTheme()

const chartOptionsRegistrations = computed(() => ({
  responsive: true, maintainAspectRatio: false, resizeDelay: 100,
  plugins: { legend: { display: false }, tooltip: { mode: 'index', intersect: false, backgroundColor: '#0f172a', padding: 12, cornerRadius: 12 } },
  scales: {
    x: { grid: { display: false }, ticks: { color: isDark.value ? '#9ca3af' : '#6b7280', font: { size: 11, weight: 'bold' } } },
    y: { border: { display: false }, grid: { color: isDark.value ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.05)' }, beginAtZero: true, ticks: { color: isDark.value ? '#9ca3af' : '#6b7280', precision: 0 } }
  },
  interaction: { mode: 'nearest', axis: 'x', intersect: false },
  elements: { line: { tension: 0.45, borderWidth: 3 }, point: { radius: 0, hoverRadius: 6 } }
}))

const chartOptionsLogins = computed(() => ({
  responsive: true, maintainAspectRatio: false, resizeDelay: 100,
  plugins: { legend: { display: false }, tooltip: { mode: 'index', intersect: false, backgroundColor: '#0f172a', padding: 12, cornerRadius: 12 } },
  scales: {
    x: { stacked: true, grid: { display: false }, ticks: { color: isDark.value ? '#9ca3af' : '#6b7280', font: { size: 11, weight: 'bold' } } },
    y: { stacked: true, border: { display: false }, grid: { color: isDark.value ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.05)' }, beginAtZero: true, ticks: { color: isDark.value ? '#9ca3af' : '#6b7280', precision: 0 } }
  }
}))

function formatXof(v) { return new Intl.NumberFormat(locale.value, { style: 'currency', currency: 'XOF', maximumFractionDigits: 0 }).format(v || 0) }
function formatCompact(v) { return new Intl.NumberFormat(locale.value, { notation: 'compact', maximumFractionDigits: 1 }).format(v || 0) }

const maxTopVolume = computed(() => Math.max(1, ...topCompanies.value.map(c => Number(c.volume) || 0)))
function volumePct(volume) { return Math.round((Number(volume) / maxTopVolume.value) * 100) }

const maxPlanCount = computed(() => Math.max(1, ...planDistribution.value.map(p => p.companies_count || 0), stats.companies_without_plan || 0))
function planPct(count) { return Math.round((Number(count) / maxPlanCount.value) * 100) }

function planBadgeClass() {
  return 'bg-[var(--dash-accent)]/[0.07] text-[var(--dash-accent)] border-[var(--dash-accent)]/15'
}
function planBarClass() {
  return 'bg-[var(--dash-accent)]/50'
}

function alertTone(severity) {
  const map = {
    critical: { card: 'bg-[var(--dash-accent)]/[0.04] border-[var(--dash-accent)]/15 hover:bg-[var(--dash-accent)]/[0.07]', icon: 'bg-[var(--dash-accent)]/[0.08] text-[var(--dash-accent)]', pill: 'text-[var(--dash-accent)]', iconCmp: ShieldExclamationIcon },
    danger: { card: 'bg-[var(--dash-accent)]/[0.04] border-[var(--dash-accent)]/15 hover:bg-[var(--dash-accent)]/[0.07]', icon: 'bg-[var(--dash-accent)]/[0.08] text-[var(--dash-accent)]', pill: 'text-[var(--dash-accent)]', iconCmp: ExclamationTriangleIcon },
    warning: { card: 'bg-surface-secondary/60 border-border/70 hover:bg-surface-secondary', icon: 'bg-[var(--dash-accent)]/[0.08] text-[var(--dash-accent)]', pill: 'text-text-secondary', iconCmp: ExclamationTriangleIcon },
    info: { card: 'bg-surface-secondary/60 border-border/70 hover:bg-surface-secondary', icon: 'bg-[var(--dash-accent)]/[0.08] text-[var(--dash-accent)]', pill: 'text-text-secondary', iconCmp: InformationCircleIcon },
  }
  return map[severity] || map.info
}

const heroMetrics = computed(() => [
  { label: 'MRR', value: formatCompact(stats.total_revenue) + ' F' },
  { label: t('adminPages.dashboard.companies'), value: stats.total_companies },
  { label: t('adminPages.dashboard.users'), value: stats.total_users },
  { label: t('adminPages.dashboard.adoption'), value: (stats.adoption_rate || 0) + '%' },
])

const statCards = computed(() => {
  const accent = { color: 'text-text-primary', iconBg: 'bg-[var(--dash-accent)]/[0.07] text-[var(--dash-accent)]', trendTone: 'bg-surface-tertiary text-text-secondary border-border/60' }
  return [
    { ...accent, label: t('adminPages.dashboard.companies'), value: stats.total_companies, sublabel: t('adminPages.dashboard.company_status_counts', { active: stats.active_companies, suspended: stats.suspended_companies }), icon: BuildingOfficeIcon, trend: `${stats.active_companies}` },
    { ...accent, label: t('adminPages.dashboard.monthly_revenue'), value: formatXof(stats.total_revenue), sublabel: t('adminPages.dashboard.paying_companies', { count: stats.paying_companies }), icon: BanknotesIcon, trend: 'MRR' },
    { ...accent, label: t('adminPages.dashboard.invoicing_30d'), value: formatXof(stats.invoiced_volume_30d), sublabel: t('adminPages.dashboard.invoices_issued', { count: stats.invoices_count_30d }), icon: ReceiptPercentIcon, trend: '30 j' },
    { ...accent, label: t('adminPages.dashboard.users'), value: stats.total_users, sublabel: t('adminPages.dashboard.active_user_counts', { rate: stats.adoption_rate, count: stats.active_users }), icon: UsersIcon, trend: `${stats.adoption_rate}%` },
    { ...accent, label: t('adminPages.dashboard.no_plan'), value: stats.companies_without_plan, sublabel: t('adminPages.dashboard.assigned_plans', { count: stats.companies_with_plan }), icon: ExclamationTriangleIcon, trend: stats.companies_without_plan > 0 ? t('adminPages.dashboard.action') : 'OK' },
    { ...accent, label: t('adminPages.dashboard.trials'), value: stats.trial_companies, sublabel: stats.trial_expired_companies > 0 ? t('adminPages.dashboard.expired_trials', { count: stats.trial_expired_companies }) : t('adminPages.dashboard.no_expired_trials'), icon: ClockIcon, trend: 'Essai' },
  ]
})

function timeAgo(date) {
  if (!date) return ''
  const diff = Date.now() - new Date(date).getTime()
  const mins = Math.floor(diff / 60000)
  if (mins < 1) return t('adminPages.activity.just_now')
  if (mins < 60) return t('adminPages.activity.minutes_ago', { count: mins })
  const hours = Math.floor(mins / 60)
  if (hours < 24) return t('adminPages.activity.hours_ago', { count: hours })
  const days = Math.floor(hours / 24)
  return t('adminPages.activity.days_ago', { count: days })
}

async function load() {
  loading.value = true
  try {
    const { data } = await axios.get('/admin/dashboard')
    const d = data.data ?? data
    Object.assign(stats, d)
    logins.value = d.logins_today || []
    recentCompanies.value = d.recent_companies || []
    topCompanies.value = d.top_companies || []
    alerts.value = d.alerts || []
    planDistribution.value = d.plan_distribution || []
    companiesWithoutPlanList.value = d.companies_without_plan_list || []
    setAdminAlertCount(Math.min(99, Number(d?.failed_logins ?? 0) + (Number(d?.stats?.companies_without_plan ?? d?.companies_without_plan ?? 0) > 0 ? 1 : 0)))
    trackDashboardView()

    if (d.chart_registrations) {
      chartDataRegistrations.value = {
        labels: d.chart_registrations.map(i => new Date(i.date).toLocaleDateString(locale.value, { day: '2-digit', month: '2-digit' })),
        datasets: [{
          label: t('adminPages.dashboard.new_companies'),
          data: d.chart_registrations.map(i => i.count),
          borderColor: '#4A6FD4',
          backgroundColor: (ctx) => {
            const { chart } = ctx; const { ctx: c, chartArea } = chart
            if (!chartArea) return 'rgba(74,111,212,0.12)'
            return 'rgba(74,111,212,0.12)'
          },
          fill: true, pointBackgroundColor: '#fff', pointBorderColor: '#4A6FD4', pointBorderWidth: 2, pointRadius: 0, pointHoverRadius: 6, borderWidth: 3, tension: 0.45,
        }]
      }
    }
    if (d.chart_logins) {
      chartDataLogins.value = {
        labels: d.chart_logins.map(i => new Date(i.date).toLocaleDateString(locale.value, { day: '2-digit', month: '2-digit' })),
        datasets: [
          { label: t('adminPages.logins.success'), data: d.chart_logins.map(i => i.success), backgroundColor: 'rgba(74,111,212,0.75)', borderRadius: 6, borderSkipped: false, maxBarThickness: 18 },
          { label: t('adminPages.logins.failures'), data: d.chart_logins.map(i => i.failed), backgroundColor: 'rgba(148,163,184,0.55)', borderRadius: 6, borderSkipped: false, maxBarThickness: 18 },
        ]
      }
    }
  } catch (err) {
    error.value = err.response?.data?.message || 'Impossible de charger le tableau de bord admin.'
    console.error('Erreur chargement dashboard admin:', err)
  }
  finally { loading.value = false }
}

function reload() { load() }
onMounted(() => { load() })
watch(locale, load)
</script>
