<template>
  <AdminLayout>
    <div class="space-y-4">
      <BasePageHeader eyebrow="Finance" :title="$t('page.payments.title')" :subtitle="$t('page.payments.subtitle')">
        <template #actions>
          <template v-if="!catalogIsEmpty">
            <BaseButton variant="secondary" size="sm" @click="exportExcel">
              <ArrowDownTrayIcon class="w-4 h-4" />{{ $t('common.export_excel') }}
            </BaseButton>
            <BaseButton variant="secondary" size="sm" @click="exportCsv">
              <ArrowDownTrayIcon class="w-4 h-4" />{{ $t('common.export_csv') }}
            </BaseButton>
          </template>
        </template>
      </BasePageHeader>

      <div v-if="!catalogIsEmpty" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="rounded-2xl border border-border bg-surface p-4">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.payments.today_total') }}</p>
          <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap" :class="summary.today_total_xof > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-text-tertiary'">{{ formatXOF(summary.today_total_xof) }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-4">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.payments.month_total') }}</p>
          <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap" :class="summary.month_total_xof > 0 ? 'text-text-primary' : 'text-text-tertiary'">{{ formatXOF(summary.month_total_xof) }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-4">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.payments.count_total') }}</p>
          <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap text-text-primary">{{ summary.count || 0 }}</p>
        </div>
      </div>

      <BaseCard :title="$t('page.payments.record_title')">
        <form @submit.prevent="recordPayment" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
          <BaseSelect v-model="paymentForm.invoice_id" :label="$t('page.payments.invoice')"
            :options="invoiceOptions"
            :placeholder="$t('page.payments.select_invoice')" required />
          <BaseInput v-model.number="paymentForm.amount_xof" type="number" min="1" :max="selectedInvoiceBalanceAmount || undefined" step="1"
            :label="$t('page.payments.amount_fcfa')" :hint="selectedInvoiceBalanceHint" required />
          <BaseSelect v-model="paymentForm.method" :label="$t('page.payments.method')" :options="methodOptions" required />
          <BaseInput v-model="paymentForm.payment_date" type="date" :label="$t('page.payments.date')" required />
          <div class="flex items-end">
            <BaseButton variant="primary" type="submit" :loading="paying" :disabled="!canSubmitPayment" class="w-full justify-center">{{ $t('page.payments.record_action') }}</BaseButton>
          </div>
        </form>
        <p v-if="overpaymentError" class="mt-2 text-xs font-medium text-red-600">{{ overpaymentError }}</p>
      </BaseCard>

      <div class="pro-filterbar">
        <BaseInput v-model="search" :placeholder="$t('page.payments.search_placeholder')" clearable size="sm" class="flex-1 max-w-xs" />
        <BaseSelect v-model="perPage" :options="perPageOptions" size="sm" class="w-36" />
        <button v-if="hasActiveFilters" @click="resetFilters" class="pro-filter-clear">{{ $t('common.clear_filters') }}</button>
      </div>

      <div v-if="selectedIds.length > 0" class="pro-bulkbar">
        <span class="text-sm font-medium text-text-primary">{{ $t('page.payments.n_selected', { n: selectedIds.length }) }}</span>
        <BaseButton v-if="can('delete_payment')" variant="danger-ghost" size="xs" @click="bulkDelete">{{ $t('common.bulk_delete') }}</BaseButton>
        <BaseButton variant="ghost" size="xs" @click="selectedIds = []">{{ $t('common.deselect') }}</BaseButton>
      </div>

      <template v-if="loading">
        <BaseSkeleton :count="6" />
      </template>
      <template v-else-if="payments.length === 0">
        <BaseEmptyState :title="$t('page.payments.no_payments')" :description="search ? $t('page.payments.no_results') : $t('page.payments.empty')">
          <button v-if="search" @click="resetFilters" class="text-sm text-primary-600">{{ $t('common.clear_filters') }}</button>
        </BaseEmptyState>
      </template>
      <template v-else>
        <BaseTable
          :columns="[
            { key: 'payment_date', label: $t('common.date'), sortable: true, class: 'whitespace-nowrap' },
            { key: 'customer_name', label: $t('page.payments.customer'), class: 'hidden md:table-cell' },
            { key: 'origin', label: $t('page.payments.origin'), class: 'hidden lg:table-cell' },
            { key: 'method', label: $t('page.payments.method'), sortable: true, class: 'hidden sm:table-cell' },
            { key: 'reference', label: $t('page.payments.reference'), class: 'hidden xl:table-cell' },
            { key: 'amount_xof', label: $t('common.amount'), sortable: true, align: 'right', class: 'whitespace-nowrap' },
            { key: 'status', label: $t('common.status'), class: 'hidden sm:table-cell' },
          ]"
          :rows="sortedPayments"
          :sort-by="sortBy"
          :sort-order="sortOrder"
          @sort="toggleSort"
          selectable
          :selected-ids="selectedIds"
          @update:selected-ids="selectedIds = $event"
        >
          <template #cell-payment_date="{ row }">
            <span class="text-sm text-text-secondary whitespace-nowrap">{{ formatDate(row.payment_date) }}</span>
          </template>
          <template #cell-customer_name="{ row }">
            <span class="text-sm text-text-secondary">{{ row.invoice?.customer?.name || row.customer?.name || '—' }}</span>
          </template>
          <template #cell-origin="{ row }">
            <div class="min-w-0">
              <router-link v-if="row.invoice?.id" :to="{ name: 'InvoiceShow', params: { id: row.invoice.id } }" class="text-sm font-semibold text-[var(--dash-accent)] hover:underline whitespace-nowrap" @click.stop>
                {{ row.invoice.number }}
              </router-link>
              <span v-else-if="row.pos_sale?.id || row.pos_sale_id" class="text-sm text-text-secondary whitespace-nowrap">
                {{ $t('page.payments.pos_sale') }}{{ row.pos_sale?.number ? ` ${row.pos_sale.number}` : '' }}
              </span>
              <span v-else class="text-sm text-text-tertiary">—</span>
            </div>
          </template>
          <template #cell-method="{ row }">
            <BaseBadge :variant="methodVariant(row.method)" size="xs">{{ methodLabel(row.method) }}</BaseBadge>
          </template>
          <template #cell-reference="{ row }">
            <span class="text-sm text-text-secondary">{{ row.reference || '—' }}</span>
          </template>
          <template #cell-amount_xof="{ row }">
            <span class="text-sm font-semibold text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(row.amount_xof) }}</span>
          </template>
          <template #cell-status="{ row }">
            <BaseBadge :variant="row.status === 'completed' ? 'success' : 'default'" size="xs" dot>{{ statusLabel(row.status) }}</BaseBadge>
          </template>
          <template #actions="{ row }">
            <BaseDropdown align="right">
              <template #default="{ toggle }">
                <button @click.stop="toggle" class="inline-flex h-10 w-10 items-center justify-center text-text-tertiary hover:text-text-primary hover:bg-surface-secondary rounded-xl transition-colors">
                  <EllipsisVerticalIcon class="w-4 h-4" />
                </button>
              </template>
              <template #menu>
                <router-link v-if="row.invoice?.id" :to="{ name: 'InvoiceShow', params: { id: row.invoice.id } }" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                  <EyeIcon class="w-4 h-4 text-text-tertiary" />{{ $t('page.payments.view_invoice') }}
                </router-link>
                <button v-if="can('delete_payment')" @click="confirmDelete(row)" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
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
      <p class="text-sm text-text-secondary">{{ $t('page.payments.delete_confirm', { number: deleteTarget?.invoice?.number || deleteTarget?.reference || '' }) }}</p>
      <p class="mt-2 text-xs text-amber-700 dark:text-amber-400">{{ $t('page.payments.delete_warning') }}</p>
      <template #footer>
        <BaseButton variant="ghost" @click="deleteTarget = null">{{ $t('common.cancel') }}</BaseButton>
        <BaseButton variant="danger" @click="executeDelete()">{{ $t('common.delete') }}</BaseButton>
      </template>
    </BaseModal>
  </AdminLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted, inject, onBeforeUnmount, watch } from 'vue';
import axios from 'axios';
import { toastApiError } from '../../utils/api';
import { usePermissions } from '../../composables/usePermissions';
import { usePersistedFilters } from '../../composables/usePersistedFilters';
import { useI18n } from 'vue-i18n';
import AdminLayout from '../../Components/AdminLayout.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseInput from '../../Components/ui/BaseInput.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';
import BaseTable from '../../Components/ui/BaseTable.vue';
import BasePagination from '../../Components/ui/BasePagination.vue';
import BaseCard from '../../Components/ui/BaseCard.vue';
import BaseBadge from '../../Components/ui/BaseBadge.vue';
import BaseSkeleton from '../../Components/ui/BaseSkeleton.vue';
import BaseEmptyState from '../../Components/ui/BaseEmptyState.vue';
import BasePageHeader from '../../Components/ui/BasePageHeader.vue';
import BaseDropdown from '../../Components/ui/BaseDropdown.vue';
import BaseModal from '../../Components/ui/BaseModal.vue';
import { ArrowDownTrayIcon, TrashIcon, EllipsisVerticalIcon, EyeIcon } from '@heroicons/vue/24/outline';

const { can } = usePermissions();
const { t } = useI18n();
const showToast = inject('showToast');

const payments = ref([]);
const unpaidInvoices = ref([]);
const loading = ref(true);
const paying = ref(false);
const search = ref('');
const perPage = ref(25);
const meta = ref(null);
const summary = ref({ today_total_xof: 0, month_total_xof: 0, count: 0 });
const sortBy = ref('payment_date');
const sortOrder = ref('desc');
const selectedIds = ref([]);
const deleteTarget = ref(null);
const paymentForm = reactive({
  invoice_id: '', amount_xof: 0, method: 'cash', payment_date: new Date().toISOString().slice(0, 10),
});
let debounceTimer = null;
let suppressFilterWatch = true;

const { restore: restoreFilters, persist: persistFilters } = usePersistedFilters('payments.index', { search, perPage });
restoreFilters();
persistFilters();
suppressFilterWatch = false;

const perPageOptions = [10, 25, 50, 100].map((n) => ({ value: n, label: `${n} / page` }));
const methodOptions = computed(() => [
  { value: 'cash', label: t('page.payments.method_cash') },
  { value: 'mobile_money', label: t('page.payments.method_mobile_money') },
  { value: 'orange_money', label: 'Orange Money' },
  { value: 'moov_money', label: 'Moov Money' },
  { value: 'bank_transfer', label: t('page.payments.method_bank_transfer') },
  { value: 'check', label: t('page.payments.method_check') },
  { value: 'card', label: t('page.payments.method_card') },
]);

const invoiceOptions = computed(() => [
  { value: '', label: t('page.payments.select_invoice') },
  ...unpaidInvoices.value.map((i) => ({
    value: String(i.id),
    label: `${i.number} · ${i.customer?.name || '—'} · ${t('page.payments.balance_due_short')} ${formatXOF(i.balance_due_xof ?? i.total_xof ?? 0)}`,
  })),
]);

watch(() => paymentForm.invoice_id, (id) => {
  if (!id) { paymentForm.amount_xof = 0; return; }
  const inv = unpaidInvoices.value.find((i) => String(i.id) === String(id));
  if (inv) paymentForm.amount_xof = Number(inv.balance_due_xof ?? inv.total_xof ?? 0);
});

const selectedInvoice = computed(() => unpaidInvoices.value.find((i) => String(i.id) === String(paymentForm.invoice_id)));
const selectedInvoiceBalanceAmount = computed(() => Number(selectedInvoice.value?.balance_due_xof ?? selectedInvoice.value?.total_xof ?? 0));
const selectedInvoiceBalanceHint = computed(() => selectedInvoice.value ? t('page.payments.balance_hint', { amount: formatXOF(selectedInvoiceBalanceAmount.value) }) : '');
const overpaymentError = computed(() => {
  if (!selectedInvoice.value) return '';
  const amount = Number(paymentForm.amount_xof || 0);
  if (amount > selectedInvoiceBalanceAmount.value) return t('page.payments.overpayment_error', { amount: formatXOF(selectedInvoiceBalanceAmount.value) });
  return '';
});
const canSubmitPayment = computed(() => !!paymentForm.invoice_id && Number(paymentForm.amount_xof) > 0 && !overpaymentError.value);

const hasActiveFilters = computed(() => !!search.value);
const catalogIsEmpty = computed(() => !hasActiveFilters.value && (meta.value?.total ?? 0) === 0);

function getSortValue(item, field) {
  if (field === 'invoice_number') return item.invoice?.number ?? '';
  if (field === 'customer_name') return item.invoice?.customer?.name ?? '';
  return item[field] ?? '';
}

const sortedPayments = computed(() => {
  if (!sortBy.value) return payments.value;
  return [...payments.value].sort((a, b) => {
    let aVal = getSortValue(a, sortBy.value);
    let bVal = getSortValue(b, sortBy.value);
    if (typeof aVal === 'string') aVal = aVal.toLowerCase();
    if (typeof bVal === 'string') bVal = bVal.toLowerCase();
    if (aVal < bVal) return sortOrder.value === 'asc' ? -1 : 1;
    if (aVal > bVal) return sortOrder.value === 'asc' ? 1 : -1;
    return 0;
  });
});

function toggleSort(field) {
  if (sortBy.value === field) sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  else { sortBy.value = field; sortOrder.value = 'asc'; }
}

function methodLabel(m) {
  const labels = {
    cash: t('page.payments.method_cash'),
    bank: t('page.payments.method_bank_transfer'),
    bank_transfer: t('page.payments.method_bank_transfer'),
    mobile_money: t('page.payments.method_mobile_money'),
    orange_money: 'Orange Money',
    moov_money: 'Moov Money',
    stripe: t('page.payments.method_card'),
    card: t('page.payments.method_card'),
    check: t('page.payments.method_check'),
  };
  return labels[m] || m;
}
function methodVariant(m) {
  const variants = { cash: 'success', bank: 'info', bank_transfer: 'info', mobile_money: 'warning', orange_money: 'warning', moov_money: 'warning', stripe: 'purple', card: 'purple', check: 'default' };
  return variants[m] || 'default';
}
function statusLabel(s) {
  return ({ completed: t('status.paid'), pending: t('status.pending'), failed: t('status.failed'), refunded: t('status.refunded') }[s] || s || '—');
}
function formatXOF(amount) {
  return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(amount) || 0)}\u00A0FCFA`;
}
function formatDate(value) {
  if (!value) return '—';
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return '—';
  const hasTime = typeof value === 'string' && value.includes('T') && !value.includes('T00:00:00');
  return new Intl.DateTimeFormat('fr-FR', hasTime ? { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' } : { day: '2-digit', month: 'short', year: 'numeric' }).format(d);
}

function resetFilters() { search.value = ''; }

watch([search, perPage], () => {
  if (suppressFilterWatch) return;
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => fetchData(), 300);
});

onMounted(() => { fetchData(); fetchSummary(); });
onBeforeUnmount(() => { if (debounceTimer) clearTimeout(debounceTimer); });

async function fetchData(page) {
  loading.value = true;
  try {
    const params = { page: page || 1, per_page: perPage.value };
    if (search.value) params.search = search.value;
    const [pRes, iRes] = await Promise.all([
      axios.get('/payments', { params }),
      axios.get('/invoices', { params: { status: 'sent,overdue,partial', per_page: 100 } }),
    ]);
    const pData = pRes.data ?? {};
    payments.value = pData.data ?? pData;
    meta.value = pData.meta ?? { current_page: pData.current_page, last_page: pData.last_page, per_page: pData.per_page, total: pData.total };
    unpaidInvoices.value = iRes.data.data ?? iRes.data ?? [];
    selectedIds.value = [];
  } catch {} finally { loading.value = false; }
}

async function fetchSummary() {
  try { const { data } = await axios.get('/payments/summary'); summary.value = { ...summary.value, ...(data || {}) }; } catch {}
}

function changePage(page) {
  if (page < 1 || (meta.value && page > meta.value.last_page)) return;
  fetchData(page);
}

async function recordPayment() {
  if (overpaymentError.value) return;
  paying.value = true;
  try {
    await axios.post('/payments', {
      ...paymentForm,
      amount_xof: Math.round(Number(paymentForm.amount_xof) || 0),
    });
    paymentForm.invoice_id = '';
    paymentForm.amount_xof = 0;
    showToast(t('page.payments.record_success'), 'success');
    await fetchData(meta.value?.current_page || 1);
    await fetchSummary();
  } catch (err) {
    toastApiError(err, showToast, t, 'common.generic_error');
  } finally { paying.value = false; }
}

function confirmDelete(p) { deleteTarget.value = p; }

async function executeDelete() {
  if (!deleteTarget.value) return;
  const id = deleteTarget.value.id;
  deleteTarget.value = null;
  try {
    await axios.delete(`/payments/${id}`);
    showToast(t('page.payments.delete_success'), 'success');
    fetchData(meta.value?.current_page || 1);
    fetchSummary();
  } catch (err) {
    toastApiError(err, showToast, t, 'common.generic_error');
  }
}

async function bulkDelete() {
  if (!window.confirm(t('page.payments.bulk_delete_confirm', { n: selectedIds.value.length }))) return;
  try {
    await axios.post('/payments/bulk-delete', { ids: selectedIds.value });
    showToast(t('page.payments.bulk_delete_success'), 'success');
    selectedIds.value = [];
    fetchData(meta.value?.current_page || 1);
    fetchSummary();
  } catch (err) {
    toastApiError(err, showToast, t, 'common.error');
  }
}

function exportName(ext) {
  const date = new Date().toISOString().slice(0, 10);
  return `${t('page.payments.title')}_${date}.${ext}`;
}

async function exportExcel() {
  try {
    const res = await axios.get('/exports/payments', { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a'); a.href = url; a.download = exportName('xlsx');
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
  } catch {}
}

async function exportCsv() {
  try {
    const res = await axios.get('/exports/payments/csv', { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a'); a.href = url; a.download = exportName('csv');
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
  } catch {}
}
</script>
