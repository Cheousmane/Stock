<template>
  <AdminLayout>
    <div class="space-y-4">
      <BasePageHeader eyebrow="Gestion" :title="$t('page.stock.title')" :subtitle="meta ? $t('page.stock.total_count', { count: meta.total }) : undefined">
        <template #actions>
          <BaseButton variant="ghost" size="sm" @click="fetchData(meta?.current_page || 1)" :title="$t('common.refresh')">
            <ArrowPathIcon class="w-4 h-4" />
          </BaseButton>
          <BaseButton variant="secondary" size="sm" @click="openMovementModal()">
            <PlusIcon class="w-4 h-4" />{{ $t('page.stock.entry') }}
          </BaseButton>
          <BaseButton variant="secondary" size="sm" @click="openMovementModal(null, 'out')">
            <AdjustmentsHorizontalIcon class="w-4 h-4" />{{ $t('page.stock.adjustment') }}
          </BaseButton>
          <BaseButton variant="primary" size="sm" :to="{ name: 'StockTransfer' }">
            <ArrowsRightLeftIcon class="w-4 h-4" />{{ $t('page.stock.transfer') }}
          </BaseButton>
        </template>
      </BasePageHeader>

      <div class="pro-filterbar">
        <BaseInput v-model="search" :placeholder="$t('page.stock.search_placeholder')" clearable size="sm" class="flex-1 sm:max-w-xs" />
        <BaseSelect v-model="stockFilter" :options="stockFilterOptions" size="sm" class="w-40" />
        <BaseSelect v-model="categoryFilter" :options="categoryOptions" size="sm" class="w-44" />
        <BaseSelect v-model="perPage" :options="perPageOptions" size="sm" class="w-36" />
        <button v-if="hasActiveFilters" @click="resetFilters" class="pro-filter-clear">{{ $t('common.clear_filters') }}</button>
      </div>

      <template v-if="loading">
        <BaseSkeleton :count="6" />
      </template>
      <template v-else-if="filteredProducts.length === 0">
        <BaseEmptyState :title="$t('page.stock.no_products')" :description="hasActiveFilters ? $t('page.stock.no_results') : $t('page.stock.empty')">
          <button v-if="hasActiveFilters" @click="resetFilters" class="text-sm font-semibold text-[var(--dash-accent)] hover:underline">{{ $t('common.clear_filters') }}</button>
        </BaseEmptyState>
      </template>
      <template v-else>
        <BaseTable
          :columns="[
            { key: 'name', label: $t('page.stock.product'), sortable: true },
            { key: 'quantity', label: $t('page.stock.quantity'), sortable: true, align: 'right', class: 'whitespace-nowrap' },
            { key: 'min_stock', label: $t('page.stock.min_stock'), sortable: true, align: 'right', class: 'hidden md:table-cell whitespace-nowrap' },
            { key: 'value', label: $t('page.stock.value'), align: 'right', class: 'hidden lg:table-cell whitespace-nowrap' },
            { key: 'status', label: $t('common.status'), align: 'center', class: 'hidden sm:table-cell' },
          ]"
          :rows="sortedProducts"
          :sort-by="sortBy"
          :sort-order="sortOrder"
          @sort="toggleSort"
          clickable
          @row-click="(row) => $router.push({ name: 'ProductShow', params: { id: row.id } })"
        >
          <template #cell-name="{ row }">
            <div class="flex items-center gap-3 min-w-0">
              <div class="min-w-0">
                <p class="text-sm font-medium text-text-primary truncate max-w-[260px]">{{ row.name }}</p>
                <p v-if="row.sku" class="text-xs text-text-tertiary font-mono truncate max-w-[180px]">{{ row.sku }}</p>
              </div>
            </div>
          </template>
          <template #cell-quantity="{ row }">
            <div class="text-right">
              <p class="text-sm font-semibold tabular-nums whitespace-nowrap" :class="qtyClass(row)">{{ formatQty(row.quantity) }} <span class="text-text-tertiary font-normal">{{ unitLabel(row) }}</span></p>
              <div v-if="Number(row.min_stock) > 0" class="mt-1 h-1.5 w-24 ml-auto rounded-full bg-surface-tertiary overflow-hidden">
                <div class="h-full rounded-full" :class="barClass(row)" :style="{ width: stockPercent(row) + '%' }"></div>
              </div>
            </div>
          </template>
          <template #cell-min_stock="{ row }">
            <span class="text-sm text-text-secondary tabular-nums whitespace-nowrap">{{ Number(row.min_stock) > 0 ? `${formatQty(row.min_stock)} ${unitLabel(row)}` : 'â€”' }}</span>
          </template>
          <template #cell-value="{ row }">
            <span class="text-sm text-text-secondary tabular-nums whitespace-nowrap">{{ formatXOF((Number(row.quantity)||0) * (Number(row.cost_price_xof ?? row.purchase_price_xof) || 0)) }}</span>
          </template>
          <template #cell-status="{ row }">
            <BaseBadge :variant="stockStatus(row).variant" dot>{{ $t(stockStatus(row).label) }}</BaseBadge>
          </template>
          <template #actions="{ row }">
            <div class="flex items-center gap-1">
              <button @click.stop="openMovementModal(row, 'in')" class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-text-tertiary hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors" :title="$t('page.stock.entry')">
                <PlusIcon class="w-4 h-4" />
              </button>
              <BaseDropdown align="right">
                <template #default="{ toggle }">
                  <button @click.stop="toggle" class="inline-flex h-10 w-10 items-center justify-center text-text-tertiary hover:text-text-primary hover:bg-surface-secondary rounded-xl transition-colors">
                    <EllipsisVerticalIcon class="w-4 h-4" />
                  </button>
                </template>
                <template #menu>
                  <router-link :to="{ name: 'ProductShow', params: { id: row.id } }" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <EyeIcon class="w-4 h-4 text-text-tertiary" />{{ $t('common.view') }}
                  </router-link>
                  <button @click="openMovementModal(row, 'in')" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <PlusIcon class="w-4 h-4 text-text-tertiary" />{{ $t('page.stock.entry') }}
                  </button>
                  <button @click="openMovementModal(row, 'out')" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <AdjustmentsHorizontalIcon class="w-4 h-4 text-text-tertiary" />{{ $t('page.stock.adjustment') }}
                  </button>
                  <button @click="filterHistoryFor(row)" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <ClockIcon class="w-4 h-4 text-text-tertiary" />{{ $t('page.stock.history') }}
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

      <div class="mt-8 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="pro-section-title">{{ $t('page.stock.movements_title') }}</h2>
            <p class="text-xs font-medium text-text-tertiary">{{ movementsMeta ? $t('page.stock.movements_count', { count: movementsMeta.total }) : $t('page.stock.last_movements', { count: movements.length }) }}</p>
          </div>
          <div class="flex items-center gap-2">
            <BaseButton variant="ghost" size="sm" @click="exportMovementsCsv" :disabled="movements.length === 0">
              <ArrowDownTrayIcon class="w-4 h-4" />{{ $t('common.export_csv') }}
            </BaseButton>
          </div>
        </div>

        <div class="pro-filterbar">
          <BaseSelect v-model="movementType" :options="movementTypeOptions" size="sm" class="w-36" />
          <BaseSelect v-model="movementWarehouse" :options="warehouseOptions" size="sm" class="w-44" />
          <BaseSelect v-model="movementProduct" :options="movementProductOptions" size="sm" class="w-52" />
          <BaseInput v-model="movementFrom" type="date" size="sm" class="w-40" />
          <BaseInput v-model="movementTo" type="date" size="sm" class="w-40" />
          <button v-if="hasMovementFilters" @click="resetMovementFilters" class="pro-filter-clear">{{ $t('common.clear_filters') }}</button>
        </div>

        <BaseTable
          :columns="[
            { key: 'created_at', label: $t('common.date'), class: 'whitespace-nowrap' },
            { key: 'product_name', label: $t('page.stock.product') },
            { key: 'type', label: $t('page.stock.movement_type'), align: 'center' },
            { key: 'quantity', label: $t('common.quantity'), align: 'right', class: 'whitespace-nowrap' },
            { key: 'warehouse', label: $t('page.stock.warehouse'), class: 'hidden lg:table-cell' },
            { key: 'reason', label: $t('page.stock.reason'), class: 'hidden md:table-cell' },
            { key: 'creator', label: $t('page.stock.by'), class: 'hidden xl:table-cell' },
          ]"
          :rows="movements"
          row-key="id"
        >
          <template #cell-created_at="{ row }">
            <span class="text-sm text-text-secondary whitespace-nowrap">{{ formatDateTime(row.created_at) }}</span>
          </template>
          <template #cell-product_name="{ row }">
            <div class="min-w-0">
              <router-link v-if="row.product?.id" :to="{ name: 'ProductShow', params: { id: row.product.id } }" class="text-sm font-semibold text-text-primary hover:text-[var(--dash-accent)] hover:underline">
                {{ row.product?.name || 'â€”' }}
              </router-link>
              <span v-else class="text-sm font-semibold text-text-primary">{{ row.product?.name || 'â€”' }}</span>
            </div>
          </template>
          <template #cell-type="{ row }">
            <BaseBadge :variant="row.type === 'in' ? 'success' : 'danger'" size="xs">
              {{ row.type === 'in' ? $t('page.stock.type_in') : $t('page.stock.type_out') }}
            </BaseBadge>
          </template>
          <template #cell-quantity="{ row }">
            <div class="text-right">
              <span class="text-sm font-bold font-mono tabular-nums whitespace-nowrap" :class="row.type === 'in' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'">
                {{ row.type === 'in' ? '+' : '-' }}{{ formatQty(row.quantity) }} {{ unitLabel(row.product) }}
              </span>
              <p class="text-[11px] text-text-tertiary tabular-nums" v-if="row.before_quantity !== null && row.before_quantity !== undefined">
                {{ formatQty(row.before_quantity) }} â†’ {{ formatQty(row.after_quantity) }}
              </p>
            </div>
          </template>
          <template #cell-warehouse="{ row }">
            <span class="text-sm text-text-secondary">{{ row.warehouse?.name || 'â€”' }}</span>
          </template>
          <template #cell-reason="{ row }">
            <div class="min-w-0">
              <p class="text-sm text-text-secondary truncate max-w-[260px]">{{ humanReason(row.reason) }}</p>
              <router-link v-if="referenceLink(row) && showReferenceLine(row)" :to="referenceLink(row)" class="text-xs font-semibold text-[var(--dash-accent)] hover:underline">
                {{ referenceLabel(row) }}
              </router-link>
              <p v-else-if="row.reference_type && showReferenceLine(row)" class="text-xs text-text-tertiary">{{ referenceLabel(row) }}</p>
            </div>
          </template>
          <template #cell-creator="{ row }">
            <span class="text-sm text-text-secondary">{{ row.creator?.name || 'â€”' }}</span>
          </template>
        </BaseTable>

        <div class="flex items-center justify-between gap-3">
          <p class="text-xs text-text-tertiary">{{ $t('page.stock.movements_hint') }}</p>
          <div class="flex items-center gap-2">
            <BaseButton v-if="movementsMeta && movementsMeta.current_page < movementsMeta.last_page" variant="secondary" size="sm" @click="loadMoreMovements">
              {{ $t('page.stock.load_more') }}
            </BaseButton>
          </div>
        </div>
      </div>
    </div>

    <BaseModal v-model="movementModalOpen" :title="movementModalTitle" size="md">
      <form @submit.prevent="recordMovement" class="space-y-4">
        <BaseSelect v-model="movementForm.product_id" :label="$t('page.stock.product')" :options="productOptions" :error="movementErrors.product_id" required />

        <div v-if="selectedMovementProduct" class="rounded-xl border border-border/70 bg-surface-secondary/40 px-3 py-2 text-sm">
          <span class="text-text-tertiary">{{ $t('page.stock.current_stock') }} :</span>
          <span class="font-semibold text-text-primary ml-1">{{ formatQty(selectedMovementProduct.quantity) }} {{ unitLabel(selectedMovementProduct) }}</span>
          <span v-if="movementForm.quantity && Number(movementForm.quantity) > 0" class="text-text-tertiary ml-2">
            â†’ <span class="font-semibold" :class="projectedStock < 0 ? 'text-red-600' : 'text-text-primary'">{{ formatQty(projectedStock) }} {{ unitLabel(selectedMovementProduct) }}</span>
          </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <BaseSelect v-if="movementMode === 'adjust'" v-model="movementForm.type" :options="movementTypeFormOptions" :label="$t('common.type')" />
          <div v-else class="space-y-1.5 min-w-0">
            <label class="block text-[13px] font-bold text-text-primary">{{ $t('common.type') }}</label>
            <div class="pro-form-control bg-surface-secondary/50 text-text-secondary flex items-center">{{ $t('page.stock.type_in') }}</div>
          </div>
          <BaseInput v-model.number="movementForm.quantity" type="number" min="1" required :label="$t('common.quantity')" :error="movementErrors.quantity" />
        </div>

        <BaseSelect v-model="movementForm.warehouse_id" :label="$t('page.stock.warehouse')" :options="warehouseOptionsForForm" />

        <BaseSelect v-if="movementMode === 'adjust'" v-model="movementForm.reason_preset" :label="$t('page.stock.reason')" :options="adjustReasonOptions" :error="movementErrors.reason" />
        <BaseInput v-model="movementForm.reason_detail" :label="movementMode === 'adjust' ? $t('page.stock.reason_detail') : $t('page.stock.reason')" :placeholder="$t('page.stock.reason_placeholder')" :error="movementMode === 'entry' ? movementErrors.reason : ''" :required="movementMode === 'entry'" />
        <p v-if="movementMode === 'adjust'" class="text-xs text-text-tertiary">{{ $t('page.stock.reason_hint') }}</p>
      </form>
      <template #footer>
        <BaseButton variant="ghost" @click="movementModalOpen = false">{{ $t('common.cancel') }}</BaseButton>
        <BaseButton variant="primary" :loading="moving" @click="recordMovement">{{ $t('common.save') }}</BaseButton>
      </template>
    </BaseModal>
  </AdminLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted, inject, onBeforeUnmount, watch } from 'vue';
import axios from 'axios';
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
import { usePolling } from '../../composables/usePolling';
import { usePersistedFilters } from '../../composables/usePersistedFilters';
import { formatDateTime, formatXOF } from '../../utils/format';
import {
  ArrowDownTrayIcon, ArrowPathIcon, EllipsisVerticalIcon, AdjustmentsHorizontalIcon,
  PlusIcon, ArrowsRightLeftIcon, EyeIcon, ClockIcon,
} from '@heroicons/vue/24/outline';

const { t: $t } = useI18n();
const showToast = inject('showToast');

const products = ref([]);
const movements = ref([]);
const movementsMeta = ref(null);
const loading = ref(true);
const moving = ref(false);
const search = ref('');
const perPage = ref(25);
const meta = ref(null);
const sortBy = ref('name');
const sortOrder = ref('asc');
const stockFilter = ref('');
const categoryFilter = ref('');
const warehouseFilter = ref('');
const categories = ref([]);
const warehouses = ref([]);

const movementType = ref('');
const movementWarehouse = ref('');
const movementProduct = ref('');
const movementFrom = ref('');
const movementTo = ref('');

const movementModalOpen = ref(false);
const movementMode = ref('entry'); // entry | adjust
const movementErrors = reactive({});
const movementForm = reactive({ product_id: '', type: 'in', quantity: 1, reason_preset: '', reason_detail: '', warehouse_id: '' });

let debounceTimer = null;
let suppressFilterWatch = true;

const { restore: restoreFilters, persist: persistFilters } = usePersistedFilters('stock.index', {
  search, perPage, stockFilter, categoryFilter, warehouseFilter,
});
restoreFilters();
persistFilters();
suppressFilterWatch = false;

const perPageOptions = computed(() => [
  { value: 10, label: '10 / page' },
  { value: 25, label: '25 / page' },
  { value: 50, label: '50 / page' },
  { value: 100, label: '100 / page' },
]);

const stockFilterOptions = computed(() => [
  { value: '', label: $t('page.stock.filter_all') },
  { value: 'low', label: $t('page.stock.filter_low') },
  { value: 'out', label: $t('page.stock.filter_out') },
  { value: 'ok', label: $t('page.stock.filter_ok') },
]);

const categoryOptions = computed(() => [
  { value: '', label: $t('page.stock.all_categories') },
  ...categories.value.map((c) => ({ value: String(c.id), label: c.name })),
]);

const warehouseOptions = computed(() => [
  { value: '', label: $t('page.stock.all_warehouses') },
  ...warehouses.value.map((w) => ({ value: String(w.id), label: w.name })),
]);
const warehouseOptionsForForm = computed(() => [
  { value: '', label: $t('page.stock.default_warehouse') },
  ...warehouses.value.map((w) => ({ value: String(w.id), label: w.name })),
]);

const productOptions = computed(() => [
  { value: '', label: $t('form.select') },
  ...products.value.map((p) => ({ value: String(p.id), label: `${p.name}${p.sku ? ` (${p.sku})` : ''}` })),
]);

const movementProductOptions = computed(() => [
  { value: '', label: $t('page.stock.all_products') },
  ...products.value.map((p) => ({ value: String(p.id), label: p.name })),
]);

const movementTypeOptions = computed(() => [
  { value: '', label: $t('page.stock.all_types') },
  { value: 'in', label: $t('page.stock.type_in') },
  { value: 'out', label: $t('page.stock.type_out') },
]);
const movementTypeFormOptions = computed(() => [
  { value: 'in', label: $t('page.stock.type_in') },
  { value: 'out', label: $t('page.stock.type_out') },
]);

const adjustReasonOptions = computed(() => [
  { value: '', label: $t('form.select') },
  { value: 'Inventaire', label: $t('page.stock.reason_inventory') },
  { value: 'Casse', label: $t('page.stock.reason_breakage') },
  { value: 'Perte', label: $t('page.stock.reason_loss') },
  { value: 'Vol', label: $t('page.stock.reason_theft') },
  { value: 'PÃ©remption', label: $t('page.stock.reason_expiry') },
  { value: 'Correction', label: $t('page.stock.reason_correction') },
  { value: 'RÃ©ception fournisseur', label: $t('page.stock.reason_supplier_receipt') },
  { value: 'Autre', label: $t('common.other') },
]);

const hasActiveFilters = computed(() => !!(search.value || stockFilter.value || categoryFilter.value));
const hasMovementFilters = computed(() => !!(movementType.value || movementWarehouse.value || movementProduct.value || movementFrom.value || movementTo.value));

const filteredProducts = computed(() => {
  let rows = products.value;
  if (stockFilter.value === 'out') rows = rows.filter((p) => Number(p.quantity) <= 0);
  else if (stockFilter.value === 'low') rows = rows.filter((p) => Number(p.quantity) > 0 && Number(p.min_stock) > 0 && Number(p.quantity) <= Number(p.min_stock));
  else if (stockFilter.value === 'ok') rows = rows.filter((p) => !(Number(p.quantity) <= 0) && !(Number(p.min_stock) > 0 && Number(p.quantity) <= Number(p.min_stock)));
  if (categoryFilter.value) rows = rows.filter((p) => String(p.category_id || '') === String(categoryFilter.value));
  // warehouseFilter is visual only here unless backend supports per-warehouse stock list; keep as future-friendly no-op on product list
  return rows;
});

const sortedProducts = computed(() => {
  if (!sortBy.value) return filteredProducts.value;
  return [...filteredProducts.value].sort((a, b) => {
    let aVal = a[sortBy.value] ?? '';
    let bVal = b[sortBy.value] ?? '';
    if (typeof aVal === 'string') aVal = aVal.toLowerCase();
    if (typeof bVal === 'string') bVal = bVal.toLowerCase();
    if (aVal < bVal) return sortOrder.value === 'asc' ? -1 : 1;
    if (aVal > bVal) return sortOrder.value === 'asc' ? 1 : -1;
    return 0;
  });
});

const selectedMovementProduct = computed(() => products.value.find((x) => String(x.id) === String(movementForm.product_id)) || null);

const projectedStock = computed(() => {
  const current = Number(selectedMovementProduct.value?.quantity) || 0;
  const qty = Number(movementForm.quantity) || 0;
  return movementForm.type === 'in' ? current + qty : current - qty;
});

const movementModalTitle = computed(() => {
  const name = selectedMovementProduct.value?.name;
  const base = movementMode.value === 'entry' ? $t('page.stock.entry') : $t('page.stock.adjustment');
  return name ? `${base} â€” ${name}` : base;
});

function toggleSort(field) {
  if (sortBy.value === field) sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  else { sortBy.value = field; sortOrder.value = 'asc'; }
}

function resetFilters() {
  search.value = ''; stockFilter.value = ''; categoryFilter.value = '';
}
function resetMovementFilters() {
  movementType.value = ''; movementWarehouse.value = ''; movementProduct.value = ''; movementFrom.value = ''; movementTo.value = '';
}

watch([search, perPage], () => {
  if (suppressFilterWatch) return;
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => fetchData(1), 300);
});
watch([movementType, movementWarehouse, movementProduct, movementFrom, movementTo], () => {
  fetchMovements(1);
});

usePolling(() => { fetchData(meta.value?.current_page || 1, { silent: true }); fetchMovements(movementsMeta.value?.current_page || 1, { silent: true }); });

function stockStatus(p) {
  const qty = Number(p.quantity) || 0;
  const min = Number(p.min_stock) || 0;
  if (qty <= 0) return { variant: 'danger', label: 'status.out_of_stock' };
  if (min > 0 && qty <= min) return { variant: 'warning', label: 'status.low_stock' };
  return { variant: 'success', label: 'status.ok' };
}
function qtyClass(row) {
  const qty = Number(row.quantity) || 0;
  const min = Number(row.min_stock) || 0;
  if (qty <= 0) return 'text-red-600 dark:text-red-400';
  if (min > 0 && qty <= min) return 'text-amber-600 dark:text-amber-400';
  return 'text-text-primary';
}
function barClass(row) {
  const qty = Number(row.quantity) || 0;
  const min = Number(row.min_stock) || 0;
  if (qty <= 0) return 'bg-red-500';
  if (min > 0 && qty <= min) return 'bg-amber-400';
  return 'bg-emerald-400';
}
function stockPercent(row) {
  const min = Number(row.min_stock) || 0;
  const qty = Number(row.quantity) || 0;
  if (min <= 0) return 100;
  return Math.max(0, Math.min((qty / (min * 2)) * 100, 100));
}

function unitLabel(item) {
  if (!item) return '';
  return item.unit?.symbol || item.unit?.name || item.unit_name || item.unit_code || '';
}
function formatQty(value) {
  const n = Number(value) || 0;
  return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(n);
}
function humanReason(reason) {
  const r = String(reason || '').trim();
  if (!r) return 'â€”';
  const map = {
    'Stock initial a la creation du produit': $t('page.stock.reason_initial_stock'),
    'Stock initial Ã  la crÃ©ation du produit': $t('page.stock.reason_initial_stock'),
  };
  return map[r] || r;
}

function referenceLabel(row) {
  const type = String(row.reference_type || '');
  const id = row.reference_id;
  if (!type) return '';
  if (type.includes('Invoice')) return `Facture #${id || ''}`.trim();
  if (type.includes('PosSale')) return `Caisse (POS) #${id || ''}`.trim();
  if (type.includes('DeliveryNote')) return `Bon de livraison #${id || ''}`.trim();
  if (type.includes('PurchaseOrder')) return `Bon de commande #${id || ''}`.trim();
  if (type.includes('CreditNote')) return `Avoir #${id || ''}`.trim();
  if (type.includes('Product')) return `Produit #${id || ''}`.trim();
  return type.split('\\').pop() + (id ? ` #${id}` : '');
}

function showReferenceLine(row) {
  const reason = String(row.reason || '');
  const ref = referenceLabel(row);
  if (!ref) return false;
  // hide redundant technical reference when reason already contains the same identifier/number
  if (/INV-|POS-|BL-|BC-|AV-/.test(reason)) return false;
  return true;
}
function referenceLink(row) {
  const type = String(row.reference_type || '');
  const id = row.reference_id;
  if (!type || !id) return null;
  if (type.includes('Invoice')) return { name: 'InvoiceShow', params: { id } };
  if (type.includes('DeliveryNote')) return { name: 'DeliveryNoteShow', params: { id } };
  if (type.includes('PurchaseOrder')) return { name: 'PurchaseOrderShow', params: { id } };
  if (type.includes('CreditNote')) return { name: 'CreditNoteShow', params: { id } };
  // POS sales may not have a dedicated route in this app; no link.
  return null;
}

async function fetchData(page = 1, { silent = false } = {}) {
  if (!silent) loading.value = true;
  try {
    const params = { page, per_page: perPage.value };
    if (search.value) params.search = search.value;
    if (categoryFilter.value) params.category_id = categoryFilter.value;
    const [pRes] = await Promise.all([
      axios.get('/products', { params }),
    ]);
    products.value = pRes.data.data ?? pRes.data ?? [];
    meta.value = pRes.data.meta ?? null;
  } catch {
    if (!silent) showToast($t('common.load_error'), 'error');
  } finally { loading.value = false; }
}

async function fetchMovements(page = 1, { silent = false, append = false } = {}) {
  try {
    const params = { page, per_page: 20 };
    if (movementType.value) params.type = movementType.value;
    if (movementWarehouse.value) params.warehouse_id = movementWarehouse.value;
    if (movementProduct.value) params.product_id = movementProduct.value;
    if (movementFrom.value) params.date_from = movementFrom.value;
    if (movementTo.value) params.date_to = movementTo.value;
    const { data } = await axios.get('/stock-movements', { params });
    const rows = data.data ?? data ?? [];
    movements.value = append ? [...movements.value, ...rows] : rows;
    movementsMeta.value = data.meta ?? null;
  } catch {
    if (!silent) showToast($t('common.load_error'), 'error');
  }
}

async function loadMoreMovements() {
  const next = (movementsMeta.value?.current_page || 1) + 1;
  await fetchMovements(next, { append: true });
}

async function fetchRefs() {
  try {
    const [cRes, wRes] = await Promise.all([
      axios.get('/categories', { params: { per_page: 100 } }).catch(() => ({ data: { data: [] } })),
      axios.get('/warehouses', { params: { per_page: 100 } }).catch(() => ({ data: { data: [] } })),
    ]);
    categories.value = cRes.data.data ?? cRes.data ?? [];
    warehouses.value = wRes.data.data ?? wRes.data ?? [];
  } catch { /* silent */ }
}

function changePage(page) {
  if (page < 1 || (meta.value && page > meta.value.last_page)) return;
  fetchData(page);
}

function openMovementModal(product = null, type = 'in') {
  Object.keys(movementErrors).forEach((k) => delete movementErrors[k]);
  movementMode.value = type === 'out' ? 'adjust' : 'entry';
  movementForm.product_id = product?.id ? String(product.id) : '';
  movementForm.type = type;
  movementForm.quantity = 1;
  movementForm.reason_preset = '';
  movementForm.reason_detail = '';
  movementForm.warehouse_id = '';
  movementModalOpen.value = true;
}

function filterHistoryFor(row) {
  movementProduct.value = String(row.id);
  fetchMovements(1);
  document.querySelector('.pro-section-title')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

async function recordMovement() {
  Object.keys(movementErrors).forEach((k) => delete movementErrors[k]);
  if (!movementForm.product_id) { movementErrors.product_id = $t('common.required'); return; }
  if (!movementForm.quantity || Number(movementForm.quantity) < 1) { movementErrors.quantity = $t('common.required'); return; }

  const reason = movementMode.value === 'adjust'
    ? [movementForm.reason_preset, String(movementForm.reason_detail || '').trim()].filter(Boolean).join(' â€” ')
    : String(movementForm.reason_detail || '').trim();

  if (!reason) { movementErrors.reason = $t('page.stock.reason_required'); return; }
  if (movementForm.type === 'out' && projectedStock.value < 0) {
    movementErrors.quantity = $t('page.invoices.stock_insufficient');
    showToast($t('page.invoices.stock_insufficient'), 'error');
    return;
  }

  moving.value = true;
  try {
    await axios.post('/stock-movements', {
      product_id: Number(movementForm.product_id),
      type: movementForm.type,
      quantity: Number(movementForm.quantity),
      reason,
      warehouse_id: movementForm.warehouse_id ? Number(movementForm.warehouse_id) : null,
    });
    movementModalOpen.value = false;
    showToast($t('page.stock.movement_saved'), 'success');
    await Promise.all([fetchData(meta.value?.current_page || 1), fetchMovements(1)]);
  } catch (e) {
    const msg = e.response?.data?.errors ? Object.values(e.response.data.errors).flat()[0] : (e.response?.data?.message || $t('common.save_error'));
    showToast(msg, 'error');
  } finally { moving.value = false; }
}

function exportMovementsCsv() {
  const rows = movements.value;
  if (!rows.length) return;
  const headers = ['Date', 'Produit', 'Type', 'QuantitÃ©', 'Avant', 'AprÃ¨s', 'EntrepÃ´t', 'Motif', 'RÃ©fÃ©rence', 'Par'];
  const escape = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
  const csv = [headers.join(','), ...rows.map((r) => [
    formatDateTime(r.created_at),
    r.product?.name || '',
    r.type === 'in' ? 'EntrÃ©e' : 'Sortie',
    r.quantity,
    r.before_quantity ?? '',
    r.after_quantity ?? '',
    r.warehouse?.name || '',
    humanReason(r.reason),
    referenceLabel(r),
    r.creator?.name || '',
  ].map(escape).join(','))].join('\n');
  const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a'); a.href = url; a.download = `mouvements-stock-${new Date().toISOString().slice(0,10)}.csv`;
  document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
}

onMounted(() => {
  fetchData();
  fetchMovements(1);
  fetchRefs();
});

onBeforeUnmount(() => {
  if (debounceTimer) clearTimeout(debounceTimer);
});
</script>

