<template>
  <AdminLayout>
    <div class="space-y-4">
      <BasePageHeader eyebrow="Catalogue" :title="$t('page.products.title')" :subtitle="meta ? $t('page.products.total_count', { count: meta.total }) : undefined">
        <template #actions>
          <BaseButton variant="ghost" size="sm" @click="fetchProducts(meta?.current_page)" title="Rafraîchir">
            <ArrowPathIcon class="w-4 h-4" />
          </BaseButton>
          <template v-if="!catalogIsEmpty">
            <BaseButton variant="secondary" size="sm" @click="exportExcel">
              <ArrowDownTrayIcon class="w-4 h-4" />{{ $t('common.export_excel') }}
            </BaseButton>
            <BaseButton variant="secondary" size="sm" @click="exportCsv">
              <ArrowDownTrayIcon class="w-4 h-4" />{{ $t('common.export_csv') }}
            </BaseButton>
          </template>
          <BaseButton v-if="can('create_product')" variant="secondary" size="sm" @click="openImport">
            <ArrowUpTrayIcon class="w-4 h-4" />{{ $t('page.products.import') }}
          </BaseButton>
          <BaseButton variant="primary" size="sm" :to="{ name: 'ProductCreate' }">
            <PlusIcon class="w-4 h-4" />{{ $t('page.products.create') }}
          </BaseButton>
        </template>
      </BasePageHeader>

      <div v-if="!catalogIsEmpty" class="pro-filterbar">
        <BaseInput v-model="search" :placeholder="$t('page.products.search_placeholder')" clearable size="sm" class="flex-1 sm:max-w-xs" />
        <BaseSelect v-model="categoryFilter" :options="[
          { value: '', label: $t('page.products.all_categories') },
          ...categories.map(c => ({ value: c.id, label: c.name })),
        ]" size="sm" class="w-56" />
        <BaseSelect v-model="statusFilter" :options="[
          { value: '', label: $t('page.products.all_statuses') },
          { value: 'active', label: $t('status.active') },
          { value: 'inactive', label: $t('status.inactive') },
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
        <span class="text-sm font-medium text-text-primary">{{ $t('page.products.n_selected', { n: selectedIds.length }) }}</span>
        <div class="flex flex-wrap items-center gap-2">
          <BaseSelect
            v-model="bulkCategory"
            :options="categoryOptions"
            size="sm"
            class="w-48"
            :placeholder="$t('page.products.bulk_category_placeholder')"
          />
          <BaseButton variant="secondary" size="xs" :disabled="!bulkCategory" @click="bulkSetCategory">
            {{ $t('page.products.bulk_apply') }}
          </BaseButton>
          <BaseButton variant="secondary" size="xs" @click="bulkSetStatus(true)">{{ $t('page.products.bulk_activate') }}</BaseButton>
          <BaseButton variant="secondary" size="xs" @click="bulkSetStatus(false)">{{ $t('page.products.bulk_deactivate') }}</BaseButton>
          <BaseButton variant="secondary" size="xs" @click="exportSelection">{{ $t('page.products.bulk_export') }}</BaseButton>
          <BaseButton v-if="can('delete_product')" variant="danger-ghost" size="xs" @click="bulkDelete">{{ $t('common.bulk_delete') }}</BaseButton>
          <BaseButton variant="ghost" size="xs" @click="selectedIds = []">{{ $t('common.deselect') }}</BaseButton>
        </div>
      </div>

      <template v-if="loading">
        <BaseSkeleton :count="6" />
      </template>
      <template v-else-if="products.length === 0">
        <BaseEmptyState :icon="CubeIcon" :title="$t('page.products.no_products')" :description="search || categoryFilter || statusFilter ? $t('page.products.no_results') : $t('page.products.empty')">
          <div class="flex flex-wrap items-center justify-center gap-3">
            <template v-if="!search && !categoryFilter && !statusFilter">
              <BaseButton variant="primary" size="sm" :to="{ name: 'ProductCreate' }">
                <PlusIcon class="w-4 h-4" />{{ $t('page.products.create_first') }}
              </BaseButton>
              <BaseButton v-if="can('create_product')" variant="secondary" size="sm" @click="openImport">
                <ArrowUpTrayIcon class="w-4 h-4" />{{ $t('page.products.import') }}
              </BaseButton>
            </template>
            <button v-else @click="resetFilters" class="text-sm text-primary-600">{{ $t('common.clear_filters') }}</button>
          </div>
        </BaseEmptyState>
      </template>
      <template v-else>
        <BaseTable
          :columns="columns"
          :rows="products"
          row-key="id"
          :sort-by="sortBy"
          :sort-order="sortOrder"
          clickable
          @sort="toggleSort"
          @row-click="viewProduct"
          selectable
          :selected-ids="selectedIds"
          @update:selected-ids="selectedIds = $event"
        >
          <template #cell-name="{ row }">
            <div class="flex items-center gap-3 cursor-pointer" @click.stop="viewProduct(row)">
              <div class="w-9 h-9 rounded-lg overflow-hidden border border-border bg-surface-tertiary shrink-0">
                <img
                  v-if="row.image_url && !imageErrors[row.id]"
                  :src="row.image_url"
                  :alt="row.name"
                  class="w-full h-full object-cover"
                  @error="markImageError(row.id)"
                />
                <div v-else class="w-full h-full flex items-center justify-center bg-[var(--dash-accent)]/10">
                  <span class="text-[11px] font-extrabold text-[var(--dash-accent)]">{{ initials(row.name) }}</span>
                </div>
              </div>
              <div class="min-w-0">
                <p class="text-sm font-medium text-text-primary truncate">{{ row.name }}</p>
                <p v-if="row.barcode" class="text-[11px] font-medium text-text-secondary font-mono truncate max-w-[220px]">{{ row.barcode }}</p>
              </div>
            </div>
          </template>

          <template #cell-sku="{ row }">
            <span class="text-sm text-text-secondary font-mono whitespace-nowrap">{{ row.sku }}</span>
          </template>

          <template #cell-category_name="{ row }">
            <BaseBadge
              v-if="row.category_name"
              variant="default"
              size="xs"
              class="max-w-[180px] min-w-0 overflow-hidden"
              :title="row.category_name"
            >
              <span class="block truncate">{{ row.category_name }}</span>
            </BaseBadge>
            <span v-else class="text-text-tertiary">—</span>
          </template>

          <template #cell-price_xof="{ row }">
            <span class="text-sm font-medium text-text-primary tabular-nums whitespace-nowrap">{{ row.price_xof > 0 ? formatXOF(row.price_xof) : '—' }}</span>
          </template>

          <template #cell-margin="{ row }">
            <div v-if="hasMargin(row)" class="flex flex-col items-end leading-tight tabular-nums whitespace-nowrap">
              <span class="text-[13px] font-bold" :class="marginClass(row)">
                {{ formatXOF(marginAmount(row)) }}
              </span>
              <span class="text-[11px] font-medium text-text-tertiary">{{ marginPercent(row) }} %</span>
            </div>
            <span v-else class="text-text-tertiary">—</span>
          </template>

          <template #cell-quantity="{ row }">
            <div class="flex flex-col items-end gap-1">
              <div class="flex items-center justify-end gap-2">
                <div
                  v-if="row.min_stock > 0"
                  class="w-14 h-1.5 bg-surface-tertiary rounded-full overflow-hidden"
                  :title="stockTitle(row)"
                >
                  <div class="h-full rounded-full transition-all duration-300"
                    :class="stockBarClass(row)" :style="{ width: stockPercent(row) + '%' }"></div>
                </div>
                <span
                  class="text-sm font-medium tabular-nums whitespace-nowrap"
                  :class="stockTextClass(row)"
                >
                  {{ row.quantity }}<span v-if="row.unit_name" class="ml-1 text-[11px] font-medium text-text-tertiary">{{ unitLabel(row) }}</span>
                </span>
              </div>
              <span
                v-if="stockState(row)"
                class="text-[10px] font-extrabold uppercase tracking-wide"
                :class="row.quantity <= 0 ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400'"
              >
                {{ stockState(row) }}
              </span>
            </div>
          </template>

          <template #cell-is_active="{ row }">
            <div class="flex justify-start" @click.stop>
              <button @click="toggleStatus(row)"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-full border"
                :class="row.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-[var(--dash-accent)]/10 dark:text-[var(--dash-accent)] dark:border-[var(--dash-accent)]/20 hover:bg-emerald-100' : 'bg-surface-tertiary text-text-tertiary border-border hover:bg-surface-secondary'">
                <span class="w-1.5 h-1.5 rounded-full" :class="row.is_active ? 'bg-emerald-500' : 'bg-text-tertiary'"></span>
                {{ row.is_active ? $t('status.active') : $t('status.inactive') }}
              </button>
            </div>
          </template>

          <template #actions="{ row }">
            <div class="flex items-center justify-end gap-1" @click.stop>
              <button
                type="button"
                @click.stop="editProduct(row)"
                class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-text-tertiary hover:text-[var(--dash-accent)] hover:bg-[var(--dash-accent)]/10 transition-colors"
                :title="$t('common.edit')"
                :aria-label="$t('common.edit')"
              >
                <PencilIcon class="w-4 h-4" />
              </button>
              <BaseDropdown align="right">
                <template #default="{ toggle }">
                  <button
                    type="button"
                    @click.stop="toggle"
                    class="inline-flex h-11 w-11 items-center justify-center text-text-tertiary hover:text-text-primary hover:bg-surface-secondary rounded-xl transition-colors"
                    :aria-label="$t('common.actions')"
                  >
                    <EllipsisVerticalIcon class="w-5 h-5" />
                  </button>
                </template>
                <template #menu>
                  <router-link :to="{ name: 'ProductShow', params: { id: row.id } }" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <span class="text-text-tertiary"><EyeIcon class="w-4 h-4" /></span>{{ $t('common.view') }}
                  </router-link>
                  <router-link :to="{ name: 'ProductEdit', params: { id: row.id } }" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <span class="text-text-tertiary"><PencilIcon class="w-4 h-4" /></span>{{ $t('common.edit') }}
                  </router-link>
                  <button @click="duplicateProduct(row)" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <span class="text-text-tertiary"><DocumentDuplicateIcon class="w-4 h-4" /></span>{{ $t('common.duplicate') }}
                  </button>
                  <hr class="my-1 border-border" />
                  <button v-if="can('delete_product')" @click="confirmDelete(row)" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                    <span class="text-red-600"><TrashIcon class="w-4 h-4" /></span>{{ $t('common.delete') }}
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

    <BaseModal v-model="deleteTarget" :title="$t('page.products.delete_confirm')" size="sm">
      <p class="text-sm text-text-secondary">
        {{ $t('page.products.delete_question', { name: deleteTarget?.name }) }}
      </p>
      <p class="mt-2 text-xs font-medium text-text-tertiary">{{ $t('page.products.delete_archive_note') }}</p>
      <template #footer>
        <BaseButton variant="ghost" @click="deleteTarget = null">{{ $t('common.cancel') }}</BaseButton>
        <BaseButton variant="danger" @click="executeDelete">{{ $t('common.delete') }}</BaseButton>
      </template>
    </BaseModal>

    <BaseModal
      v-model="importOpen"
      :title="$t('page.products.import_title')"
      :subtitle="$t('page.products.import_description')"
      size="md"
      :loading="importing"
    >
      <div class="space-y-4">
        <div>
          <label class="block text-xs font-bold text-text-secondary mb-1.5">{{ $t('page.products.import_file_label') }}</label>
          <input
            ref="importInput"
            type="file"
            accept=".csv,.txt,.xlsx,.xls"
            class="pro-form-file w-full"
            @change="onImportFileChange"
          />
          <p class="mt-2 text-xs leading-relaxed text-text-tertiary">{{ $t('page.products.import_columns_hint') }}</p>
        </div>

        <p v-if="importFileError" class="text-xs font-medium text-red-500">{{ importFileError }}</p>

        <div v-if="importResult" class="rounded-xl border border-border bg-surface-secondary/60 p-3.5 space-y-2">
          <p class="text-sm font-bold text-text-primary">
            {{ $t('page.products.import_result', { created: importResult.created || 0, updated: importResult.updated || 0 }) }}
          </p>
          <template v-if="importResult.errors?.length">
            <p class="text-xs font-semibold text-amber-600">
              {{ $t('page.products.import_errors_title', { count: importResult.errors.length }) }}
            </p>
            <ul class="max-h-40 space-y-1 overflow-y-auto text-xs text-text-secondary">
              <li v-for="(item, index) in importResult.errors" :key="index">
                <span class="font-semibold">{{ $t('page.products.import_line', { line: item.line }) }}</span> — {{ item.message }}
              </li>
            </ul>
          </template>
        </div>
      </div>

      <template #footer>
        <BaseButton variant="ghost" @click="importOpen = false">{{ $t('common.close') }}</BaseButton>
        <BaseButton variant="primary" :loading="importing" :disabled="!importFile" @click="submitImport">
          {{ $t('page.products.import_submit') }}
        </BaseButton>
      </template>
    </BaseModal>
  </AdminLayout>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onBeforeUnmount, inject } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';
import { toastApiError } from '../../utils/api';
import { usePermissions } from '../../composables/usePermissions';
import { usePersistedFilters } from '../../composables/usePersistedFilters';

const { can } = usePermissions();
import { useI18n } from 'vue-i18n';
import AdminLayout from '../../Components/AdminLayout.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseBadge from '../../Components/ui/BaseBadge.vue';
import BaseTable from '../../Components/ui/BaseTable.vue';
import BasePagination from '../../Components/ui/BasePagination.vue';
import BaseModal from '../../Components/ui/BaseModal.vue';
import BaseInput from '../../Components/ui/BaseInput.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';
import BaseSkeleton from '../../Components/ui/BaseSkeleton.vue';
import BaseEmptyState from '../../Components/ui/BaseEmptyState.vue';
import BasePageHeader from '../../Components/ui/BasePageHeader.vue';
import BaseDropdown from '../../Components/ui/BaseDropdown.vue';
import { usePolling } from '../../composables/usePolling';
import {
  CubeIcon, PlusIcon, ArrowDownTrayIcon, ArrowPathIcon, ArrowUpTrayIcon, TrashIcon, EyeIcon, PencilIcon,
  DocumentDuplicateIcon, EllipsisVerticalIcon,
} from '@heroicons/vue/24/outline';

const { t: $t } = useI18n();
const router = useRouter();
const showToast = inject('showToast');

const products = ref([]);
const categories = ref([]);
const loading = ref(true);
const search = ref('');
const categoryFilter = ref('');
const statusFilter = ref('');
const perPage = ref(25);
const meta = ref(null);
const sortBy = ref('name');
const sortOrder = ref('asc');
const selectedIds = ref([]);
const bulkCategory = ref('');
const imageErrors = reactive({});
const deleteTarget = ref(null);
const importOpen = ref(false);
const importing = ref(false);
const importInput = ref(null);
const importFile = ref(null);
const importFileError = ref('');
const importResult = ref(null);
let debounceTimer = null;
let suppressFilterWatch = true;

// Persistance des filtres de la liste produits.
const { restore: restoreFilters, persist: persistFilters } = usePersistedFilters('products.index', {
  search, categoryFilter, statusFilter, perPage, sortBy, sortOrder,
});
restoreFilters();
persistFilters();
suppressFilterWatch = false;

const columns = [
  { key: 'name', label: 'Nom', sortable: true, class: 'w-full' },
  { key: 'sku', label: 'SKU', sortable: true, class: 'hidden sm:table-cell whitespace-nowrap' },
  { key: 'category_name', label: 'Catégorie', sortable: true, class: 'hidden md:table-cell whitespace-nowrap' },
  { key: 'price_xof', label: 'Prix', sortable: true, align: 'right', class: 'hidden lg:table-cell whitespace-nowrap' },
  { key: 'margin', label: 'Marge sur coût', title: 'Écart entre le prix de vente et le prix d\'achat, rapporté au prix d\'achat.', sortable: false, align: 'right', class: 'hidden xl:table-cell whitespace-nowrap' },
  { key: 'quantity', label: 'Stock', sortable: true, align: 'right', class: 'whitespace-nowrap' },
  { key: 'is_active', label: 'Statut', sortable: true, class: 'hidden sm:table-cell whitespace-nowrap' },
];

const hasActiveFilters = computed(() => search.value || categoryFilter.value || statusFilter.value);
const catalogIsEmpty = computed(() => !loading.value && !hasActiveFilters.value && meta.value !== null && meta.value.total === 0);

const categoryOptions = computed(() => categories.value.map((c) => ({ value: c.id, label: c.name })));

function toggleSort(field) {
  if (sortBy.value === field) sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  else { sortBy.value = field; sortOrder.value = 'asc'; }
}

function stockPercent(product) {
  const threshold = Math.max(Number(product.min_stock) || 0, 1);
  return Math.min(((Number(product.quantity) || 0) / (threshold * 2)) * 100, 100);
}
function stockBarClass(product) {
  if (product.quantity <= 0) return 'bg-red-500';
  if (product.quantity <= (product.min_stock || 0)) return 'bg-amber-400';
  return 'bg-emerald-400';
}
function stockTextClass(product) {
  if (product.quantity <= 0) return 'text-red-600 dark:text-red-400';
  if (product.min_stock > 0 && product.quantity <= product.min_stock) return 'text-amber-600 dark:text-amber-400';
  return 'text-text-primary';
}
function stockState(product) {
  if (product.quantity <= 0) return $t('status.out_of_stock');
  if (product.min_stock > 0 && product.quantity <= product.min_stock) return $t('status.low_stock');
  return '';
}
function stockTitle(product) {
  const unit = unitLabel(product);
  const qty = `${product.quantity}${unit ? ` ${unit}` : ''}`;
  return `${$t('page.products.stock_label')} : ${qty} · ${$t('form.min_stock')} : ${product.min_stock || 0}`;
}

function buyPrice(product) {
  return Number(product.purchase_price_xof) || Number(product.cost_price_xof) || 0;
}
function hasMargin(product) {
  return Number(product.price_xof) > 0 && buyPrice(product) > 0;
}
function marginAmount(product) {
  return (Number(product.price_xof) || 0) - buyPrice(product);
}
function marginPercent(product) {
  const buy = buyPrice(product);
  return buy > 0 ? Math.round((marginAmount(product) / buy) * 100) : 0;
}
function marginClass(product) {
  if (marginAmount(product) < 0) return 'text-red-600 dark:text-red-400';
  if (marginPercent(product) < 10) return 'text-amber-600 dark:text-amber-400';
  return 'text-emerald-600 dark:text-emerald-400';
}

function initials(name) {
  return String(name || '')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((word) => word.charAt(0).toUpperCase())
    .join('');
}

function unitLabel(product) {
  const name = product.unit_name || '';
  if (!name) return '';
  const qty = Number(product.quantity) || 0;
  let label = name.charAt(0).toLowerCase() + name.slice(1);
  if (qty > 1 && !label.endsWith('s') && !label.endsWith('x')) label += 's';
  return label;
}

function markImageError(id) {
  imageErrors[id] = true;
}

function formatXOF(amount) {
  return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(amount) || 0)} FCFA`;
}

function resetFilters() { search.value = ''; categoryFilter.value = ''; statusFilter.value = ''; }

watch([search, categoryFilter, statusFilter, perPage], () => {
  if (suppressFilterWatch) return;
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => fetchProducts(), 300);
});

watch([sortBy, sortOrder], () => {
  if (suppressFilterWatch) return;
  fetchProducts(1);
});

usePolling(() => fetchProducts(undefined, { silent: true }));

onMounted(() => {
  fetchCategories();
  fetchProducts();
});

onBeforeUnmount(() => {
  if (debounceTimer) clearTimeout(debounceTimer);
});

async function fetchCategories() {
  try { const { data } = await axios.get('/categories'); categories.value = data.data ?? data ?? []; } catch {}
}

async function fetchProducts(page, { silent = false } = {}) {
  if (!silent) loading.value = true;
  try {
    const params = {
      page: page || 1,
      per_page: perPage.value,
      sort_by: sortBy.value,
      sort_order: sortOrder.value,
    };
    if (search.value) params.search = search.value;
    if (categoryFilter.value) params.category_id = categoryFilter.value;
    if (statusFilter.value) params.is_active = statusFilter.value === 'active' ? '1' : '0';
    const { data } = await axios.get('/products', { params });
    products.value = data.data ?? data;
    meta.value = data.meta ?? null;
    if (!silent) {
      selectedIds.value = [];
    } else {
      const ids = new Set(products.value.map((p) => p.id));
      selectedIds.value = selectedIds.value.filter((id) => ids.has(id));
    }
  } catch { showToast($t('page.products.loading_error'), 'error'); }
  finally { loading.value = false; }
}

function changePage(page) { if (page < 1 || (meta.value && page > meta.value.last_page)) return; fetchProducts(page); }
function viewProduct(product) { router.push({ name: 'ProductShow', params: { id: product.id } }); }
function editProduct(product) { router.push({ name: 'ProductEdit', params: { id: product.id } }); }

async function toggleStatus(product) {
  try {
    await axios.patch(`/products/${product.id}`, { is_active: !product.is_active });
    product.is_active = !product.is_active;
    showToast(product.is_active ? $t('page.products.activated') : $t('page.products.deactivated'), 'success');
  } catch (err) { toastApiError(err, showToast, $t, 'common.error'); }
}

async function duplicateProduct(product) {
  try {
    await axios.post(`/products/${product.id}/duplicate`);
    showToast($t('page.products.duplicated'), 'success');
    fetchProducts(meta.value?.current_page || 1);
  } catch (err) { toastApiError(err, showToast, $t, 'common.error'); }
}

function confirmDelete(product) { deleteTarget.value = product; }

async function executeDelete() {
  if (!deleteTarget.value) return;
  const id = deleteTarget.value.id; deleteTarget.value = null;
  try {
    const { data } = await axios.delete(`/products/${id}`);
    showToast(data?.archived ? $t('page.products.archived_success') : $t('page.products.delete_success'), 'success');
    fetchProducts(meta.value?.current_page || 1);
  }
  catch (err) { toastApiError(err, showToast, $t, 'page.products.delete_error'); }
}

async function bulkDelete() {
  if (!confirm($t('page.products.bulk_delete_confirm', { n: selectedIds.value.length }))) return;
  try {
    const { data } = await axios.post('/products/bulk-delete', { ids: selectedIds.value });
    showToast(
      data?.archived
        ? $t('page.products.bulk_delete_archived', { deleted: data.deleted || 0, archived: data.archived || 0 })
        : $t('page.products.bulk_delete_success'),
      'success',
    );
    selectedIds.value = []; fetchProducts(meta.value?.current_page || 1);
  } catch (err) { toastApiError(err, showToast, $t, 'common.error'); }
}

async function bulkSetStatus(isActive) {
  if (!selectedIds.value.length) return;
  try {
    await axios.post('/products/bulk-update', { ids: selectedIds.value, is_active: isActive });
    showToast($t('page.products.bulk_updated', { n: selectedIds.value.length }), 'success');
    selectedIds.value = [];
    fetchProducts(meta.value?.current_page || 1);
  } catch (err) { toastApiError(err, showToast, $t, 'common.error'); }
}

async function bulkSetCategory() {
  if (!selectedIds.value.length || !bulkCategory.value) return;
  try {
    await axios.post('/products/bulk-update', { ids: selectedIds.value, category_id: bulkCategory.value });
    showToast($t('page.products.bulk_updated', { n: selectedIds.value.length }), 'success');
    bulkCategory.value = '';
    selectedIds.value = [];
    fetchProducts(meta.value?.current_page || 1);
  } catch (err) { toastApiError(err, showToast, $t, 'common.error'); }
}

function csvCell(value) {
  const text = String(value ?? '');
  return /[";\r\n]/.test(text) ? `"${text.replace(/"/g, '""')}"` : text;
}

function exportSelection() {
  const rows = products.value.filter((product) => selectedIds.value.includes(product.id));
  if (!rows.length) return;

  const header = ['Nom', 'SKU', 'Code-barres', 'Catégorie', 'Prix (FCFA)', "Prix d'achat (FCFA)", 'Marge (FCFA)', 'Stock', 'Unité', 'Statut'];
  const lines = rows.map((product) => [
    product.name,
    product.sku,
    product.barcode,
    product.category_name,
    product.price_xof,
    buyPrice(product),
    hasMargin(product) ? marginAmount(product) : '',
    product.quantity,
    product.unit_name,
    product.is_active ? $t('status.active') : $t('status.inactive'),
  ]);

  const csv = '\uFEFF' + [header, ...lines].map((line) => line.map(csvCell).join(';')).join('\r\n');
  const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
  const a = document.createElement('a');
  a.href = url;
  a.download = `${$t('page.products.title')}_selection_${new Date().toISOString().slice(0, 10)}.csv`;
  document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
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
    importFileError.value = $t('page.products.import_invalid_type');
    event.target.value = '';
    return;
  }

  if (file.size > 5 * 1024 * 1024) {
    importFile.value = null;
    importFileError.value = $t('page.products.import_too_large');
    event.target.value = '';
    return;
  }

  importFile.value = file;
}

async function submitImport() {
  if (!importFile.value) {
    importFileError.value = $t('page.products.import_file_required');
    return;
  }

  importing.value = true;
  importFileError.value = '';
  importResult.value = null;

  try {
    const formData = new FormData();
    formData.append('file', importFile.value);
    const { data } = await axios.post('/imports/products', formData);

    const result = {
      created: data.created || 0,
      updated: data.updated || 0,
      errors: data.errors || [],
    };

    fetchProducts(1);

    if (result.errors.length > 0) {
      importResult.value = result;
      showToast($t('page.products.import_partial', { count: result.errors.length }), 'info');
    } else {
      showToast($t('page.products.import_result', { created: result.created, updated: result.updated }), 'success');
      importOpen.value = false;
    }
  } catch (err) {
    if (err.response?.status === 422) {
      const data = err.response.data || {};
      if (Array.isArray(data.errors)) {
        importResult.value = { created: 0, updated: 0, errors: data.errors };
        importFileError.value = data.message || '';
      } else {
        importFileError.value = data.errors?.file?.[0] || data.message || $t('page.products.import_error');
      }
    } else {
      toastApiError(err, showToast, $t, 'page.products.import_error');
    }
  } finally {
    importing.value = false;
  }
}

function exportName(ext) { return `${$t('page.products.title')}_${new Date().toISOString().slice(0, 10)}.${ext}`; }

async function exportExcel() {
  try {
    const res = await axios.get('/exports/products', { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a'); a.href = url; a.download = exportName('xlsx');
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
  } catch {}
}

async function exportCsv() {
  try {
    const res = await axios.get('/exports/products/csv', { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a'); a.href = url; a.download = exportName('csv');
    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
  } catch {}
}
</script>
