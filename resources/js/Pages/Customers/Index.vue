<template>
  <AdminLayout>
    <div class="space-y-4">
      <BasePageHeader eyebrow="Ventes" :title="$t('page.customers.title')" :subtitle="meta ? $t('page.customers.total_count', { count: meta.total }) : undefined">
        <template #actions>
          <template v-if="!catalogIsEmpty">
            <BaseButton variant="secondary" size="sm" @click="exportExcel">
              <ArrowDownTrayIcon class="w-4 h-4" />{{ $t('common.export_excel') }}
            </BaseButton>
            <BaseButton variant="secondary" size="sm" @click="exportCsv">
              <ArrowDownTrayIcon class="w-4 h-4" />{{ $t('common.export_csv') }}
            </BaseButton>
          </template>
          <BaseButton v-if="can('create_customer')" variant="secondary" size="sm" @click="openImport">
            <ArrowUpTrayIcon class="w-4 h-4" />{{ $t('page.customers.import') }}
          </BaseButton>
          <BaseButton variant="primary" size="sm" :to="{ name: 'CustomerCreate' }">
            <PlusIcon class="w-4 h-4" />{{ $t('page.customers.new') }}
          </BaseButton>
        </template>
      </BasePageHeader>

      <div v-if="!catalogIsEmpty || hasActiveFilters" class="pro-filterbar">
        <BaseInput v-model="search" :placeholder="$t('page.customers.search_placeholder')" clearable size="sm" class="flex-1 sm:max-w-xs" />
        <BaseSelect v-model="balanceFilter" :options="[
          { value: '', label: $t('page.customers.filter_all_balance') },
          { value: 'due', label: $t('page.customers.filter_due') },
          { value: 'settled', label: $t('page.customers.filter_settled') },
        ]" size="sm" class="w-44" />
        <BaseSelect v-model="statusFilter" :options="[
          { value: '', label: $t('page.customers.filter_all_status') },
          { value: '1', label: $t('page.customers.filter_active') },
          { value: '0', label: $t('page.customers.filter_inactive') },
        ]" size="sm" class="w-44" />
        <BaseSelect v-model="perPage" :options="[
          { value: 10, label: '10 / page' },
          { value: 25, label: '25 / page' },
          { value: 50, label: '50 / page' },
          { value: 100, label: '100 / page' },
        ]" size="sm" class="w-28" />
        <button v-if="hasActiveFilters" @click="resetFilters" class="pro-filter-clear">{{ $t('common.clear_filters') }}</button>
      </div>

      <div v-if="selectedIds.length > 0" class="pro-bulkbar">
        <span class="text-sm font-medium text-text-primary">{{ $t('page.customers.n_selected', { n: selectedIds.length }) }}</span>
        <BaseButton v-if="can('delete_customer')" variant="danger-ghost" size="xs" @click="bulkDelete">{{ $t('common.bulk_delete') }}</BaseButton>
        <BaseButton variant="ghost" size="xs" @click="selectedIds = []">{{ $t('common.deselect') }}</BaseButton>
      </div>

      <template v-if="loading">
        <BaseSkeleton :count="6" />
      </template>
      <template v-else-if="customers.length === 0">
        <BaseEmptyState
          :icon="UsersIcon"
          :title="hasActiveFilters ? $t('common.no_results') : $t('page.customers.empty_title')"
          :description="hasActiveFilters ? $t('page.customers.search_placeholder') : $t('page.customers.empty_description')"
        >
          <div class="flex flex-wrap items-center justify-center gap-3">
            <template v-if="!hasActiveFilters">
              <BaseButton variant="primary" size="sm" :to="{ name: 'CustomerCreate' }">
                <PlusIcon class="w-4 h-4" />{{ $t('page.customers.new') }}
              </BaseButton>
              <BaseButton v-if="can('create_customer')" variant="secondary" size="sm" @click="openImport">
                <ArrowUpTrayIcon class="w-4 h-4" />{{ $t('page.customers.import') }}
              </BaseButton>
            </template>
            <button v-else @click="resetFilters" class="text-sm text-primary-600">{{ $t('common.clear_filters') }}</button>
          </div>
        </BaseEmptyState>
      </template>
      <template v-else>
        <BaseTable
          :columns="[
            { key: 'name', label: $t('form.name'), sortable: true },
            { key: 'phone', label: $t('form.phone'), sortable: true },
            { key: 'city', label: $t('form.city'), sortable: true, class: 'hidden md:table-cell' },
            { key: 'balance_xof', label: $t('page.customers.balance_due'), sortable: true, align: 'right', class: 'hidden sm:table-cell whitespace-nowrap' },
            { key: 'last_invoice_at', label: $t('page.customers.last_purchase'), sortable: true, class: 'hidden lg:table-cell whitespace-nowrap' },
            { key: 'is_active', label: $t('common.status'), sortable: true, class: 'hidden sm:table-cell' },
          ]"
          :rows="sortedCustomers"
          :sort-by="sortBy"
          :sort-order="sortOrder"
          @sort="toggleSort"
          clickable
          @row-click="viewCustomer"
          selectable
          :selected-ids="selectedIds"
          @update:selected-ids="selectedIds = $event"
        >
          <template #cell-name="{ row }">
            <div class="flex items-center gap-3">
              <div class="flex-shrink-0 w-9 h-9 rounded-lg overflow-hidden border border-border bg-surface-secondary flex items-center justify-center">
                <span class="text-[11px] font-extrabold text-text-tertiary">{{ initials(row.name) }}</span>
              </div>
              <div class="min-w-0">
                <p class="text-sm font-medium text-text-primary truncate max-w-[220px]">{{ row.name }}</p>
                <p v-if="row.email" class="text-[11px] text-text-tertiary truncate max-w-[220px]">{{ row.email }}</p>
              </div>
            </div>
          </template>
          <template #cell-phone="{ row }">
            <div v-if="row.phone" class="flex items-center gap-2" @click.stop>
              <a :href="`tel:${sanitizePhone(row.phone)}`" class="text-sm text-text-primary hover:text-[var(--dash-accent)] font-medium whitespace-nowrap tabular-nums" :title="row.phone">{{ formatPhoneDisplay(row.phone) }}</a>
              <a :href="whatsAppLink(row.phone)" target="_blank" rel="noopener" class="inline-flex items-center justify-center w-7 h-7 rounded-md text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors" title="WhatsApp" aria-label="WhatsApp">
                <ChatBubbleOvalLeftEllipsisIcon class="w-4 h-4" />
              </a>
            </div>
            <span v-else class="text-sm text-text-tertiary">—</span>
          </template>
          <template #cell-city="{ row }">
            <span class="text-sm text-text-secondary">{{ row.city || '—' }}</span>
          </template>
          <template #cell-balance_xof="{ row }">
            <span
              class="text-sm tabular-nums whitespace-nowrap"
              :class="Number(row.balance_xof) > 0 ? 'font-semibold text-red-600 dark:text-red-400' : 'font-normal text-text-tertiary'"
            >
              {{ formatXOF(row.balance_xof) }}
            </span>
          </template>
          <template #cell-last_invoice_at="{ row }">
            <span
              class="text-sm whitespace-nowrap"
              :class="row.last_invoice_at ? 'text-text-secondary font-medium' : 'text-text-tertiary font-normal'"
            >
              {{ row.last_invoice_at ? formatDate(row.last_invoice_at) : '—' }}
            </span>
          </template>
          <template #cell-is_active="{ row }">
            <BaseBadge :variant="row.is_active ? 'success' : 'default'" size="xs">
              {{ row.is_active ? $t('page.customers.status_active') : $t('page.customers.status_inactive') }}
            </BaseBadge>
          </template>
          <template #actions="{ row }">
            <div class="flex items-center gap-1">
              <button
                @click.stop="router.push({ name: 'CustomerEdit', params: { id: row.id } })"
                class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-text-tertiary hover:text-[var(--dash-accent)] hover:bg-[var(--dash-accent)]/10 transition-colors"
                :aria-label="$t('common.edit')"
                :title="$t('common.edit')"
              >
                <PencilIcon class="w-4 h-4" />
              </button>
              <BaseDropdown align="right">
                <template #default="{ toggle }">
                  <button @click.stop="toggle" class="inline-flex h-10 w-10 items-center justify-center text-text-tertiary hover:text-text-primary hover:bg-surface-secondary rounded-xl transition-colors">
                    <EllipsisVerticalIcon class="w-4 h-4" />
                  </button>
                </template>
                <template #menu>
                  <router-link :to="{ name: 'CustomerShow', params: { id: row.id } }" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <EyeIcon class="w-4 h-4 text-text-tertiary" />{{ $t('common.view') }}
                  </router-link>
                  <router-link :to="{ name: 'CustomerEdit', params: { id: row.id } }" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <PencilIcon class="w-4 h-4 text-text-tertiary" />{{ $t('common.edit') }}
                  </router-link>
                  <hr class="my-1 border-border" />
                  <button v-if="can('delete_customer')" @click="confirmDelete(row)" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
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

    <BaseModal v-model="deleteTarget" :title="Number(deleteTarget?.balance_xof) > 0 ? $t('page.customers.archive_title') : $t('common.confirm_delete')" size="sm">
      <p class="text-sm text-text-secondary">
        {{ Number(deleteTarget?.balance_xof) > 0 ? $t('page.customers.archive_confirm', { name: deleteTarget?.name }) : $t('page.customers.delete_confirm', { name: deleteTarget?.name }) }}
      </p>
      <template #footer>
        <BaseButton variant="ghost" @click="deleteTarget = null">{{ $t('common.cancel') }}</BaseButton>
        <BaseButton :variant="Number(deleteTarget?.balance_xof) > 0 ? 'warning' : 'danger'" @click="executeDelete()">
          {{ Number(deleteTarget?.balance_xof) > 0 ? $t('page.customers.archive') : $t('common.delete') }}
        </BaseButton>
      </template>
    </BaseModal>

    <BaseModal v-model="importOpen" :title="$t('page.customers.import_title')" size="md">
      <p class="text-sm text-text-secondary mb-4">{{ $t('page.customers.import_description') }}</p>
      <div class="space-y-4">
        <div>
          <label class="pro-form-label">{{ $t('page.customers.import_file_label') }}</label>
          <input
            ref="importInput"
            type="file"
            accept=".csv,.txt,.xlsx,.xls"
            class="block w-full text-sm text-text-secondary file:mr-3 file:rounded-lg file:border-0 file:bg-[var(--dash-accent)]/10 file:px-3 file:py-2 file:text-sm file:font-bold file:text-[var(--dash-accent)] hover:file:bg-[var(--dash-accent)]/15"
            @change="onImportFileChange"
          />
          <p class="mt-2 text-xs text-text-tertiary">{{ $t('page.customers.import_columns_hint') }}</p>
          <p v-if="importFileError" class="mt-2 text-xs font-medium text-red-500">{{ importFileError }}</p>
        </div>
        <div v-if="canUseContactPicker" class="pt-2 border-t border-border/70">
          <BaseButton variant="secondary" size="sm" class="w-full justify-center" :loading="importingContacts" @click="importContacts">
            <UserPlusIcon class="w-4 h-4" />{{ $t('page.customers.import_contacts') }}
          </BaseButton>
          <p class="mt-2 text-xs text-text-tertiary text-center">Mobile : sélectionnez des contacts depuis votre téléphone.</p>
        </div>
        <div v-if="importResult" class="rounded-xl border border-amber-200 bg-amber-50/70 px-3.5 py-3 text-sm dark:border-amber-500/20 dark:bg-amber-500/10">
          <p class="font-bold text-amber-800 dark:text-amber-300">{{ $t('page.customers.import_result', { created: importResult.created, updated: importResult.updated }) }}</p>
          <div v-if="importResult.errors.length" class="mt-2">
            <p class="font-semibold text-amber-800 dark:text-amber-300">{{ $t('page.customers.import_errors_title', { count: importResult.errors.length }) }}</p>
            <ul class="mt-1.5 space-y-1 text-xs text-amber-900/90 dark:text-amber-200/90 max-h-40 overflow-y-auto">
              <li v-for="(err, idx) in importResult.errors" :key="idx">
                <span class="font-semibold">{{ $t('page.customers.import_line', { line: err.line }) }} :</span> {{ err.message }}
              </li>
            </ul>
          </div>
        </div>
      </div>
      <template #footer>
        <BaseButton variant="ghost" @click="importOpen = false">{{ $t('common.cancel') }}</BaseButton>
        <BaseButton variant="primary" :loading="importing" :disabled="!importFile" @click="submitImport">
          <ArrowUpTrayIcon class="w-4 h-4" />{{ $t('page.customers.import_submit') }}
        </BaseButton>
      </template>
    </BaseModal>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, onMounted, inject, onBeforeUnmount, watch } from 'vue';
import { useRouter } from 'vue-router';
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
import BaseSkeleton from '../../Components/ui/BaseSkeleton.vue';
import BaseEmptyState from '../../Components/ui/BaseEmptyState.vue';
import BasePageHeader from '../../Components/ui/BasePageHeader.vue';
import BaseDropdown from '../../Components/ui/BaseDropdown.vue';
import BaseModal from '../../Components/ui/BaseModal.vue';
import BaseBadge from '../../Components/ui/BaseBadge.vue';
import {
  UsersIcon, PlusIcon, ArrowDownTrayIcon, ArrowUpTrayIcon, TrashIcon, EyeIcon, PencilIcon,
  EllipsisVerticalIcon, ChatBubbleOvalLeftEllipsisIcon, UserPlusIcon,
} from '@heroicons/vue/24/outline';

const { can } = usePermissions();
const { t: $t } = useI18n();
const router = useRouter();
const showToast = inject('showToast');

const customers = ref([]);
const loading = ref(true);
const search = ref('');
const perPage = ref(25);
const balanceFilter = ref('');
const statusFilter = ref('');
const meta = ref(null);
const sortBy = ref('name');
const sortOrder = ref('asc');
const selectedIds = ref([]);
const deleteTarget = ref(null);
const importOpen = ref(false);
const importing = ref(false);
const importingContacts = ref(false);
const importInput = ref(null);
const importFile = ref(null);
const importFileError = ref('');
const importResult = ref(null);
let debounceTimer = null;
let suppressFilterWatch = true;

const { restore: restoreFilters, persist: persistFilters } = usePersistedFilters('customers.index', {
  search, perPage, sortBy, sortOrder, balanceFilter, statusFilter,
});
restoreFilters();
persistFilters();
suppressFilterWatch = false;

const hasActiveFilters = computed(() => !!(search.value || balanceFilter.value || statusFilter.value));
const catalogIsEmpty = computed(() => !loading.value && !hasActiveFilters.value && meta.value !== null && meta.value.total === 0);
const canUseContactPicker = computed(() => typeof window !== 'undefined' && 'contacts' in navigator && 'ContactsManager' in window);

const sortedCustomers = computed(() => {
  if (!sortBy.value) return customers.value;
  return [...customers.value].sort((a, b) => {
    let aVal = a[sortBy.value] ?? '';
    let bVal = b[sortBy.value] ?? '';
    if (sortBy.value === 'balance_xof') {
      aVal = Number(aVal) || 0;
      bVal = Number(bVal) || 0;
    } else if (sortBy.value === 'last_invoice_at') {
      aVal = aVal ? new Date(aVal).getTime() : 0;
      bVal = bVal ? new Date(bVal).getTime() : 0;
    } else if (typeof aVal === 'string') {
      aVal = aVal.toLowerCase();
      bVal = typeof bVal === 'string' ? bVal.toLowerCase() : bVal;
    }
    if (aVal < bVal) return sortOrder.value === 'asc' ? -1 : 1;
    if (aVal > bVal) return sortOrder.value === 'asc' ? 1 : -1;
    return 0;
  });
});

function toggleSort(field) {
  if (sortBy.value === field) {
    sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortBy.value = field;
    sortOrder.value = field === 'balance_xof' || field === 'last_invoice_at' ? 'desc' : 'asc';
  }
}

function resetFilters() {
  search.value = '';
  balanceFilter.value = '';
  statusFilter.value = '';
}

watch([search, perPage, balanceFilter, statusFilter], () => {
  if (suppressFilterWatch) return;
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => fetchCustomers(), 300);
});

onMounted(() => {
  fetchCustomers();
});

onBeforeUnmount(() => {
  if (debounceTimer) clearTimeout(debounceTimer);
});

async function fetchCustomers(page) {
  loading.value = true;
  try {
    const params = {
      page: page || 1,
      per_page: perPage.value,
      sort_by: sortBy.value,
      sort_order: sortOrder.value,
    };
    if (search.value) params.search = search.value;
    if (balanceFilter.value) params.balance = balanceFilter.value;
    if (statusFilter.value !== '') params.is_active = statusFilter.value;
    const { data } = await axios.get('/customers', { params });
    customers.value = data.data ?? data;
    meta.value = data.meta ?? null;
    selectedIds.value = [];
  } catch {
    showToast($t('page.customers.load_error'), 'error');
  } finally {
    loading.value = false;
  }
}

function changePage(page) {
  if (page < 1 || (meta.value && page > meta.value.last_page)) return;
  fetchCustomers(page);
}

function viewCustomer(customer) {
  router.push({ name: 'CustomerShow', params: { id: customer.id } });
}

function confirmDelete(customer) {
  deleteTarget.value = customer;
}

async function executeDelete() {
  if (!deleteTarget.value) return;
  const id = deleteTarget.value.id;
  const currentPage = meta.value?.current_page || 1;
  deleteTarget.value = null;
  try {
    const { data } = await axios.delete(`/customers/${id}`);
    showToast(data?.archived ? $t('page.customers.archived_success') : $t('page.customers.deleted'), 'success');
    const isLastItemOfLastPage = customers.value.length === 1 && meta.value?.last_page > 1 && currentPage === meta.value.last_page;
    fetchCustomers(isLastItemOfLastPage ? currentPage - 1 : currentPage);
  } catch (err) {
    toastApiError(err, showToast, $t, 'page.customers.delete_error');
  }
}

async function bulkDelete() {
  if (!window.confirm($t('page.customers.bulk_delete_confirm', { n: selectedIds.value.length }))) return;
  const currentPage = meta.value?.current_page || 1;
  try {
    const { data } = await axios.post('/customers/bulk-delete', { ids: selectedIds.value });
    const archived = Number(data?.archived || 0);
    const deleted = Number(data?.deleted || 0);
    const msg = archived > 0 && deleted === 0
      ? $t('page.customers.bulk_archived_success', { n: archived })
      : archived > 0
        ? $t('page.customers.bulk_mixed_success', { deleted, archived })
        : $t('common.bulk_delete_success');
    showToast(msg, 'success');
    const isLastPageCleared = selectedIds.value.length === customers.value.length && meta.value?.last_page > 1 && currentPage === meta.value.last_page;
    selectedIds.value = [];
    fetchCustomers(isLastPageCleared ? currentPage - 1 : currentPage);
  } catch {
    showToast($t('common.bulk_delete_error'), 'error');
  }
}

function exportName(ext) {
  const date = new Date().toISOString().slice(0, 10);
  return `${$t('page.customers.title')}_${date}.${ext}`;
}

async function exportExcel() {
  try {
    const res = await axios.get('/exports/customers', { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a'); a.href = url; a.download = exportName('xlsx');
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
  } catch { showToast($t('common.export_excel_unavailable'), 'error'); }
}

async function exportCsv() {
  try {
    const res = await axios.get('/exports/customers/csv', { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a'); a.href = url; a.download = exportName('csv');
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
  } catch { showToast($t('common.export_csv_unavailable'), 'error'); }
}

function openImport() {
  importResult.value = null;
  importFile.value = null;
  importFileError.value = '';
  if (importInput.value) importInput.value.value = '';
  importOpen.value = true;
}

function onImportFileChange(event) {
  importFileError.value = '';
  importResult.value = null;
  const file = event.target.files?.[0] ?? null;
  if (!file) {
    importFile.value = null;
    return;
  }
  if (!/\.(csv|txt|xlsx|xls)$/i.test(file.name)) {
    importFile.value = null;
    importFileError.value = $t('page.customers.import_invalid_type');
    event.target.value = '';
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    importFile.value = null;
    importFileError.value = $t('page.customers.import_too_large');
    event.target.value = '';
    return;
  }
  importFile.value = file;
}

async function submitImport() {
  if (!importFile.value) {
    importFileError.value = $t('page.customers.import_file_required');
    return;
  }
  importing.value = true;
  importFileError.value = '';
  importResult.value = null;
  try {
    const formData = new FormData();
    formData.append('file', importFile.value);
    const { data } = await axios.post('/imports/customers', formData);
    const result = {
      created: data.created || 0,
      updated: data.updated || 0,
      errors: data.errors || [],
    };
    fetchCustomers(1);
    if (result.errors.length > 0) {
      importResult.value = result;
      showToast($t('page.customers.import_partial', { count: result.errors.length }), 'info');
    } else {
      showToast($t('page.customers.import_result', { created: result.created, updated: result.updated }), 'success');
      importOpen.value = false;
    }
  } catch (err) {
    if (err.response?.status === 422) {
      const data = err.response.data || {};
      if (Array.isArray(data.errors)) {
        importResult.value = { created: 0, updated: 0, errors: data.errors };
        importFileError.value = data.message || '';
      } else {
        importFileError.value = data.errors?.file?.[0] || data.message || $t('page.customers.import_error');
      }
    } else {
      toastApiError(err, showToast, $t, 'page.customers.import_error');
    }
  } finally {
    importing.value = false;
  }
}

async function importContacts() {
  if (!canUseContactPicker.value) {
    showToast($t('page.customers.contacts_unavailable'), 'error');
    return;
  }
  importingContacts.value = true;
  try {
    const picked = await navigator.contacts.select(['name', 'tel', 'email'], { multiple: true });
    if (!picked || picked.length === 0) {
      showToast($t('page.customers.contacts_none'), 'info');
      return;
    }
    const rows = picked.map((c) => {
      const name = Array.isArray(c.name) ? (c.name[0] || '') : (c.name || '');
      const phone = Array.isArray(c.tel) ? (c.tel[0] || '') : (c.tel || '');
      const email = Array.isArray(c.email) ? (c.email[0] || '') : (c.email || '');
      return { name: String(name).trim(), phone: String(phone).trim(), email: String(email).trim() };
    }).filter((r) => r.name || r.phone || r.email);

    if (!rows.length) {
      showToast($t('page.customers.contacts_none'), 'info');
      return;
    }

    const header = ['Nom', 'Téléphone', 'Email'];
    const escape = (v) => {
      const s = String(v ?? '');
      return /[",;\n\r]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s;
    };
    const csv = '\uFEFF' + [header, ...rows.map((r) => [r.name, r.phone, r.email])].map((l) => l.map(escape).join(';')).join('\r\n');
    const file = new File([csv], 'contacts.csv', { type: 'text/csv;charset=utf-8;' });
    const formData = new FormData();
    formData.append('file', file);
    const { data } = await axios.post('/imports/customers', formData);
    const result = { created: data.created || 0, updated: data.updated || 0, errors: data.errors || [] };
    fetchCustomers(1);
    if (result.errors.length > 0) {
      importResult.value = result;
      showToast($t('page.customers.import_partial', { count: result.errors.length }), 'info');
    } else {
      showToast($t('page.customers.import_result', { created: result.created, updated: result.updated }), 'success');
      importOpen.value = false;
    }
  } catch (err) {
    if (err?.name === 'AbortError' || err?.name === 'NotAllowedError') return;
    // Some browsers throw when user cancels; ignore silently.
    if (String(err?.message || '').toLowerCase().includes('cancel')) return;
    toastApiError(err, showToast, $t, 'page.customers.import_error');
  } finally {
    importingContacts.value = false;
  }
}

function formatXOF(amount) {
  return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(amount) || 0)} FCFA`;
}

function formatDate(value) {
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return '—';
  return new Intl.DateTimeFormat('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(d);
}

function initials(name) {
  return String(name || '')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w.charAt(0).toUpperCase())
    .join('') || '?';
}

function sanitizePhone(phone) {
  return String(phone || '').replace(/[^\d+]/g, '');
}

function formatPhoneDisplay(phone) {
  const raw = String(phone || '').trim();
  if (!raw) return '';
  const compact = raw.replace(/[\s.\-()]/g, '');
  const m = compact.match(/^(\+\d{3})(\d+)$/); // +223 / +225 / +221 etc.
  if (m) {
    const code = m[1];
    const rest = m[2].replace(/(\d{2})(?=\d)/g, '$1 ').trim();
    return `${code} ${rest}`;
  }
  if (/^\+\d+$/.test(compact)) return compact.replace(/(\d{3})(?=\d)/g, '$1 ').trim();
  return raw;
}

function whatsAppLink(phone) {
  const raw = String(phone || '').trim();
  let digits = raw.replace(/\D/g, '');
  if (raw.startsWith('+')) return `https://wa.me/${digits}`;
  // Local number without country code: can't guess reliably, but keep digits.
  return `https://wa.me/${digits}`;
}
</script>
