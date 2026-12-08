<template>
  <SuperAdminLayout>
    <div class="admin-page">
      <!-- En-tête -->
      <div>
        <p class="pro-eyebrow">Super Admin</p>
        <h2 class="pro-title">Journal d'audit</h2>
        <p class="pro-subtitle">Actions sensibles réalisées par les super-administrateurs.</p>
      </div>

      <!-- Filtres -->
      <div class="admin-card p-3">
        <div class="flex flex-col sm:flex-row flex-wrap gap-3">
          <label class="relative flex-1 min-w-[220px]">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-text-tertiary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
            <input v-model="filters.search" @keyup.enter="fetchLogs(1)" @input="debouncedSearch" type="text" placeholder="Action, chemin, IP, utilisateur..." class="admin-input !pl-9" />
          </label>
          <BaseSelect
            v-model="filters.method"
            :options="methodOptions"
            size="sm"
            class="!w-auto min-w-[180px]"
            @update:modelValue="fetchLogs(1)"
          />
          <input v-model="filters.status_code" @keyup.enter="fetchLogs(1)" type="text" placeholder="Code statut" class="admin-input !w-auto min-w-[120px]" />
          <input v-model="filters.date_from" @change="fetchLogs(1)" type="date" class="admin-input !w-auto" aria-label="Date début" />
          <input v-model="filters.date_to" @change="fetchLogs(1)" type="date" class="admin-input !w-auto" aria-label="Date fin" />
          <button @click="exportCsv" :disabled="exporting" class="admin-btn admin-btn-secondary">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
            {{ exporting ? 'Export...' : 'Exporter CSV' }}
          </button>
        </div>
      </div>

      <!-- Erreur -->
      <div v-if="error" class="admin-card p-4 border-rose-500/25 bg-rose-500/[0.04] flex flex-col sm:flex-row sm:items-center gap-3">
        <p class="text-sm font-semibold text-rose-600 flex-1">{{ error }}</p>
        <button @click="fetchLogs(pagination?.current_page || 1)" class="admin-btn admin-btn-secondary">Réessayer</button>
      </div>

      <!-- Table -->
      <div class="admin-card overflow-hidden">
        <div v-if="loading" class="p-6 space-y-3">
          <div v-for="i in 6" :key="i" class="flex items-center gap-4">
            <div class="admin-skeleton h-4 w-20" />
            <div class="admin-skeleton h-4 flex-1" />
            <div class="admin-skeleton h-4 w-24" />
          </div>
        </div>

        <div v-else class="admin-table-wrap">
          <table class="admin-table min-w-[980px]">
            <thead>
              <tr>
                <th scope="col">Date</th>
                <th scope="col">Utilisateur</th>
                <th scope="col">Méthode</th>
                <th scope="col">Action</th>
                <th scope="col">Chemin</th>
                <th scope="col">Statut</th>
                <th scope="col">IP</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="log in logs" :key="log.id">
                <td class="whitespace-nowrap text-text-tertiary">{{ formatDate(log.created_at) }}</td>
                <td>
                  <div class="min-w-0">
                    <p class="font-semibold text-text-primary truncate">{{ log.user?.name || '—' }}</p>
                    <p class="text-xs text-text-tertiary truncate">{{ log.user?.email || '' }}</p>
                  </div>
                </td>
                <td>
                  <span class="admin-pill" :class="methodClass(log.method)">{{ log.method || '—' }}</span>
                </td>
                <td class="font-medium text-text-primary">{{ log.action || log.route_name || '—' }}</td>
                <td class="max-w-[260px] truncate font-mono text-xs text-text-tertiary" :title="log.path">{{ log.path || '—' }}</td>
                <td>
                  <span class="admin-pill" :class="statusClass(log.status_code)">{{ log.status_code ?? '—' }}</span>
                </td>
                <td class="font-mono text-xs text-text-tertiary">{{ log.ip_address || '—' }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="!loading && logs.length === 0" class="admin-empty">
          <div class="admin-empty-icon">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15a2.25 2.25 0 012.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" /></svg>
          </div>
          <p class="text-sm font-bold text-text-primary">Aucune entrée d'audit</p>
          <p class="text-xs text-text-tertiary mt-1">Les actions d'administration apparaîtront ici.</p>
        </div>

        <div v-if="pagination" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 border-t border-border/60 bg-surface-secondary/30">
          <p class="text-xs font-semibold text-text-tertiary tabular-nums">
            {{ pagination.from || 0 }} - {{ pagination.to || 0 }} sur {{ pagination.total || 0 }}
          </p>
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
import { computed, onMounted, ref } from 'vue';
import axios from 'axios';
import SuperAdminLayout from './SuperAdminLayout.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';

const logs = ref([]);
const loading = ref(true);
const error = ref('');
const pagination = ref(null);
const exporting = ref(false);

const filters = ref({
  search: '',
  method: '',
  status_code: '',
  date_from: '',
  date_to: '',
});

const methodOptions = [
  { value: '', label: 'Toutes méthodes' },
  { value: 'GET', label: 'GET' },
  { value: 'POST', label: 'POST' },
  { value: 'PUT', label: 'PUT' },
  { value: 'PATCH', label: 'PATCH' },
  { value: 'DELETE', label: 'DELETE' },
];

let debounceTimer = null;
function debouncedSearch() {
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => fetchLogs(1), 300);
}

function formatDate(date) {
  if (!date) return '—';
  return new Date(date).toLocaleDateString('fr-FR', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function methodClass(method) {
  const m = String(method || '').toUpperCase();
  if (m === 'GET') return 'admin-pill-info';
  if (m === 'POST') return 'admin-pill-success';
  if (m === 'PUT' || m === 'PATCH') return 'admin-pill-warning';
  if (m === 'DELETE') return 'admin-pill-danger';
  return 'admin-pill-neutral';
}

function statusClass(code) {
  const n = Number(code);
  if (n >= 200 && n < 300) return 'admin-pill-success';
  if (n >= 300 && n < 400) return 'admin-pill-info';
  if (n >= 400 && n < 500) return 'admin-pill-warning';
  if (n >= 500) return 'admin-pill-danger';
  return 'admin-pill-neutral';
}

async function fetchLogs(page = 1) {
  loading.value = true;
  error.value = '';
  try {
    const params = { page, per_page: 25 };
    if (filters.value.search) params.search = filters.value.search;
    if (filters.value.method) params.method = filters.value.method;
    if (filters.value.status_code) params.status_code = filters.value.status_code;
    if (filters.value.date_from) params.date_from = filters.value.date_from;
    if (filters.value.date_to) params.date_to = filters.value.date_to;

    const { data } = await axios.get('/admin/audit-logs', { params });
    logs.value = data.data || [];
    pagination.value = {
      ...data,
      prev_page_url: data.prev_page_url,
      next_page_url: data.next_page_url,
    };
  } catch (err) {
    error.value = err.response?.data?.message || "Impossible de charger le journal d'audit.";
  } finally {
    loading.value = false;
  }
}

function goToPage(page) {
  if (page < 1 || page > (pagination.value?.last_page || 1)) return;
  fetchLogs(page);
}

async function exportCsv() {
  exporting.value = true;
  try {
    const params = {};
    if (filters.value.search) params.search = filters.value.search;
    if (filters.value.method) params.method = filters.value.method;
    if (filters.value.status_code) params.status_code = filters.value.status_code;
    if (filters.value.date_from) params.date_from = filters.value.date_from;
    if (filters.value.date_to) params.date_to = filters.value.date_to;

    const res = await axios.get('/admin/audit-logs/export', { params, responseType: 'blob' });
    const url = window.URL.createObjectURL(new Blob([res.data], { type: 'text/csv' }));
    const a = document.createElement('a');
    a.href = url;
    a.download = `audit-admin-${new Date().toISOString().slice(0, 10)}.csv`;
    a.click();
    window.URL.revokeObjectURL(url);
  } catch (err) {
    error.value = err.response?.data?.message || "Erreur lors de l'export CSV.";
  } finally {
    exporting.value = false;
  }
}

onMounted(() => fetchLogs());
</script>
