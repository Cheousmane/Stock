<template>
  <SuperAdminLayout>
    <div class="admin-page">
      <!-- En-tête -->
      <div>
        <p class="pro-eyebrow">{{ $t('adminPages.activity.eyebrow') }}</p>
        <h2 class="pro-title">{{ $t('admin.activity') }}</h2>
        <p class="pro-subtitle">{{ $t('adminPages.activity.description') }}</p>
      </div>

      <!-- Filtres -->
      <div class="admin-card p-3">
        <div class="flex flex-col lg:flex-row gap-3">
          <label class="relative flex-1 min-w-0">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-text-tertiary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
            <input v-model="filters.search" :placeholder="$t('adminPages.activity.search')" class="admin-input !pl-9" @input="debouncedSearch" />
          </label>
          <div class="flex flex-wrap items-center gap-2">
            <BaseSelect
              v-model="filters.event"
              :options="eventOptions"
              size="sm"
              class="!w-auto min-w-[180px]"
              @update:modelValue="fetchLogs(1)"
            />
            <BaseSelect
              v-model="filters.company_id"
              :options="companyOptions"
              size="sm"
              class="!w-auto min-w-[220px] max-w-56"
              @update:modelValue="fetchLogs(1)"
            />
            <button @click="fetchLogs(1)" class="admin-btn admin-btn-secondary">{{ $t('common.refresh') }}</button>
            <button @click="exportCsv" :disabled="exporting" class="admin-btn admin-btn-primary">{{ exporting ? $t('common.exporting') : $t('adminPages.activity.export_csv') }}</button>
          </div>
        </div>
      </div>

      <div v-if="error" class="admin-card p-4 border-rose-500/25 bg-rose-500/[0.04] flex flex-col sm:flex-row sm:items-center gap-3">
        <p class="text-sm font-semibold text-rose-600 flex-1">{{ error }}</p>
        <button @click="fetchLogs(pagination?.current_page || 1)" class="admin-btn admin-btn-secondary">Réessayer</button>
      </div>

      <!-- Table -->
      <div class="admin-card overflow-hidden">
        <div v-if="loading" class="p-10 flex flex-col items-center justify-center space-y-3">
          <div class="w-8 h-8 border-[3px] border-[var(--dash-accent)] border-t-transparent rounded-full animate-spin"></div>
          <p class="text-sm font-medium text-text-tertiary">{{ $t('common.loading') }}</p>
        </div>
        <div v-else class="admin-table-wrap">
          <table class="admin-table min-w-[900px]">
            <thead>
              <tr>
                <th scope="col">{{ $t('common.date') }}</th>
                <th scope="col">{{ $t('adminPages.activity.event') }}</th>
                <th scope="col">{{ $t('adminPages.activity.user') }}</th>
                <th scope="col">{{ $t('adminPages.users.company') }}</th>
                <th scope="col">{{ $t('adminPages.activity.description_subject') }}</th>
                <th scope="col" class="text-right">{{ $t('adminPages.activity.technical_details') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="log in logs" :key="log.id">
                <td class="whitespace-nowrap">
                  <p class="font-semibold text-text-primary">{{ formatDate(log.created_at) }}</p>
                  <p class="text-[11px] text-text-tertiary">{{ timeAgo(log.created_at) }}</p>
                </td>
                <td>
                  <span class="admin-pill" :class="eventBadgeClass(log.event)">{{ eventLabel(log.event, log.description) }}</span>
                </td>
                <td>
                  <div v-if="log.causer">
                    <p class="font-semibold text-text-primary">{{ log.causer.name }}</p>
                    <p class="text-[11px] text-text-tertiary">{{ log.causer.email }}</p>
                  </div>
                  <span v-else class="text-text-tertiary italic">{{ $t('adminPages.activity.system') }}</span>
                </td>
                <td>
                  <p v-if="log.causer?.company?.name" class="font-medium text-text-secondary">{{ log.causer.company.name }}</p>
                  <p v-else class="text-text-tertiary">—</p>
                </td>
                <td>
                  <p class="text-text-secondary font-medium">{{ descriptionLabel(log) }}</p>
                  <p v-if="log.subject_type" class="text-[11px] text-text-tertiary mt-0.5">{{ subjectLabel(log.subject_type) }} #{{ log.subject_id }}</p>
                </td>
                <td class="text-right">
                  <button @click="showDetails(log)" class="admin-btn admin-btn-ghost !px-3 !py-1.5 text-xs">{{ $t('adminPages.activity.view_payload') }}</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="!loading && logs.length === 0" class="admin-empty">
          <div class="admin-empty-icon"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg></div>
          <p class="text-sm font-bold text-text-primary">{{ $t('adminPages.activity.empty_title') }}</p>
          <p class="text-xs text-text-tertiary mt-1">{{ $t('adminPages.activity.empty_description') }}</p>
        </div>

        <div v-if="pagination && pagination.total > 0" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 border-t border-border/60 bg-surface-secondary/30">
          <p class="text-xs font-semibold text-text-tertiary tabular-nums">{{ $t('common.pagination_summary', { from: pagination.from, to: pagination.to, total: pagination.total }) }}</p>
          <div class="flex items-center gap-1.5">
            <button :disabled="!pagination.prev_page_url" @click="goToPage(pagination.current_page - 1)" class="pro-page-btn" aria-label="Page précédente">‹</button>
            <span class="px-3 text-[13px] font-extrabold text-text-primary tabular-nums">{{ pagination.current_page }} / {{ pagination.last_page }}</span>
            <button :disabled="!pagination.next_page_url" @click="goToPage(pagination.current_page + 1)" class="pro-page-btn" aria-label="Page suivante">›</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal détails -->
    <Transition name="modal-fade">
      <div v-if="selectedLog" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-neutral-950/55 backdrop-blur-sm" @click.self="selectedLog = null" @keydown.esc.window="selectedLog = null">
        <div class="admin-card w-full max-w-3xl overflow-hidden flex flex-col max-h-[90vh]">
          <div class="flex items-center justify-between p-5 border-b border-border/60">
            <div>
              <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--dash-accent)]">Activité</p>
              <h3 class="text-lg font-bold text-text-primary">{{ $t('adminPages.activity.details_title') }}</h3>
            </div>
            <button @click="selectedLog = null" class="w-9 h-9 rounded-xl border border-border bg-surface text-text-tertiary hover:text-text-primary hover:bg-surface-tertiary transition" aria-label="Fermer">×</button>
          </div>
          <div class="p-5 overflow-y-auto">
            <div v-if="selectedLog.properties && Object.keys(selectedLog.properties).length" class="rounded-xl border border-border/60 divide-y divide-border/50 overflow-hidden">
              <div v-for="(value, key) in flattenProps(selectedLog.properties)" :key="key" class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-4 px-4 py-3">
                <span class="text-xs font-medium text-text-tertiary sm:w-40 shrink-0">{{ formatPropKey(key) }}</span>
                <span class="text-[13px] text-text-primary break-words min-w-0">{{ formatPropValue(value) }}</span>
              </div>
            </div>
            <p v-else class="text-sm text-text-tertiary text-center py-6">{{ $t('adminPages.activity.no_details') }}</p>
          </div>
        </div>
      </div>
    </Transition>
  </SuperAdminLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted, inject, watch } from 'vue'
import { useModalFocus } from '@/composables/useModalFocus'
import { useI18n } from 'vue-i18n'
import axios from 'axios'
import SuperAdminLayout from './SuperAdminLayout.vue'
import BaseSelect from '../../Components/ui/BaseSelect.vue'

const logs = ref([])
const loading = ref(true)
const pagination = ref(null)
const filters = reactive({ search: '', event: '', company_id: '' })
const selectedLog = ref(null)
const modalRef = ref(null)
useModalFocus(selectedLog, modalRef)
const companies = ref([])
const eventOptions = computed(() => [
  { value: '', label: t('adminPages.activity.all_events') },
  { value: 'created', label: t('adminPages.activity.created') },
  { value: 'updated', label: t('adminPages.activity.updated') },
  { value: 'deleted', label: t('adminPages.activity.deleted') },
])
const companyOptions = computed(() => [
  { value: '', label: t('adminPages.activity.all_companies') },
  ...companies.value.map((c) => ({ value: c.id, label: c.name })),
])
const exporting = ref(false)
const { t, te, locale } = useI18n()
const showToast = inject('showToast', () => {})
const error = ref('')
const STORAGE_KEY = 'admin.filters.activity-logs'
try { const raw = localStorage.getItem(STORAGE_KEY); if (raw) Object.assign(filters, JSON.parse(raw)) } catch {}
watch(filters, () => { try { localStorage.setItem(STORAGE_KEY, JSON.stringify(filters)) } catch {} }, { deep: true })

let debounceTimer = null
function debouncedSearch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => fetchLogs(1), 400)
}

async function fetchCompanies() {
  try {
    const { data } = await axios.get('/admin/companies', { params: { per_page: 100, sort: 'name', order: 'asc' } })
    companies.value = data.data || []
  } catch (err) { console.error(err) }
}

function exportCsv() {
  exporting.value = true
  const params = {}
  if (filters.search) params.search = filters.search
  if (filters.event) params.event = filters.event
  if (filters.company_id) params.company_id = filters.company_id
  axios.get('/admin/activity-logs/export', { params, responseType: 'blob' })
    .then(res => {
      const url = window.URL.createObjectURL(new Blob([res.data], { type: 'text/csv' }))
      const a = document.createElement('a')
      a.href = url
      a.download = `activity-logs-${new Date().toISOString().slice(0, 10)}.csv`
      a.click()
      window.URL.revokeObjectURL(url)
    })
    .catch(err => showToast(err.response?.data?.message || 'Erreur export CSV', 'error'))
    .finally(() => { exporting.value = false })
}

function formatDate(date) {
  if (!date) return '-'
  return new Date(date).toLocaleDateString(locale.value, { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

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

function eventLabel(event, description) {
  return ['created', 'updated', 'deleted'].includes(event) ? t(`adminPages.activity.${event}`) : (description || event || '')
}

function subjectLabel(subjectType) {
  const subject = (subjectType || '').split('\\').pop() || ''
  const labels = {
    Product: te('nav.products') ? t('nav.products').replace(/s$/, '') : 'Produit',
    Company: te('admin.companies') ? t('admin.companies').replace(/s$/, '') : 'Entreprise',
    User: te('admin.users') ? t('admin.users').replace(/s$/, '') : 'Utilisateur',
    Customer: te('nav.customers') ? t('nav.customers').replace(/s$/, '') : 'Client',
    Invoice: te('nav.invoices') ? t('nav.invoices').replace(/s$/, '') : 'Facture',
    Quote: te('nav.quotes') ? t('nav.quotes').replace(/s$/, '') : 'Devis',
    Expense: te('nav.expenses') ? t('nav.expenses').replace(/s$/, '') : 'Dépense',
  }
  return labels[subject] || subject
}

function descriptionLabel(log) {
  const desc = (log?.description || '').trim()
  const event = log?.event
  const label = subjectLabel(log?.subject_type)
  if (['created', 'updated', 'deleted'].includes(event) && label) {
    const verbs = { created: te('adminPages.activity.created_item') ? t('adminPages.activity.created_item') : 'Créé', updated: te('adminPages.activity.updated_item') ? t('adminPages.activity.updated_item') : 'Modifié', deleted: te('adminPages.activity.deleted_item') ? t('adminPages.activity.deleted_item') : 'Supprimé' }
    return `${label} ${verbs[event].toLowerCase()}`
  }
  return desc
}

function eventBadgeClass(event) {
  if (event === 'created') return 'admin-pill-success'
  if (event === 'updated') return 'admin-pill-accent'
  if (event === 'deleted') return 'admin-pill-danger'
  return 'admin-pill-neutral'
}

function flattenProps(obj, prefix = '') {
  if (!obj || typeof obj !== 'object' || Array.isArray(obj)) return { [prefix || 'value']: obj }
  return Object.entries(obj).reduce((acc, [k, v]) => {
    const key = prefix ? `${prefix}.${k}` : k
    if (v && typeof v === 'object' && !Array.isArray(v)) Object.assign(acc, flattenProps(v, key))
    else acc[key] = v
    return acc
  }, {})
}

function formatPropKey(key) {
  const labels = {
    name: te('common.name') ? t('common.name') : 'Nom',
    sku: 'SKU',
    email: te('adminPages.users.email') ? t('adminPages.users.email') : 'Email',
    status: te('common.status') ? t('common.status') : 'Statut',
    id: 'ID',
    total: te('common.total') ? t('common.total') : 'Total',
    amount: te('common.amount') ? t('common.amount') : 'Montant',
  }
  const last = key.split('.').pop()
  if (labels[key]) return labels[key]
  if (labels[last]) return labels[last]
  return last.replace(/[_-]+/g, ' ').replace(/\b\w/g, c => c.toUpperCase())
}

function formatPropValue(value) {
  if (value === null || value === undefined || value === '') return '—'
  if (typeof value === 'boolean') return value ? (te('common.yes') ? t('common.yes') : 'Oui') : (te('common.no') ? t('common.no') : 'Non')
  if (Array.isArray(value) || typeof value === 'object') return JSON.stringify(value)
  return String(value)
}

function showDetails(log) { selectedLog.value = log }

async function fetchLogs(page = 1) {
  loading.value = true
  error.value = ''
  try {
    const params = { page, per_page: 50, ...filters }
    Object.keys(params).forEach(k => { if (!params[k]) delete params[k] })
    const { data } = await axios.get('/admin/activity-logs', { params })
    logs.value = data.data || []
    pagination.value = { ...data, prev_page_url: data.prev_page_url, next_page_url: data.next_page_url }
  } catch (err) { error.value = err.response?.data?.message || 'Impossible de charger les journaux d\'activité.' }
  finally { loading.value = false }
}

function goToPage(page) {
  if (page < 1 || page > (pagination.value?.last_page || 1)) return
  fetchLogs(page)
}

onMounted(() => { fetchLogs(); fetchCompanies() })
</script>

<style scoped>
.modal-fade-enter-active, .modal-fade-leave-active { transition: opacity .2s ease; }
.modal-fade-enter-from, .modal-fade-leave-to { opacity: 0; }
</style>
