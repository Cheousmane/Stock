<template>
  <SuperAdminLayout>
    <div class="admin-page">
      <!-- En-tête -->
      <div>
        <p class="pro-eyebrow">{{ $t('adminPages.logins.eyebrow') }}</p>
        <h2 class="pro-title">{{ $t('admin.logins') }}</h2>
        <p class="pro-subtitle">{{ $t('adminPages.logins.attempts_summary', { total: total24h, failed: failed24h }) }}</p>
      </div>

      <!-- Alerte brute force -->
      <div v-if="bruteForceIps.length > 0" class="admin-card p-4 border-rose-500/25 bg-rose-500/[0.04] flex flex-col sm:flex-row sm:items-center gap-4">
        <div class="w-11 h-11 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 shadow-lg shadow-rose-500/25">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
        </div>
        <div class="flex-1 min-w-0">
          <p class="text-sm font-bold text-text-primary">{{ $t('adminPages.logins.suspicious_ips', { count: bruteForceIps.length }) }}</p>
          <p class="text-xs text-text-secondary mt-0.5 font-mono truncate">{{ bruteForceIps.map(i => `${i.ip_address} (${i.attempts})`).join(' · ') }}</p>
        </div>
        <span class="admin-pill admin-pill-danger shrink-0">{{ $t('adminPages.logins.needs_attention') }}</span>
      </div>

      <!-- Graphique -->
      <div class="admin-card p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
          <div>
            <h3 class="admin-section-title">{{ $t('adminPages.logins.hourly_title') }}</h3>
            <p class="admin-section-sub">{{ $t('adminPages.logins.attempts_short', { total: total24h, failed: failed24h }) }}</p>
          </div>
          <div class="flex items-center gap-2 text-[11px] font-bold">
            <span class="admin-pill admin-pill-success"><span class="w-2 h-2 rounded-full bg-emerald-500" />{{ $t('adminPages.logins.success') }}</span>
            <span class="admin-pill admin-pill-danger"><span class="w-2 h-2 rounded-full bg-rose-500" />{{ $t('adminPages.logins.failures') }}</span>
          </div>
        </div>
        <div class="h-52">
          <Bar v-if="chartDataHourly" :data="chartDataHourly" :options="chartOptionsHourly" />
          <div v-else class="flex items-center justify-center h-full text-sm text-text-tertiary">{{ $t('common.loading') }}</div>
        </div>
      </div>

      <!-- Filtres -->
      <div class="admin-card p-3">
        <div class="flex flex-col sm:flex-row flex-wrap gap-3">
          <label class="relative flex-1 min-w-[220px]">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-text-tertiary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
            <input :value="filters.search" @input="onSearch($event.target.value)" :placeholder="$t('adminPages.logins.search')" class="admin-input !pl-9" />
          </label>
          <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-border/60 bg-surface-secondary/40 text-sm font-semibold text-text-secondary cursor-pointer select-none">
            <input type="checkbox" :checked="filters.failed" @change="e => { filters.failed = e.target.checked; fetchLogs(1) }" class="rounded border-border text-[var(--dash-accent)] focus:ring-[var(--dash-accent)]/20" />
            {{ $t('adminPages.logins.failures_only') }}
          </label>
          <BaseSelect
            :model-value="filters.date_from"
            :options="dateOptions"
            size="sm"
            class="!w-auto min-w-[160px]"
            @update:modelValue="onDateChange"
          />
          <button @click="exportCsv" :disabled="exporting" class="admin-btn admin-btn-secondary">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
            {{ exporting ? $t('common.exporting') : $t('adminPages.logins.export_csv') }}
          </button>
        </div>
      </div>

      <div v-if="error" class="admin-card p-4 border-rose-500/25 bg-rose-500/[0.04] flex flex-col sm:flex-row sm:items-center gap-3">
        <p class="text-sm font-semibold text-rose-600 flex-1">{{ error }}</p>
        <button @click="fetchLogs(pagination?.current_page || 1)" class="admin-btn admin-btn-secondary">Réessayer</button>
      </div>

      <!-- Table -->
      <div class="admin-card overflow-hidden">
        <div v-if="loading" class="p-6 space-y-3">
          <div v-for="i in 6" :key="i" class="flex items-center gap-4"><div class="admin-skeleton h-3 w-3 rounded-full" /><div class="admin-skeleton h-4 flex-1" /><div class="admin-skeleton h-4 w-24" /></div>
        </div>
        <div v-else class="admin-table-wrap">
          <table class="admin-table min-w-[780px]">
            <thead>
              <tr>
                <th scope="col">{{ $t('adminPages.users.status') }}</th>
                <th scope="col">{{ $t('adminPages.users.email') }}</th>
                <th scope="col">{{ $t('adminPages.users.company') }}</th>
                <th scope="col">IP</th>
                <th scope="col">{{ $t('adminPages.logins.browser') }}</th>
                <th scope="col">{{ $t('common.date') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="log in logs" :key="log.id">
                <td>
                  <span class="inline-flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full" :class="log.success ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                    <span class="admin-pill" :class="log.success ? 'admin-pill-success' : 'admin-pill-danger'">{{ log.success ? $t('adminPages.logins.success') : $t('adminPages.logins.failure') }}</span>
                  </span>
                </td>
                <td class="font-semibold text-text-primary">{{ log.email }}</td>
                <td>{{ log.company?.name || '—' }}</td>
                <td class="font-mono text-xs">{{ log.ip_address || '—' }}</td>
                <td class="max-w-[200px] truncate" :title="log.user_agent">{{ log.user_agent ? shortenUA(log.user_agent) : '—' }}</td>
                <td class="whitespace-nowrap text-text-tertiary">{{ formatDate(log.created_at) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-if="!loading && logs.length === 0" class="admin-empty">
          <div class="admin-empty-icon"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg></div>
          <p class="text-sm font-bold text-text-primary">{{ $t('adminPages.logins.empty') }}</p>
        </div>
        <div v-if="pagination" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 border-t border-border/60 bg-surface-secondary/30">
          <p class="text-xs font-semibold text-text-tertiary tabular-nums">{{ $t('common.pagination_summary', { from: pagination.from, to: pagination.to, total: pagination.total }) }}</p>
          <div class="flex items-center gap-1.5">
            <button :disabled="!pagination.prev_page_url" @click="goToPage(pagination.current_page - 1)" class="pro-page-btn" aria-label="Page précédente">‹</button>
            <span class="px-3 text-[13px] font-extrabold text-text-primary tabular-nums">{{ pagination.current_page }} / {{ pagination.last_page }}</span>
            <button :disabled="!pagination.next_page_url" @click="goToPage(pagination.current_page + 1)" class="pro-page-btn" aria-label="Page suivante">›</button>
          </div>
        </div>
      </div>
    </div>
  </SuperAdminLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch, inject } from 'vue'
import axios from 'axios'
import SuperAdminLayout from './SuperAdminLayout.vue'
import BaseSelect from '../../Components/ui/BaseSelect.vue'
import { useI18n } from 'vue-i18n'
import {
  Chart as ChartJS, CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend
} from 'chart.js'
import { Bar } from 'vue-chartjs'
import { useTheme } from '@/composables/useTheme'

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend)

const logs = ref([])
const loading = ref(true)
const pagination = ref(null)
const filters = reactive({ search: '', failed: false, date_from: '' })
const bruteForceIps = ref([])
const total24h = ref(0)
const failed24h = ref(0)
const exporting = ref(false)
const chartDataHourly = ref(null)
const { isDark } = useTheme()
const { t, locale } = useI18n()
const showToast = inject('showToast', () => {})
const error = ref('')
const STORAGE_KEY = 'admin.filters.login-logs'
try { const raw = localStorage.getItem(STORAGE_KEY); if (raw) Object.assign(filters, JSON.parse(raw)) } catch {}
watch(filters, () => { try { localStorage.setItem(STORAGE_KEY, JSON.stringify(filters)) } catch {} }, { deep: true })

const dateOptions = computed(() => [
  { value: '', label: t('adminPages.logins.from') },
  { value: daysAgo(1), label: t('adminPages.logins.yesterday') },
  { value: daysAgo(7), label: t('adminPages.logins.days', { count: 7 }) },
  { value: daysAgo(30), label: t('adminPages.logins.days', { count: 30 }) },
])

const chartOptionsHourly = computed(() => ({
  responsive: true,
  maintainAspectRatio: false,
  resizeDelay: 100,
  plugins: { legend: { position: 'top', align: 'end', labels: { color: isDark.value ? '#9ca3af' : '#6b7280', boxWidth: 10, usePointStyle: true } }, tooltip: { mode: 'index', intersect: false } },
  scales: {
    x: { stacked: true, grid: { display: false }, ticks: { color: isDark.value ? '#9ca3af' : '#6b7280', maxRotation: 0, callback: v => `${v}h` } },
    y: { stacked: true, border: { display: false }, grid: { color: isDark.value ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.05)' }, beginAtZero: true, ticks: { color: isDark.value ? '#9ca3af' : '#6b7280', precision: 0 } }
  }
}))

let debounceTimer = null
function debouncedSearch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(fetchLogs, 300)
}

function onSearch(value) {
  filters.search = value
  debouncedSearch()
}

function onDateChange(value) {
  filters.date_from = value
  fetchLogs()
}

function daysAgo(n) {
  const d = new Date()
  d.setDate(d.getDate() - n)
  return d.toISOString().split('T')[0]
}

function formatDate(date) {
  if (!date) return '-'
  return new Date(date).toLocaleDateString(locale.value, { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

function shortenUA(ua) {
  if (ua.includes('Edg')) return 'Edge'
  if (ua.includes('Chrome')) return 'Chrome'
  if (ua.includes('Firefox')) return 'Firefox'
  if (ua.includes('Safari')) return 'Safari'
  return ua.substring(0, 40) + '...'
}

async function fetchSummary() {
  try {
    const { data } = await axios.get('/admin/login-logs/summary')
    total24h.value = data.total_24h ?? 0
    failed24h.value = data.failed_24h ?? 0
    bruteForceIps.value = data.brute_force_ips || []
    if (data.hourly) {
      chartDataHourly.value = {
        labels: data.hourly.map(i => i.hour),
        datasets: [
          { label: t('adminPages.logins.success'), data: data.hourly.map(i => i.success), backgroundColor: '#10b981', borderRadius: 4 },
          { label: t('adminPages.logins.failures'), data: data.hourly.map(i => i.failed), backgroundColor: '#f43f5e', borderRadius: 4 }
        ]
      }
    }
  } catch (err) {
    console.error(err)
  }
}

async function fetchLogs(page = 1) {
  loading.value = true
  error.value = ''
  try {
    const params = { page, per_page: 20 }
    if (filters.search) params.search = filters.search
    if (filters.failed) params.failed = '1'
    if (filters.date_from) params.date_from = filters.date_from
    const { data } = await axios.get('/admin/login-logs', { params })
    logs.value = data.data || []
    pagination.value = { ...data.meta, prev_page_url: data.links?.prev, next_page_url: data.links?.next }
  } catch (err) {
    error.value = err.response?.data?.message || 'Impossible de charger les journaux de connexion.'
  } finally {
    loading.value = false
  }
}

function goToPage(page) {
  if (page < 1 || page > (pagination.value?.last_page || 1)) return
  fetchLogs(page)
}

function exportCsv() {
  exporting.value = true
  const params = {}
  if (filters.search) params.search = filters.search
  if (filters.failed) params.failed = '1'
  if (filters.date_from) params.date_from = filters.date_from
  axios.get('/admin/login-logs/export', { params, responseType: 'blob' })
    .then(res => {
      const url = window.URL.createObjectURL(new Blob([res.data], { type: 'text/csv' }))
      const a = document.createElement('a')
      a.href = url
      a.download = `connexions-${new Date().toISOString().slice(0, 10)}.csv`
      a.click()
      window.URL.revokeObjectURL(url)
    })
    .catch(err => showToast(err.response?.data?.message || 'Erreur export CSV', 'error'))
    .finally(() => { exporting.value = false })
}

onMounted(() => { fetchLogs(); fetchSummary() })
watch(locale, fetchSummary)
</script>
