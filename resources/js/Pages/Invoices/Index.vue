<template>
  <AdminLayout>
    <div class="space-y-4">
      <BasePageHeader eyebrow="Ventes" :title="$t('page.invoices.title')" :subtitle="meta ? $t('page.invoices.total_count', { count: meta.total }) : undefined">
        <template #actions>
          <template v-if="!catalogIsEmpty">
            <BaseButton variant="secondary" size="sm" @click="exportExcel">
              <ArrowDownTrayIcon class="w-4 h-4" />{{ $t('common.export_excel') }}
            </BaseButton>
            <BaseButton variant="secondary" size="sm" @click="exportCsv">
              <ArrowDownTrayIcon class="w-4 h-4" />{{ $t('common.export_csv') }}
            </BaseButton>
          </template>
          <BaseButton variant="primary" size="sm" :to="{ name: 'InvoiceCreate' }">
            <PlusIcon class="w-4 h-4" />{{ $t('page.invoices.new') }}
          </BaseButton>
        </template>
      </BasePageHeader>

      <div v-if="!catalogIsEmpty" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="rounded-2xl border border-border bg-surface p-4">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.invoices.summary_total') }}</p>
          <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap" :class="summary.total_invoiced_xof > 0 ? 'text-text-primary' : 'text-text-tertiary'">{{ formatXOF(summary.total_invoiced_xof) }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-4">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.invoices.summary_collected') }}</p>
          <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap" :class="summary.total_paid_xof > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-text-tertiary'">{{ formatXOF(summary.total_paid_xof) }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-4">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.invoices.summary_due') }}</p>
          <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap" :class="summary.total_due_xof > 0 ? 'text-red-600 dark:text-red-400' : 'text-text-tertiary'">{{ formatXOF(summary.total_due_xof) }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-4">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.invoices.summary_overdue') }}</p>
          <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap" :class="summary.overdue_amount_xof > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-text-tertiary'">{{ formatXOF(summary.overdue_amount_xof) }}</p>
          <p class="mt-1 text-[11px] font-medium text-text-tertiary">{{ $t('page.invoices.overdue_count', { n: summary.overdue_count || 0 }) }}</p>
        </div>
      </div>

      <div v-if="!catalogIsEmpty || hasActiveFilters" class="pro-filterbar">
        <BaseInput v-model="search" :placeholder="$t('page.invoices.search_placeholder')" clearable size="sm" class="flex-1 sm:max-w-xs" />
        <BaseSelect v-model="periodFilter" :options="periodOptions" size="sm" class="w-40" />
        <BaseSelect v-model="statusFilter" :options="statusOptions" size="sm" class="w-44" />
        <BaseSelect v-model="customerFilter" :options="customerOptions" size="sm" class="w-48" />
        <BaseSelect v-model="perPage" :options="perPageOptions" size="sm" class="w-36" />
        <button v-if="hasActiveFilters" @click="resetFilters" class="pro-filter-clear">{{ $t('common.clear_filters') }}</button>
      </div>

      <div v-if="periodFilter === 'custom'" class="flex flex-wrap items-end gap-3">
        <div class="w-40">
          <BaseInput v-model="dateFrom" type="date" :label="$t('common.date_from')" size="sm" />
        </div>
        <div class="w-40">
          <BaseInput v-model="dateTo" type="date" :label="$t('common.date_to')" size="sm" />
        </div>
      </div>

      <div v-if="selectedIds.length > 0" class="pro-bulkbar">
        <span class="text-sm font-medium text-text-primary">{{ $t('page.invoices.n_selected', { n: selectedIds.length }) }}</span>
        <BaseButton v-if="can('delete_invoice')" variant="danger-ghost" size="xs" @click="bulkDelete">{{ $t('common.bulk_delete_drafts') }}</BaseButton>
        <BaseButton variant="ghost" size="xs" @click="selectedIds = []">{{ $t('common.deselect') }}</BaseButton>
      </div>

      <template v-if="loading">
        <BaseSkeleton :count="6" />
      </template>
      <template v-else-if="invoices.length === 0">
        <BaseEmptyState :icon="DocumentTextIcon" :title="hasActiveFilters ? $t('page.invoices.no_results_title') : $t('page.invoices.no_invoices')" :description="hasActiveFilters ? $t('page.invoices.no_results') : $t('page.invoices.empty')">
          <BaseButton v-if="!hasActiveFilters" variant="primary" size="sm" :to="{ name: 'InvoiceCreate' }">
            <PlusIcon class="w-4 h-4" />{{ $t('page.invoices.create_first') }}
          </BaseButton>
          <button v-else @click="resetFilters" class="text-sm font-semibold text-[var(--dash-accent)] hover:underline">{{ $t('common.clear_filters') }}</button>
        </BaseEmptyState>
      </template>
      <template v-else>
        <BaseTable
          :columns="[
            { key: 'number', label: $t('page.invoices.number'), sortable: true },
            { key: 'customer_name', label: $t('page.invoices.customer'), class: 'hidden md:table-cell' },
            { key: 'issue_date', label: $t('page.invoices.date'), sortable: true, class: 'hidden lg:table-cell whitespace-nowrap' },
            { key: 'due_date', label: $t('page.invoices.due_date'), sortable: true, class: 'hidden xl:table-cell whitespace-nowrap' },
            { key: 'total_xof', label: $t('invoice.total'), sortable: true, align: 'right', class: 'whitespace-nowrap' },
            { key: 'balance_due_xof', label: $t('page.invoices.balance_due'), sortable: true, align: 'right', class: 'hidden sm:table-cell whitespace-nowrap' },
            { key: 'status', label: $t('page.invoices.status'), sortable: true, align: 'center', class: 'hidden sm:table-cell' },
          ]"
          :rows="invoices"
          :sort-by="sortBy"
          :sort-order="sortOrder"
          @sort="toggleSort"
          clickable
          @row-click="viewInvoice"
          selectable
          :selected-ids="selectedIds"
          @update:selected-ids="selectedIds = $event"
        >
          <template #cell-number="{ row }">
            <p class="text-sm font-semibold text-text-primary whitespace-nowrap">{{ row.number }}</p>
          </template>
          <template #cell-customer_name="{ row }">
            <div class="flex items-center gap-2 min-w-0">
              <div class="flex-shrink-0 w-8 h-8 rounded-lg border border-border bg-surface-secondary flex items-center justify-center">
                <span class="text-[10px] font-extrabold text-text-tertiary">{{ initials(row.customer?.name) }}</span>
              </div>
              <span class="text-sm text-text-secondary truncate max-w-[180px]">{{ row.customer?.name || '—' }}</span>
            </div>
          </template>
          <template #cell-issue_date="{ row }">
            <span class="text-sm text-text-secondary whitespace-nowrap">{{ formatDate(row.issue_date) }}</span>
          </template>
          <template #cell-due_date="{ row }">
            <span class="text-sm whitespace-nowrap" :class="isOverdue(row) ? 'text-red-600 dark:text-red-400 font-medium' : 'text-text-secondary'">
              {{ formatDate(row.due_date) }}
            </span>
          </template>
          <template #cell-total_xof="{ row }">
            <span class="text-sm font-medium text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(row.total_xof) }}</span>
          </template>
          <template #cell-balance_due_xof="{ row }">
            <span class="text-sm tabular-nums whitespace-nowrap" :class="Number(row.balance_due_xof) > 0 ? 'font-semibold text-red-600 dark:text-red-400' : 'font-normal text-text-tertiary'">
              {{ formatXOF(row.balance_due_xof) }}
            </span>
          </template>
          <template #cell-status="{ row }">
            <BaseBadge :variant="statusVariant(row.status)" dot>
              {{ $t(statusLabel(row.status)) }}
            </BaseBadge>
          </template>
          <template #actions="{ row }">
            <div class="flex items-center gap-1">
              <button
                v-if="Number(row.balance_due_xof) > 0 && row.status !== 'cancelled'"
                @click.stop="viewInvoice(row)"
                class="inline-flex h-10 items-center justify-center rounded-xl px-2 text-xs font-semibold text-[var(--dash-accent)] hover:bg-[var(--dash-accent)]/10 transition-colors whitespace-nowrap"
                :title="$t('page.invoices.collect')"
              >
                {{ $t('page.invoices.collect') }}
              </button>
              <BaseDropdown align="right">
                <template #default="{ toggle }">
                  <button @click.stop="toggle" class="inline-flex h-10 w-10 items-center justify-center text-text-tertiary hover:text-text-primary hover:bg-surface-secondary rounded-xl transition-colors">
                    <EllipsisVerticalIcon class="w-4 h-4" />
                  </button>
                </template>
                <template #menu>
                  <router-link :to="{ name: 'InvoiceShow', params: { id: row.id } }" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <EyeIcon class="w-4 h-4 text-text-tertiary" />{{ $t('common.view') }}
                  </router-link>
                  <router-link v-if="row.status === 'draft'" :to="{ name: 'InvoiceEdit', params: { id: row.id } }" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <PencilIcon class="w-4 h-4 text-text-tertiary" />{{ $t('common.edit') }}
                  </router-link>
                  <button @click="downloadPdf(row)" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <ArrowDownTrayIcon class="w-4 h-4 text-text-tertiary" />{{ $t('page.invoices.download_pdf') }}
                  </button>
                  <a v-if="row.customer?.phone && Number(row.balance_due_xof) > 0" :href="whatsAppReminder(row)" target="_blank" rel="noopener" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <ChatBubbleOvalLeftEllipsisIcon class="w-4 h-4 text-emerald-600" />{{ $t('page.invoices.whatsapp_reminder') }}
                  </a>
                  <hr class="my-1 border-border" />
                  <button v-if="row.status !== 'cancelled' && row.status !== 'paid'" @click="confirmCancel(row)" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-amber-700 hover:bg-amber-50 dark:hover:bg-amber-500/10 transition-colors">
                    <XCircleIcon class="w-4 h-4" />{{ $t('page.invoices.cancel_invoice') }}
                  </button>
                  <button v-if="can('delete_invoice') && row.status === 'draft'" @click="confirmDelete(row)" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                    <TrashIcon class="w-4 h-4" />{{ $t('common.delete') }}
                  </button>
                </template>
              </BaseDropdown>
            </div>
          </template>
        </BaseTable>
        <BasePagination
          v-if="meta && meta.total > 0"
          :current-page="meta.current_page"
          :last-page="meta.last_page"
          :total="meta.total"
          :per-page="perPage"
          @change="changePage"
        />
      </template>
    </div>

    <BaseModal v-model="deleteTarget" :title="$t('common.confirm_delete')" size="sm">
      <p class="text-sm text-text-secondary">{{ $t('page.invoices.delete_confirm', { number: deleteTarget?.number }) }}</p>
      <template #footer>
        <BaseButton variant="ghost" @click="deleteTarget = null">{{ $t('common.cancel') }}</BaseButton>
        <BaseButton variant="danger" @click="executeDelete()">{{ $t('common.delete') }}</BaseButton>
      </template>
    </BaseModal>

    <BaseModal v-model="cancelTarget" :title="$t('page.invoices.cancel_invoice')" size="sm">
      <p class="text-sm text-text-secondary">{{ $t('page.invoices.cancel_confirm', { number: cancelTarget?.number }) }}</p>
      <template #footer>
        <BaseButton variant="ghost" @click="cancelTarget = null">{{ $t('common.cancel') }}</BaseButton>
        <BaseButton variant="danger" :loading="cancelling" @click="executeCancel()">{{ $t('page.invoices.cancel_invoice') }}</BaseButton>
      </template>
    </BaseModal>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, watch, onMounted, inject, onBeforeUnmount } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';
import { toastApiError } from '../../utils/api';
import { usePermissions } from '../../composables/usePermissions';
import { usePersistedFilters } from '../../composables/usePersistedFilters';
import { useI18n } from 'vue-i18n';
import AdminLayout from '../../Components/AdminLayout.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseBadge from '../../Components/ui/BaseBadge.vue';
import BaseInput from '../../Components/ui/BaseInput.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';
import BaseTable from '../../Components/ui/BaseTable.vue';
import BasePagination from '../../Components/ui/BasePagination.vue';
import BaseSkeleton from '../../Components/ui/BaseSkeleton.vue';
import BaseEmptyState from '../../Components/ui/BaseEmptyState.vue';
import BasePageHeader from '../../Components/ui/BasePageHeader.vue';
import BaseDropdown from '../../Components/ui/BaseDropdown.vue';
import BaseModal from '../../Components/ui/BaseModal.vue';
import {
  PlusIcon, ArrowDownTrayIcon, TrashIcon, EyeIcon, PencilIcon,
  EllipsisVerticalIcon, DocumentTextIcon, ChatBubbleOvalLeftEllipsisIcon, XCircleIcon,
} from '@heroicons/vue/24/outline';

const { can } = usePermissions();
const { t: $t } = useI18n();
const router = useRouter();
const showToast = inject('showToast');

const invoices = ref([]);
const loading = ref(true);
const search = ref('');
const statusFilter = ref('');
const customerFilter = ref('');
const periodFilter = ref('');
const dateFrom = ref('');
const dateTo = ref('');
const perPage = ref(25);
const meta = ref(null);
const summary = ref({ total_invoiced_xof: 0, total_paid_xof: 0, total_due_xof: 0, overdue_count: 0, overdue_amount_xof: 0 });
const sortBy = ref('issue_date');
const sortOrder = ref('desc');
const selectedIds = ref([]);
const deleteTarget = ref(null);
const cancelTarget = ref(null);
const cancelling = ref(false);
const customers = ref([]);
let debounceTimer = null;
let suppressFilterWatch = true;

const { restore: restoreFilters, persist: persistFilters } = usePersistedFilters('invoices.index', {
  search, statusFilter, customerFilter, periodFilter, dateFrom, dateTo, perPage, sortBy, sortOrder,
});
restoreFilters();
persistFilters();
suppressFilterWatch = false;

const statusMap = {
  draft: { variant: 'default', label: 'status.draft' },
  sent: { variant: 'info', label: 'status.sent' },
  partial: { variant: 'warning', label: 'status.partial' },
  paid: { variant: 'success', label: 'status.paid' },
  cancelled: { variant: 'danger', label: 'status.cancelled' },
  overdue: { variant: 'danger', label: 'status.overdue' },
};

function statusVariant(s) { return statusMap[s]?.variant || 'default'; }
function statusLabel(s) { return statusMap[s]?.label || s; }

const periodOptions = computed(() => [
  { value: '', label: $t('page.invoices.period_all') },
  { value: 'today', label: $t('page.invoices.period_today') },
  { value: '7d', label: $t('page.invoices.period_7d') },
  { value: 'month', label: $t('page.invoices.period_month') },
  { value: 'custom', label: $t('page.invoices.period_custom') },
]);

const statusOptions = computed(() => [
  { value: '', label: $t('page.invoices.all_statuses') },
  { value: 'draft', label: $t('status.draft') },
  { value: 'sent', label: $t('status.sent') },
  { value: 'partial', label: $t('status.partial') },
  { value: 'paid', label: $t('status.paid') },
  { value: 'overdue', label: $t('status.overdue') },
  { value: 'cancelled', label: $t('status.cancelled') },
]);

const perPageOptions = computed(() => [
  { value: 10, label: '10 / page' },
  { value: 25, label: '25 / page' },
  { value: 50, label: '50 / page' },
  { value: 100, label: '100 / page' },
]);

const customerOptions = computed(() => [
  { value: '', label: $t('page.invoices.all_customers') },
  ...customers.value.map((c) => ({ value: String(c.id), label: c.name })),
]);

const hasActiveFilters = computed(() => !!(search.value || statusFilter.value || customerFilter.value || periodFilter.value || dateFrom.value || dateTo.value));
const catalogIsEmpty = computed(() => !hasActiveFilters.value && (meta.value?.total ?? 0) === 0);

function initials(name) {
  return String(name || '').split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w.charAt(0).toUpperCase()).join('') || '?';
}

function formatXOF(amount) {
  return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(amount) || 0)} FCFA`;
}

function formatDate(value) {
  if (!value) return '—';
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return '—';
  return new Intl.DateTimeFormat('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(d);
}

function isOverdue(row) {
  if (!row.due_date || row.status === 'paid' || row.status === 'cancelled') return false;
  const due = new Date(row.due_date);
  if (Number.isNaN(due.getTime())) return false;
  const today = new Date();
  today.setHours(0, 0, 0, 0);
  due.setHours(0, 0, 0, 0);
  return due < today && Number(row.balance_due_xof) > 0;
}

function computeDateRange() {
  const today = new Date();
  const iso = (d) => d.toISOString().slice(0, 10);
  if (periodFilter.value === 'today') return { date_from: iso(today), date_to: iso(today) };
  if (periodFilter.value === '7d') {
    const from = new Date(today); from.setDate(from.getDate() - 6);
    return { date_from: iso(from), date_to: iso(today) };
  }
  if (periodFilter.value === 'month') {
    const from = new Date(today.getFullYear(), today.getMonth(), 1);
    return { date_from: iso(from), date_to: iso(today) };
  }
  if (periodFilter.value === 'custom') return { date_from: dateFrom.value || undefined, date_to: dateTo.value || undefined };
  return {};
}

function buildParams(page = 1) {
  const params = {
    page,
    per_page: perPage.value,
    sort_by: sortBy.value,
    sort_order: sortOrder.value,
    ...computeDateRange(),
  };
  if (search.value) params.search = search.value;
  if (statusFilter.value) params.status = statusFilter.value;
  if (customerFilter.value) params.customer_id = customerFilter.value;
  return params;
}

async function fetchInvoices(page = 1) {
  loading.value = true;
  try {
    const { data } = await axios.get('/invoices', { params: buildParams(page) });
    invoices.value = data.data ?? [];
    meta.value = data.meta ?? null;
  } catch (err) {
    toastApiError(err, showToast, $t, 'common.load_error');
  } finally {
    loading.value = false;
  }
}

async function fetchSummary() {
  try {
    const { data } = await axios.get('/invoices/summary');
    summary.value = { ...summary.value, ...(data || {}) };
  } catch {
    // silent
  }
}

async function fetchCustomers() {
  try {
    const { data } = await axios.get('/customers', { params: { per_page: 100 } });
    customers.value = data.data ?? data ?? [];
  } catch {
    // silent
  }
}

function changePage(page) {
  fetchInvoices(page);
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function toggleSort(field) {
  if (sortBy.value === field) {
    sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortBy.value = field;
    sortOrder.value = field === 'issue_date' || field === 'due_date' || field === 'total_xof' || field === 'balance_due_xof' ? 'desc' : 'asc';
  }
  fetchInvoices(1);
}

function resetFilters() {
  search.value = '';
  statusFilter.value = '';
  customerFilter.value = '';
  periodFilter.value = '';
  dateFrom.value = '';
  dateTo.value = '';
}

watch([search, statusFilter, customerFilter, periodFilter, dateFrom, dateTo, perPage], () => {
  if (suppressFilterWatch) return;
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => fetchInvoices(), 300);
});

onMounted(() => {
  fetchInvoices();
  fetchSummary();
  fetchCustomers();
});

onBeforeUnmount(() => {
  if (debounceTimer) clearTimeout(debounceTimer);
});

function viewInvoice(inv) {
  router.push({ name: 'InvoiceShow', params: { id: inv.id } });
}

function exportName(ext) {
  const date = new Date().toISOString().slice(0, 10);
  return `${$t('page.invoices.title')}_${date}.${ext}`;
}

async function exportExcel() {
  try {
    const res = await axios.get('/exports/invoices', { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a'); a.href = url; a.download = exportName('xlsx');
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
  } catch { showToast($t('common.export_excel_unavailable'), 'error'); }
}

async function exportCsv() {
  try {
    const res = await axios.get('/exports/invoices/csv', { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a'); a.href = url; a.download = exportName('csv');
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
  } catch {
    const rows = invoices.value;
    if (rows.length === 0) return;
    const headers = ['N°', 'Client', 'Date', 'Échéance', 'Total', 'Reste dû', 'Statut'];
    const escape = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
    const csvRows = [headers.join(','), ...rows.map(r => [
      r.number, r.customer?.name, formatDate(r.issue_date), formatDate(r.due_date), r.total_xof, r.balance_due_xof, r.status
    ].map(escape).join(','))];
    const blob = new Blob(['\uFEFF' + csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a'); a.href = url; a.download = exportName('csv');
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
  }
}

async function downloadPdf(row) {
  try {
    const res = await axios.get(`/invoices/${row.id}/pdf`, { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([res.data], { type: 'application/pdf' }));
    const a = document.createElement('a'); a.href = url; a.download = `facture-${row.number || row.id}.pdf`;
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
  } catch (err) {
    toastApiError(err, showToast, $t, 'common.load_error');
  }
}

function whatsAppReminder(row) {
  const phone = String(row.customer?.phone || '').replace(/\D/g, '');
  const name = row.customer?.name || '';
  const amount = formatXOF(row.balance_due_xof || 0);
  const number = row.number || '';
  const msg = $t('page.invoices.reminder_message', { name, amount, number });
  return `https://wa.me/${phone}?text=${encodeURIComponent(msg)}`;
}

function confirmDelete(invoice) {
  deleteTarget.value = invoice;
}

async function executeDelete() {
  if (!deleteTarget.value) return;
  const id = deleteTarget.value.id;
  const currentPage = meta.value?.current_page || 1;
  deleteTarget.value = null;
  try {
    await axios.delete(`/invoices/${id}`);
    showToast($t('page.invoices.deleted'), 'success');
    const isLastItemOfLastPage = invoices.value.length === 1 && meta.value?.last_page > 1 && currentPage === meta.value.last_page;
    fetchInvoices(isLastItemOfLastPage ? currentPage - 1 : currentPage);
    fetchSummary();
  } catch (err) {
    toastApiError(err, showToast, $t, 'page.invoices.delete_error');
  }
}

async function bulkDelete() {
  if (!window.confirm($t('page.invoices.bulk_delete_confirm', { n: selectedIds.value.length }))) return;
  const currentPage = meta.value?.current_page || 1;
  try {
    const { data } = await axios.post('/invoices/bulk-delete', { ids: selectedIds.value });
    const deleted = Number(data?.deleted || 0);
    const blocked = Number(data?.blocked || 0);
    const msg = blocked > 0 ? $t('page.invoices.bulk_delete_partial', { deleted, blocked }) : $t('common.bulk_delete_success');
    showToast(msg, blocked > 0 ? 'warning' : 'success');
    selectedIds.value = [];
    fetchInvoices(currentPage);
    fetchSummary();
  } catch {
    showToast($t('common.bulk_delete_error'), 'error');
  }
}

function confirmCancel(invoice) {
  cancelTarget.value = invoice;
}

async function executeCancel() {
  if (!cancelTarget.value) return;
  cancelling.value = true;
  try {
    await axios.patch(`/invoices/${cancelTarget.value.id}/mark-as-cancelled`);
    showToast($t('page.invoices.cancelled_success'), 'success');
    cancelTarget.value = null;
    fetchInvoices(meta.value?.current_page || 1);
    fetchSummary();
  } catch (err) {
    toastApiError(err, showToast, $t, 'common.save_error');
  } finally {
    cancelling.value = false;
  }
}
</script>
