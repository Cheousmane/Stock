<template>
  <AdminLayout>
    <div class="space-y-4">
      <BasePageHeader eyebrow="Ventes" :title="$t('page.credit_notes.title')" :subtitle="$t('page.credit_notes.subtitle')">
        <template #actions>
          <template v-if="!catalogIsEmpty">
            <BaseButton variant="secondary" size="sm" @click="exportExcel">
              <ArrowDownTrayIcon class="w-4 h-4" />{{ $t('common.export_excel') }}
            </BaseButton>
            <BaseButton variant="secondary" size="sm" @click="exportCsv">
              <ArrowDownTrayIcon class="w-4 h-4" />{{ $t('common.export_csv') }}
            </BaseButton>
          </template>
          <BaseButton variant="primary" size="sm" :to="{ name: 'CreditNoteCreate' }">
            <PlusIcon class="w-4 h-4" />{{ $t('page.credit_notes.new') }}
          </BaseButton>
        </template>
      </BasePageHeader>

      <div v-if="!catalogIsEmpty" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="rounded-2xl border border-border bg-surface p-4">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.credit_notes.summary_month') }}</p>
          <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap" :class="summary.month_total_xof > 0 ? 'text-text-primary' : 'text-text-tertiary'">{{ formatXOF(summary.month_total_xof) }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-4">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.credit_notes.summary_refunded') }}</p>
          <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap" :class="summary.refunded_xof > 0 ? 'text-text-primary' : 'text-text-tertiary'">{{ formatXOF(summary.refunded_xof) }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-4">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.credit_notes.summary_outstanding') }}</p>
          <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap" :class="summary.outstanding_xof > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-text-tertiary'">{{ formatXOF(summary.outstanding_xof) }}</p>
        </div>
      </div>

      <div v-if="!catalogIsEmpty || hasActiveFilters" class="pro-filterbar">
        <BaseInput v-model="search" :placeholder="$t('page.credit_notes.search_placeholder')" clearable size="sm" class="flex-1 sm:max-w-xs" />
        <BaseSelect v-model="statusFilter" :options="statusOptions" size="sm" class="w-40" />
        <BaseSelect v-model="customerFilter" :options="customerOptions" size="sm" class="w-48" />
        <BaseSelect v-model="periodFilter" :options="periodOptions" size="sm" class="w-40" />
        <BaseSelect v-model="perPage" :options="perPageOptions" size="sm" class="w-36" />
        <button v-if="hasActiveFilters" @click="resetFilters" class="pro-filter-clear">{{ $t('common.clear_filters') }}</button>
      </div>
      <div v-if="periodFilter === 'custom'" class="flex flex-wrap items-end gap-3">
        <div class="w-40"><BaseInput v-model="dateFrom" type="date" :label="$t('common.date_from')" size="sm" /></div>
        <div class="w-40"><BaseInput v-model="dateTo" type="date" :label="$t('common.date_to')" size="sm" /></div>
      </div>

      <div v-if="selectedIds.length > 0" class="pro-bulkbar">
        <span class="text-sm font-medium text-text-primary">{{ $t('page.credit_notes.n_selected', { n: selectedIds.length }) }}</span>
        <BaseButton v-if="canDelete" variant="danger-ghost" size="xs" @click="bulkDelete">{{ $t('common.bulk_delete') }}</BaseButton>
        <BaseButton variant="ghost" size="xs" @click="selectedIds = []">{{ $t('common.deselect') }}</BaseButton>
      </div>

      <template v-if="loading">
        <BaseSkeleton :count="6" />
      </template>
      <template v-else-if="creditNotes.length === 0">
        <BaseEmptyState :title="hasActiveFilters ? $t('page.credit_notes.no_results_title') : $t('page.credit_notes.no_credit_notes')" :description="hasActiveFilters ? $t('page.credit_notes.no_results') : $t('page.credit_notes.empty')">
          <BaseButton v-if="!hasActiveFilters" variant="primary" size="sm" :to="{ name: 'CreditNoteCreate' }">
            <PlusIcon class="w-4 h-4" />{{ $t('page.credit_notes.new') }}
          </BaseButton>
          <button v-else @click="resetFilters" class="text-sm font-semibold text-[var(--dash-accent)] hover:underline">{{ $t('common.clear_filters') }}</button>
        </BaseEmptyState>
      </template>
      <template v-else>
        <BaseTable
          :columns="[
            { key: 'number', label: $t('page.credit_notes.number'), sortable: true },
            { key: 'issue_date', label: $t('page.credit_notes.date'), sortable: true, class: 'hidden sm:table-cell whitespace-nowrap' },
            { key: 'customer_name', label: $t('page.credit_notes.customer'), class: 'hidden md:table-cell' },
            { key: 'invoice_number', label: $t('page.credit_notes.linked_invoice'), class: 'hidden lg:table-cell whitespace-nowrap' },
            { key: 'notes', label: $t('page.credit_notes.reason'), class: 'hidden xl:table-cell' },
            { key: 'total_xof', label: $t('page.credit_notes.amount'), sortable: true, align: 'right', class: 'whitespace-nowrap' },
            { key: 'treatment', label: $t('page.credit_notes.treatment'), class: 'hidden lg:table-cell' },
            { key: 'status', label: $t('page.credit_notes.status'), sortable: true, align: 'center', class: 'hidden sm:table-cell' },
          ]"
          :rows="creditNotes"
          :sort-by="sortBy"
          :sort-order="sortOrder"
          @sort="toggleSort"
          clickable
          @row-click="(row) => $router.push({ name: 'CreditNoteShow', params: { id: row.id } })"
          selectable
          :selected-ids="selectedIds"
          @update:selected-ids="selectedIds = $event"
        >
          <template #cell-number="{ row }">
            <span class="text-sm font-semibold text-text-primary whitespace-nowrap">{{ row.number }}</span>
          </template>
          <template #cell-issue_date="{ row }">
            <span class="text-sm text-text-secondary whitespace-nowrap">{{ formatDate(row.issue_date) }}</span>
          </template>
          <template #cell-customer_name="{ row }">
            <span class="text-sm text-text-secondary">{{ row.customer?.name || '—' }}</span>
          </template>
          <template #cell-invoice_number="{ row }">
            <router-link v-if="row.invoice?.id" :to="{ name: 'InvoiceShow', params: { id: row.invoice.id } }" class="text-sm font-semibold text-[var(--dash-accent)] hover:underline whitespace-nowrap" @click.stop>
              {{ row.invoice?.number || '—' }}
            </router-link>
            <span v-else class="text-sm text-text-tertiary">—</span>
          </template>
          <template #cell-notes="{ row }">
            <span class="text-sm text-text-secondary truncate block max-w-[180px]">{{ row.notes || '—' }}</span>
          </template>
          <template #cell-total_xof="{ row }">
            <span class="text-sm font-semibold text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(row.total_xof) }}</span>
          </template>
          <template #cell-treatment="{ row }">
            <span class="text-sm text-text-secondary">{{ treatmentLabel(row) }}</span>
          </template>
          <template #cell-status="{ row }">
            <BaseBadge :variant="statusVariant(row.status)" dot>{{ statusLabel(row.status) }}</BaseBadge>
          </template>
          <template #actions="{ row }">
            <BaseDropdown align="right">
              <template #default="{ toggle }">
                <button @click.stop="toggle" class="inline-flex h-10 w-10 items-center justify-center text-text-tertiary hover:text-text-primary hover:bg-surface-secondary rounded-xl transition-colors">
                  <EllipsisVerticalIcon class="w-4 h-4" />
                </button>
              </template>
              <template #menu>
                <router-link :to="{ name: 'CreditNoteShow', params: { id: row.id } }" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                  <EyeIcon class="w-4 h-4 text-text-tertiary" />{{ $t('common.view') }}
                </router-link>
                <router-link v-if="row.status === 'draft'" :to="{ name: 'CreditNoteEdit', params: { id: row.id } }" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                  <PencilIcon class="w-4 h-4 text-text-tertiary" />{{ $t('common.edit') }}
                </router-link>
                <button v-if="canDelete && row.status === 'draft'" @click="confirmDelete(row)" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                  <TrashIcon class="w-4 h-4" />{{ $t('common.delete') }}
                </button>
              </template>
            </BaseDropdown>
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
      <p class="text-sm text-text-secondary">{{ $t('page.credit_notes.delete_confirm', { number: deleteTarget?.number }) }}</p>
      <template #footer>
        <BaseButton variant="ghost" @click="deleteTarget = null">{{ $t('common.cancel') }}</BaseButton>
        <BaseButton variant="danger" @click="executeDelete()">{{ $t('common.delete') }}</BaseButton>
      </template>
    </BaseModal>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, onMounted, inject, onBeforeUnmount, watch } from 'vue';
import axios from 'axios';
import { usePersistedFilters } from '../../composables/usePersistedFilters';
import { toastApiError } from '../../utils/api';
import { useI18n } from 'vue-i18n';
import AdminLayout from '../../Components/AdminLayout.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseInput from '../../Components/ui/BaseInput.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';
import BaseTable from '../../Components/ui/BaseTable.vue';
import BasePagination from '../../Components/ui/BasePagination.vue';
import BaseSkeleton from '../../Components/ui/BaseSkeleton.vue';
import BaseEmptyState from '../../Components/ui/BaseEmptyState.vue';
import BasePageHeader from '../../Components/ui/BasePageHeader.vue';
import BaseDropdown from '../../Components/ui/BaseDropdown.vue';
import BaseModal from '../../Components/ui/BaseModal.vue';
import BaseBadge from '../../Components/ui/BaseBadge.vue';
import { PlusIcon, ArrowDownTrayIcon, TrashIcon, EllipsisVerticalIcon, EyeIcon, PencilIcon } from '@heroicons/vue/24/outline';

const { t } = useI18n();
const showToast = inject('showToast', (msg) => alert(msg));

const creditNotes = ref([]);
const loading = ref(true);
const search = ref('');
const statusFilter = ref('');
const customerFilter = ref('');
const periodFilter = ref('');
const dateFrom = ref('');
const dateTo = ref('');
const perPage = ref(25);
const meta = ref(null);
const summary = ref({ month_total_xof: 0, refunded_xof: 0, outstanding_xof: 0 });
const sortBy = ref('issue_date');
const sortOrder = ref('desc');
const selectedIds = ref([]);
const deleteTarget = ref(null);
const customers = ref([]);
let debounceTimer = null;
let suppressFilterWatch = true;

const { restore: restoreFilters, persist: persistFilters } = usePersistedFilters('creditnotes.index', {
  search, statusFilter, customerFilter, periodFilter, dateFrom, dateTo, perPage, sortBy, sortOrder,
});
restoreFilters();
persistFilters();
suppressFilterWatch = false;

const canDelete = computed(() => {
  try { return JSON.parse(localStorage.getItem('user') || '{}').permissions?.includes('delete_credit_note'); } catch { return false; }
});

const hasActiveFilters = computed(() => !!(search.value || statusFilter.value || customerFilter.value || periodFilter.value || dateFrom.value || dateTo.value));
const catalogIsEmpty = computed(() => !hasActiveFilters.value && (meta.value?.total ?? 0) === 0);

const statusOptions = computed(() => [
  { value: '', label: t('page.credit_notes.all_statuses') },
  { value: 'draft', label: t('status.draft') },
  { value: 'validated', label: t('page.credit_notes.status_validated') },
  { value: 'refunded', label: t('status.refunded') },
]);
const customerOptions = computed(() => [{ value: '', label: t('page.invoices.all_customers') }, ...customers.value.map((c) => ({ value: String(c.id), label: c.name }))]);
const periodOptions = computed(() => [
  { value: '', label: t('page.invoices.period_all') },
  { value: 'month', label: t('page.invoices.period_month') },
  { value: '7d', label: t('page.invoices.period_7d') },
  { value: 'custom', label: t('page.invoices.period_custom') },
]);
const perPageOptions = [10,25,50,100].map((n) => ({ value: n, label: `${n} / page` }));

function formatXOF(amount) { return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(amount) || 0)} FCFA`; }
function formatDate(dateString) {
  if (!dateString) return '—';
  const d = new Date(dateString);
  if (Number.isNaN(d.getTime())) return '—';
  return new Intl.DateTimeFormat('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(d);
}
function statusLabel(status) {
  return ({ draft: t('status.draft'), validated: t('page.credit_notes.status_validated'), refunded: t('status.refunded') }[status] || status);
}
function statusVariant(status) {
  return ({ draft: 'default', validated: 'info', refunded: 'success' }[status] || 'default');
}
function treatmentLabel(row) {
  if (row.status === 'refunded') return t('page.credit_notes.treatment_refunded');
  if (row.status === 'validated') return t('page.credit_notes.treatment_applied');
  return t('page.credit_notes.treatment_draft');
}

function computeDateRange() {
  const today = new Date();
  const iso = (d) => d.toISOString().slice(0, 10);
  if (periodFilter.value === '7d') { const from = new Date(today); from.setDate(from.getDate()-6); return { date_from: iso(from), date_to: iso(today) }; }
  if (periodFilter.value === 'month') { const from = new Date(today.getFullYear(), today.getMonth(), 1); return { date_from: iso(from), date_to: iso(today) }; }
  if (periodFilter.value === 'custom') return { date_from: dateFrom.value || undefined, date_to: dateTo.value || undefined };
  return {};
}

function buildParams(page = 1) {
  const params = { page, per_page: perPage.value, sort_by: sortBy.value, sort_order: sortOrder.value, ...computeDateRange() };
  if (search.value) params.search = search.value;
  if (statusFilter.value) params.status = statusFilter.value;
  if (customerFilter.value) params.customer_id = customerFilter.value;
  return params;
}

async function fetchCreditNotes(page = 1) {
  loading.value = true;
  try {
    const { data } = await axios.get('/credit-notes', { params: buildParams(page) });
    creditNotes.value = data.data ?? [];
    meta.value = data.meta ?? null;
  } catch (err) {
    toastApiError(err, showToast, t, 'common.load_error');
  } finally {
    loading.value = false;
  }
}

async function fetchSummary() {
  try { const { data } = await axios.get('/credit-notes/summary'); summary.value = { ...summary.value, ...(data || {}) }; } catch {}
}
async function fetchCustomers() {
  try { const { data } = await axios.get('/customers', { params: { per_page: 100 } }); customers.value = data.data ?? data ?? []; } catch {}
}

function changePage(page) { fetchCreditNotes(page); window.scrollTo({ top: 0, behavior: 'smooth' }); }
function toggleSort(field) {
  if (sortBy.value === field) sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  else { sortBy.value = field; sortOrder.value = 'asc'; }
  fetchCreditNotes(1);
}
function resetFilters() { search.value=''; statusFilter.value=''; customerFilter.value=''; periodFilter.value=''; dateFrom.value=''; dateTo.value=''; }

watch([search, statusFilter, customerFilter, periodFilter, dateFrom, dateTo, perPage], () => {
  if (suppressFilterWatch) return;
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => fetchCreditNotes(), 300);
});

onMounted(() => { fetchCreditNotes(); fetchSummary(); fetchCustomers(); });
onBeforeUnmount(() => { if (debounceTimer) clearTimeout(debounceTimer); });

async function exportExcel() {
  try {
    const res = await axios.get('/exports/credit-notes', { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a'); a.href = url; a.download = `avoirs_${new Date().toISOString().slice(0,10)}.xlsx`;
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
  } catch { showToast(t('common.export_excel_unavailable'), 'error'); }
}
async function exportCsv() {
  try {
    const res = await axios.get('/exports/credit-notes/csv', { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a'); a.href = url; a.download = `avoirs_${new Date().toISOString().slice(0,10)}.csv`;
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
  } catch { showToast(t('common.export_csv_unavailable'), 'error'); }
}

function confirmDelete(cn) { deleteTarget.value = cn; }
async function executeDelete() {
  if (!deleteTarget.value) return;
  try {
    await axios.delete(`/credit-notes/${deleteTarget.value.id}`);
    showToast(t('page.credit_notes.deleted'), 'success');
    deleteTarget.value = null;
    selectedIds.value = [];
    fetchCreditNotes(meta.value?.current_page || 1);
    fetchSummary();
  } catch (err) { toastApiError(err, showToast, t, 'page.credit_notes.delete_error'); }
}

async function bulkDelete() {
  if (!confirm(t('common.bulk_delete_confirm', { n: selectedIds.value.length }))) return;
  try {
    await axios.post('/credit-notes/bulk-delete', { ids: selectedIds.value });
    showToast(t('common.bulk_delete_success'), 'success');
    selectedIds.value = [];
    fetchCreditNotes();
    fetchSummary();
  } catch { showToast(t('common.bulk_delete_error'), 'error'); }
}
</script>
