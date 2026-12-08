<template>
  <SuperAdminLayout>
    <div class="admin-page">
      <!-- En-tête -->
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
          <p class="pro-eyebrow">{{ $t('adminPages.users.security_count', { count: totalUsers }) }}</p>
          <h2 class="pro-title">{{ $t('admin.users') }}</h2>
          <p class="pro-subtitle">{{ $t('adminPages.users.description') }}</p>
        </div>
      </div>

      <!-- Filtre -->
      <div class="admin-card p-3">
        <label class="relative block max-w-md">
          <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-text-tertiary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
          <input v-model="filters.search" :placeholder="$t('adminPages.users.search')" class="admin-input !pl-9" @input="debouncedSearch" />
        </label>
      </div>

      <div v-if="error" class="admin-card p-4 border-rose-500/25 bg-rose-500/[0.04] flex flex-col sm:flex-row sm:items-center gap-3">
        <p class="text-sm font-semibold text-rose-600 flex-1">{{ error }}</p>
        <button @click="fetchUsers(pagination?.current_page || 1)" class="admin-btn admin-btn-secondary">Réessayer</button>
      </div>

      <!-- Table -->
      <div class="admin-card overflow-hidden">
        <div v-if="loading" class="p-6 space-y-3">
          <div v-for="i in 6" :key="i" class="flex items-center gap-4">
            <div class="admin-skeleton h-10 w-10 rounded-xl shrink-0" />
            <div class="flex-1 space-y-2"><div class="admin-skeleton h-3.5 w-1/3" /><div class="admin-skeleton h-3 w-1/4" /></div>
          </div>
        </div>

        <div v-else class="admin-table-wrap">
          <table class="admin-table min-w-[860px]">
            <thead>
              <tr>
                <th scope="col">{{ $t('adminPages.users.name') }}</th>
                <th scope="col">{{ $t('adminPages.users.email') }}</th>
                <th scope="col">{{ $t('adminPages.users.company') }}</th>
                <th scope="col">{{ $t('adminPages.users.roles') }}</th>
                <th scope="col">{{ $t('adminPages.users.super_admin') }}</th>
                <th scope="col">{{ $t('adminPages.users.status') }}</th>
                <th scope="col" class="text-right">{{ $t('common.actions') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="u in users" :key="u.id">
                <td>
                  <div class="flex items-center gap-3">
                    <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-[var(--dash-accent)] text-white text-xs font-extrabold shrink-0 shadow-sm">{{ (u.name || '?').charAt(0).toUpperCase() }}</span>
                    <div class="min-w-0">
                      <p class="font-semibold text-text-primary truncate">{{ u.name }}</p>
                      <p class="text-[11px] text-text-tertiary tabular-nums">#{{ u.id }}</p>
                    </div>
                  </div>
                </td>
                <td class="font-medium text-text-secondary">{{ u.email }}</td>
                <td class="font-medium text-text-secondary">{{ u.company?.name || '—' }}</td>
                <td>
                  <div class="flex flex-wrap gap-1">
                    <span v-for="r in u.roles" :key="r" class="admin-pill admin-pill-accent">{{ r }}</span>
                    <span v-if="!u.roles?.length" class="text-xs text-text-tertiary">—</span>
                  </div>
                </td>
                <td>
                  <span v-if="u.is_super_admin" class="admin-pill admin-pill-accent">SUPER</span>
                  <span v-else class="text-xs font-semibold text-text-tertiary">—</span>
                </td>
                <td>
                  <span v-if="u.is_active" class="admin-pill admin-pill-success">{{ $t('adminPages.users.active') }}</span>
                  <span v-else class="admin-pill admin-pill-danger">{{ $t('adminPages.users.suspended') }}</span>
                </td>
                <td class="text-right">
                  <div class="flex justify-end gap-2">
                    <button v-if="u.is_active && !u.is_super_admin" @click="suspendUser(u)" class="admin-btn admin-btn-danger !px-3 !py-1.5 text-xs">{{ $t('adminPages.users.block') }}</button>
                    <button v-if="!u.is_active && !u.is_super_admin" @click="activateUser(u)" class="admin-btn !px-3 !py-1.5 text-xs !bg-emerald-500/10 !text-emerald-600 !border-emerald-500/20 hover:!bg-emerald-500 hover:!text-white">{{ $t('adminPages.users.unblock') }}</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="!loading && users.length === 0" class="admin-empty">
          <div class="admin-empty-icon"><svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg></div>
          <p class="text-sm font-bold text-text-primary">{{ $t('adminPages.users.empty_title') }}</p>
          <p class="text-xs text-text-tertiary mt-1">{{ $t('adminPages.users.empty_description') }}</p>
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
import { ref, reactive, onMounted, inject, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import axios from 'axios'
import { withAdminPassword } from '@/utils/adminConfirm'
import SuperAdminLayout from './SuperAdminLayout.vue'

const showToast = inject('showToast', () => {})
const STORAGE_KEY = 'admin.filters.users'
const users = ref([])
const loading = ref(true)
const error = ref('')
const totalUsers = ref(0)
const pagination = ref(null)
const filters = reactive({ search: '' })
const { locale, t } = useI18n()
try { const raw = localStorage.getItem(STORAGE_KEY); if (raw) Object.assign(filters, JSON.parse(raw)) } catch {}
watch(filters, () => { try { localStorage.setItem(STORAGE_KEY, JSON.stringify(filters)) } catch {} }, { deep: true })

let debounceTimer = null
function debouncedSearch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(fetchUsers, 300)
}

function formatDate(date) {
  if (!date) return '-'
  return new Date(date).toLocaleDateString(locale.value, { day: 'numeric', month: 'short', year: 'numeric' })
}

async function fetchUsers(page = 1) {
  loading.value = true
  error.value = ''
  try {
    const params = { page, per_page: 20 }
    if (filters.search) params.search = filters.search
    const { data } = await axios.get('/admin/users', { params })
    users.value = data.data || []
    totalUsers.value = data.total || 0
    pagination.value = { ...data, prev_page_url: data.prev_page_url, next_page_url: data.next_page_url }
  } catch (err) {
    error.value = err.response?.data?.message || 'Impossible de charger les utilisateurs.'
  } finally {
    loading.value = false
  }
}

function goToPage(page) {
  if (page < 1 || page > (pagination.value?.last_page || 1)) return
  fetchUsers(page)
}

async function suspendUser(user) {
  if (!confirm(t('adminPages.users.confirm_block', { name: user.name }))) return
  const payload = await withAdminPassword({}, 'Mot de passe admin requis pour suspendre l’utilisateur.')
  if (!payload) return
  try {
    await axios.post(`/admin/users/${user.id}/suspend`, payload)
    user.is_active = false
    showToast(t('adminPages.users.suspended', 'Utilisateur suspendu'), 'success')
  } catch (err) {
    showToast(err.response?.data?.message || t('adminPages.users.suspend_error'), 'error')
  }
}

async function activateUser(user) {
  const payload = await withAdminPassword({}, 'Mot de passe admin requis pour réactiver l’utilisateur.')
  if (!payload) return
  try {
    await axios.post(`/admin/users/${user.id}/activate`, payload)
    user.is_active = true
    showToast(t('adminPages.users.active', 'Utilisateur réactivé'), 'success')
  } catch (err) {
    showToast(err.response?.data?.message || t('adminPages.users.activate_error'), 'error')
  }
}

onMounted(fetchUsers)
</script>
