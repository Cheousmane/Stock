<template>
  <AdminLayout>
    <div class="space-y-4">
      <BasePageHeader eyebrow="Ventes" :title="$t('page.pos_sessions.title')" :subtitle="meta ? $t('page.pos_sessions.total_count', { count: meta.total }) : undefined">
        <template #actions>
          <BaseButton variant="ghost" size="sm" @click="fetchSessions(meta?.current_page)" title="Rafraîchir">
            <ArrowPathIcon class="w-4 h-4" />
          </BaseButton>
        </template>
      </BasePageHeader>

      <div v-if="meta" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="rounded-xl border border-border bg-surface px-4 py-3">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.pos_sessions.kpi_total_sales') }}</p>
          <p class="mt-1 text-lg font-black tabular-nums text-text-primary">{{ formatXof(pageTotalSales) }}</p>
        </div>
        <div class="rounded-xl border border-border bg-surface px-4 py-3">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.pos_sessions.kpi_open_sessions') }}</p>
          <p class="mt-1 text-lg font-black tabular-nums" :class="openSessionsCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-text-primary'">{{ openSessionsCount }}</p>
        </div>
        <div class="rounded-xl border border-border bg-surface px-4 py-3">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.pos_sessions.kpi_cash_gap') }}</p>
          <p class="mt-1 text-lg font-black tabular-nums" :class="pageGapTotal !== 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'">{{ formatXof(pageGapTotal) }}</p>
        </div>
      </div>

      <div class="pro-filterbar">
        <BaseInput v-model="search" :placeholder="$t('page.pos_sessions.search_placeholder')" clearable size="sm" class="flex-1 max-w-xs" />
        <BaseSelect v-model="statusFilter" :options="[
          { value: '', label: $t('page.pos_sessions.all_statuses') },
          { value: 'open', label: $t('page.pos_sessions.open') },
          { value: 'closed', label: $t('page.pos_sessions.closed') },
        ]" size="sm" class="w-40" />
        <BaseSelect v-model="perPage" :options="[
          { value: 10, label: '10 / page' },
          { value: 20, label: '20 / page' },
          { value: 50, label: '50 / page' },
          { value: 100, label: '100 / page' },
        ]" size="sm" class="w-28" />
        <button v-if="hasActiveFilters" @click="resetFilters" class="pro-filter-clear">{{ $t('common.clear_filters') }}</button>
      </div>

      <template v-if="loading">
        <BaseSkeleton :count="6" />
      </template>
      <template v-else-if="sessions.length === 0">
        <BaseEmptyState :title="$t('page.pos_sessions.title')" :description="hasActiveFilters ? $t('page.pos_sessions.no_results') : $t('page.pos_sessions.empty')">
          <button v-if="hasActiveFilters" @click="resetFilters" class="text-sm text-primary-600">{{ $t('common.clear_filters') }}</button>
        </BaseEmptyState>
      </template>
      <template v-else>
        <BaseTable
          :columns="[
            { key: 'user', label: $t('page.pos_sessions.user'), sortable: false },
            { key: 'status', label: $t('page.pos_sessions.status'), sortable: false, align: 'center' },
            { key: 'opened_at', label: $t('page.pos_sessions.opening'), sortable: false },
            { key: 'closed_at', label: $t('page.pos_sessions.closing'), sortable: false },
            { key: 'opening_cash_xof', label: $t('page.pos_sessions.opening_cash'), sortable: false, align: 'right' },
            { key: 'sales_count', label: $t('page.pos_sessions.sales_count'), sortable: false, align: 'right' },
            { key: 'total', label: $t('page.pos_sessions.total'), sortable: false, align: 'right' },
            { key: 'difference', label: $t('page.pos_sessions.cash_difference'), sortable: false, align: 'right' },
          ]"
          :rows="sessions"
          :hover="true"
        >
          <template #cell-user="{ row }">
            <span class="text-sm font-medium text-text-primary">{{ row.user?.name || '—' }}</span>
          </template>
          <template #cell-status="{ row }">
            <div class="flex justify-center">
              <BaseBadge :variant="row.status === 'open' ? 'success' : 'default'" size="xs" :dot="true">
                {{ row.status === 'open' ? $t('page.pos_sessions.open') : $t('page.pos_sessions.closed') }}
              </BaseBadge>
            </div>
          </template>
          <template #cell-opened_at="{ row }">
            <span class="text-sm text-text-tertiary">{{ formatDate(row.opened_at) }}</span>
          </template>
          <template #cell-closed_at="{ row }">
            <span class="text-sm text-text-tertiary">{{ row.closed_at ? formatDate(row.closed_at) : '—' }}</span>
          </template>
          <template #cell-opening_cash_xof="{ row }">
            <span class="text-sm tabular-nums text-text-primary">{{ formatXof(row.opening_cash_xof) }}</span>
          </template>
          <template #cell-sales_count="{ row }">
            <span class="text-sm tabular-nums text-text-primary">{{ row.sales_count ?? 0 }}</span>
          </template>
          <template #cell-total="{ row }">
            <span class="text-sm font-medium tabular-nums text-text-primary">{{ formatXof(row.sales_sum_total_xof ?? 0) }}</span>
          </template>
          <template #cell-difference="{ row }">
            <span v-if="row.cash_difference_xof !== null && row.cash_difference_xof !== undefined"
              class="inline-flex items-center px-2 py-0.5 rounded-md text-sm tabular-nums font-bold"
              :class="row.cash_difference_xof === 0
                ? 'text-emerald-700 dark:text-emerald-400 bg-emerald-500/10'
                : 'text-red-700 dark:text-red-400 bg-red-500/10 ring-1 ring-red-500/20'">
              {{ row.cash_difference_xof > 0 ? '+' : '' }}{{ formatXof(row.cash_difference_xof) }}
            </span>
            <span v-else class="text-sm text-text-tertiary">—</span>
          </template>
          <template #actions="{ row }">
            <div class="flex items-center justify-end gap-1">
              <button v-if="row.status === 'open'" @click.stop="openCloseSession(row)" class="px-2 py-1.5 text-[11px] font-bold text-rose-600 hover:bg-rose-500/10 rounded-lg transition-colors whitespace-nowrap">
                {{ $t('page.pos_sessions.force_close') }}
              </button>
              <button @click.stop="viewSession(row)" class="p-1.5 text-text-tertiary hover:text-text-primary hover:bg-surface-tertiary rounded-lg transition-colors" :title="$t('page.pos_sessions.view_detail')">
                <span class="text-text-tertiary"><ChevronDownIcon :class="['w-4 h-4', selectedSessionId === row.id ? 'rotate-180' : '']" /></span>
              </button>
            </div>
          </template>
        </BaseTable>

        <BasePagination
          v-if="meta && meta.last_page > 1"
          :current-page="meta.current_page"
          :last-page="meta.last_page"
          :total="meta.total"
          :per-page="meta.per_page"
          @change="changePage"
        />
      </template>

      <BaseCard v-if="selectedSession" padding="none">
        <div class="px-4 py-3 bg-surface-secondary border-b border-border flex items-center justify-between gap-3">
          <h3 class="text-sm font-semibold text-text-primary">
            {{ $t('page.pos_sessions.sales_detail', { user: selectedSession.user?.name || '—' }) }}
            <span class="font-normal text-text-tertiary">· {{ formatDate(selectedSession.opened_at) }}</span>
          </h3>
          <div class="flex items-center gap-3">
            <span class="text-sm text-text-tertiary">{{ $t('page.pos_sessions.sales_count_label', { count: selectedSales?.length || 0 }) }}</span>
            <button @click="printSelectedSession" class="text-xs font-semibold text-[var(--dash-accent)] hover:underline">{{ $t('page.pos_sessions.print_report') }}</button>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead>
              <tr class="bg-surface-secondary/50 border-b border-border">
                <th class="px-4 py-2 text-xs font-semibold text-left text-text-tertiary uppercase">{{ $t('page.pos_sessions.receipt') }}</th>
                <th class="px-4 py-2 text-xs font-semibold text-left text-text-tertiary uppercase">{{ $t('page.pos_sessions.date') }}</th>
                <th class="px-4 py-2 text-xs font-semibold text-left text-text-tertiary uppercase">{{ $t('page.pos_sessions.customer') }}</th>
                <th class="px-4 py-2 text-xs font-semibold text-left text-text-tertiary uppercase">{{ $t('page.pos_sessions.payment') }}</th>
                <th class="px-4 py-2 text-xs font-semibold text-right text-text-tertiary uppercase">{{ $t('page.pos_sessions.total') }}</th>
                <th class="px-4 py-2 text-xs font-semibold text-right text-text-tertiary uppercase">{{ $t('page.pos_sessions.paid') }}</th>
                <th class="px-4 py-2 text-xs font-semibold text-right text-text-tertiary uppercase">{{ $t('page.pos_sessions.change') }}</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border">
              <tr v-for="sale in selectedSales" :key="sale.id" class="hover:bg-surface-tertiary/50">
                <td class="px-4 py-2 text-sm font-mono text-text-primary">{{ sale.receipt_number }}</td>
                <td class="px-4 py-2 text-sm text-text-tertiary">{{ formatDate(sale.created_at) }}</td>
                <td class="px-4 py-2 text-sm text-text-tertiary">{{ sale.customer?.name || '—' }}</td>
                <td class="px-4 py-2 text-sm text-text-tertiary">{{ paymentLabel(sale.payment_method) }}</td>
                <td class="px-4 py-2 text-sm text-right tabular-nums text-text-primary">{{ formatXof(sale.total_xof) }}</td>
                <td class="px-4 py-2 text-sm text-right tabular-nums text-text-primary">{{ formatXof(sale.amount_paid_xof) }}</td>
                <td class="px-4 py-2 text-sm text-right tabular-nums text-text-tertiary">{{ formatXof(sale.change_returned_xof) }}</td>
              </tr>
              <tr v-if="!selectedSales?.length">
                <td colspan="7" class="px-4 py-4 text-center text-sm text-text-tertiary">{{ $t('page.pos_sessions.no_sales') }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </BaseCard>

      <BaseModal v-model="showCloseModal" :title="$t('page.pos_sessions.force_close')" size="sm">
        <div class="space-y-4">
          <p class="text-sm text-text-secondary">
            {{ closeTarget?.user?.name || '—' }} — {{ closeTarget ? formatDate(closeTarget.opened_at) : '' }}
          </p>
          <div>
            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-text-tertiary mb-1.5">{{ $t('page.pos.count_cash') }}</label>
            <input v-model.number="closingCashCount" type="number" min="0" class="w-full px-4 py-3 border border-border rounded-xl text-lg font-black tabular-nums text-text-primary bg-surface focus:border-[var(--dash-accent)] focus:ring-2 focus:ring-emerald-500/10 outline-none" />
          </div>
          <p class="text-xs text-text-tertiary">{{ $t('page.pos_sessions.force_close_note') }}</p>
          <div class="flex justify-end gap-2">
            <BaseButton variant="ghost" @click="showCloseModal = false">{{ $t('common.cancel') }}</BaseButton>
            <BaseButton variant="primary" :loading="closingSession" @click="confirmCloseSession">{{ $t('page.pos.close_btn') }}</BaseButton>
          </div>
        </div>
      </BaseModal>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import AdminLayout from '../../Components/AdminLayout.vue';
import BaseBadge from '../../Components/ui/BaseBadge.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseCard from '../../Components/ui/BaseCard.vue';
import BaseEmptyState from '../../Components/ui/BaseEmptyState.vue';
import BaseInput from '../../Components/ui/BaseInput.vue';
import BaseModal from '../../Components/ui/BaseModal.vue';
import BasePageHeader from '../../Components/ui/BasePageHeader.vue';
import BasePagination from '../../Components/ui/BasePagination.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';
import BaseSkeleton from '../../Components/ui/BaseSkeleton.vue';
import BaseTable from '../../Components/ui/BaseTable.vue';
import { ChevronDownIcon, ArrowPathIcon } from '@heroicons/vue/24/outline';

const { t: $t } = useI18n();

const loading = ref(true);
const sessions = ref([]);
const meta = ref(null);
const search = ref('');
const statusFilter = ref('');
const perPage = ref(20);
const selectedSessionId = ref(null);
const selectedSession = ref(null);
const selectedSales = ref(null);
const closeTarget = ref(null);
const showCloseModal = ref(false);
const closingCashCount = ref(0);
const closingSession = ref(false);
let debounceTimer = null;

const hasActiveFilters = computed(() => search.value || statusFilter.value);
const pageTotalSales = computed(() => sessions.value.reduce((sum, s) => sum + (Number(s.sales_sum_total_xof) || 0), 0));
const openSessionsCount = computed(() => sessions.value.filter((s) => s.status === 'open').length);
const pageGapTotal = computed(() => sessions.value.reduce((sum, s) => sum + (Number(s.cash_difference_xof) || 0), 0));

function formatDate(d) {
  if (!d) return '—';
  return new Date(d).toLocaleDateString('fr-FR', {
    day: '2-digit', month: 'short', year: 'numeric',
    hour: '2-digit', minute: '2-digit',
  });
}

function formatXof(v) {
  return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF', maximumFractionDigits: 0 }).format(v || 0);
}

function paymentLabel(method) {
  const labels = { cash: $t('page.pos.pay_cash'), card: $t('page.pos.card_tpe'), mobile_money: $t('page.pos.pay_mobile') };
  return labels[method] || method;
}

async function fetchSessions(page = 1) {
  loading.value = true;
  try {
    const params = { page, per_page: perPage.value };
    if (search.value) params.search = search.value;
    if (statusFilter.value) params.status = statusFilter.value;
    const { data } = await axios.get('/pos/sessions', { params });
    sessions.value = data.data ?? [];
    meta.value = {
      current_page: data.current_page,
      last_page: data.last_page,
      per_page: data.per_page,
      total: data.total,
    };
  } catch {
    sessions.value = [];
    meta.value = null;
  } finally {
    loading.value = false;
  }
}

function changePage(page) {
  fetchSessions(page);
}

function resetFilters() {
  search.value = '';
  statusFilter.value = '';
}

watch([search, statusFilter, perPage], () => {
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => fetchSessions(), 300);
});

async function viewSession(session) {
  if (selectedSessionId.value === session.id) {
    selectedSessionId.value = null;
    selectedSession.value = null;
    selectedSales.value = null;
    return;
  }
  selectedSessionId.value = session.id;
  selectedSession.value = session;
  selectedSales.value = null;
  try {
    const { data } = await axios.get(`/pos/sessions/${session.id}`);
    selectedSales.value = data.data ?? [];
  } catch {
    selectedSales.value = [];
  }
}

function openCloseSession(session) {
  closeTarget.value = session;
  closingCashCount.value = Number(session.opening_cash_xof || 0);
  showCloseModal.value = true;
}

async function confirmCloseSession() {
  if (!closeTarget.value || closingSession.value) return;
  closingSession.value = true;
  try {
    await axios.post(`/pos/session/${closeTarget.value.id}/close`, {
      closing_cash_xof: Number(closingCashCount.value || 0),
    });
    showCloseModal.value = false;
    closeTarget.value = null;
    await fetchSessions(meta.value?.current_page || 1);
  } catch (e) {
    window.alert(e.response?.data?.message || $t('common.error'));
  } finally {
    closingSession.value = false;
  }
}

function printSelectedSession() {
  if (!selectedSession.value) return;
  const s = selectedSession.value;
  const sales = selectedSales.value || [];
  const rows = sales.map((sale) => `
    <tr>
      <td>${sale.receipt_number || ''}</td>
      <td>${formatDate(sale.created_at)}</td>
      <td>${sale.customer?.name || '—'}</td>
      <td>${paymentLabel(sale.payment_method)}</td>
      <td style="text-align:right">${formatXof(sale.total_xof)}</td>
      <td style="text-align:right">${formatXof(sale.amount_paid_xof)}</td>
      <td style="text-align:right">${formatXof(sale.change_returned_xof)}</td>
    </tr>`).join('');
  const html = `<!doctype html><html><head><meta charset="utf-8"><title>Rapport session caisse</title>
  <style>body{font-family:Arial,sans-serif;padding:24px;color:#111}h1{font-size:18px;margin:0 0 8px}p{margin:2px 0;color:#444;font-size:13px}
  table{width:100%;border-collapse:collapse;margin-top:16px;font-size:12px}th,td{border-bottom:1px solid #ddd;padding:8px;text-align:left}th{font-size:11px;text-transform:uppercase;color:#555}</style>
  </head><body>
  <h1>Rapport de session caisse</h1>
  <p><strong>Caissier:</strong> ${s.user?.name || '—'}</p>
  <p><strong>Ouverture:</strong> ${formatDate(s.opened_at)}</p>
  <p><strong>Clôture:</strong> ${s.closed_at ? formatDate(s.closed_at) : '—'}</p>
  <p><strong>Total ventes:</strong> ${formatXof(s.sales_sum_total_xof ?? 0)}</p>
  <p><strong>Écart caisse:</strong> ${s.cash_difference_xof == null ? '—' : formatXof(s.cash_difference_xof)}</p>
  <table><thead><tr><th>Reçu</th><th>Date</th><th>Client</th><th>Paiement</th><th style="text-align:right">Total</th><th style="text-align:right">Payé</th><th style="text-align:right">Monnaie</th></tr></thead>
  <tbody>${rows || '<tr><td colspan="7" style="text-align:center;color:#666">Aucune vente</td></tr>'}</tbody></table>
  <script>window.onload=()=>{window.print();};<\/script></body></html>`;
  const w = window.open('', '_blank', 'width=900,height=700');
  if (!w) return;
  w.document.open();
  w.document.write(html);
  w.document.close();
}

onMounted(() => fetchSessions());

onBeforeUnmount(() => {
  if (debounceTimer) clearTimeout(debounceTimer);
});
</script>
