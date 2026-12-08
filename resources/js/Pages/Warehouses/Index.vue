<template>
  <AdminLayout>
    <div class="space-y-4">
      <BasePageHeader eyebrow="Catalogue" :title="$t('page.warehouses.title')" :subtitle="meta ? $t('page.warehouses.total_count', { count: meta.total }) : undefined">
        <template #actions>
          <BaseButton variant="primary" size="sm" :to="{ name: 'WarehouseCreate' }">
            <PlusIcon class="w-4 h-4" />{{ $t('page.warehouses.create') }}
          </BaseButton>
        </template>
      </BasePageHeader>

      <div class="pro-filterbar">
        <BaseInput v-model="search" :placeholder="$t('page.warehouses.search_placeholder')" clearable size="sm" class="flex-1 max-w-xs" />
        <button v-if="hasActiveFilters" @click="resetFilters" class="pro-filter-clear">{{ $t('common.clear_filters') }}</button>
        <BaseSelect v-model="perPage" :options="[
          { value: 10, label: `10 ${$t('common.per_page')}` },
          { value: 25, label: `25 ${$t('common.per_page')}` },
          { value: 50, label: `50 ${$t('common.per_page')}` },
          { value: 100, label: `100 ${$t('common.per_page')}` },
        ]" size="sm" class="w-28" />
      </div>

      <template v-if="loading">
        <BaseSkeleton :count="6" />
      </template>
      <template v-else-if="warehouses.length === 0">
        <BaseEmptyState :title="$t('page.warehouses.title')" :description="$t('page.warehouses.empty')">
          <BaseButton variant="primary" size="sm" :to="{ name: 'WarehouseCreate' }">
            <PlusIcon class="w-4 h-4" />{{ $t('page.warehouses.create') }}
          </BaseButton>
        </BaseEmptyState>
      </template>
      <template v-else>
        <BaseTable
          :columns="[
            { key: 'name', label: $t('page.warehouses.name'), sortable: true },
            { key: 'code', label: $t('page.warehouses.code'), sortable: true, class: 'hidden md:table-cell' },
            { key: 'address', label: $t('form.address'), class: 'hidden md:table-cell' },
            { key: 'city', label: $t('page.warehouses.city'), sortable: true, class: 'hidden lg:table-cell' },
            { key: 'is_active', label: $t('common.status'), sortable: true, align: 'center', class: 'hidden sm:table-cell' },
          ]"
          :rows="sortedWarehouses"
          :sort-by="sortBy"
          :sort-order="sortOrder"
          @sort="toggleSort"
        >
          <template #cell-name="{ row }">
            <p class="text-sm font-medium text-text-primary">{{ row.name }}</p>
          </template>
          <template #cell-code="{ row }">
            <span class="text-sm text-text-secondary font-mono">{{ row.code || '—' }}</span>
          </template>
          <template #cell-address="{ row }">
            <span class="text-sm text-text-secondary">{{ row.address || '—' }}</span>
          </template>
          <template #cell-city="{ row }">
            <span class="text-sm text-text-secondary">{{ row.city || '—' }}</span>
          </template>
          <template #cell-is_active="{ row }">
            <span :class="['inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-full border', row.is_active ? 'bg-green-50 text-green-700 border-green-200 dark:bg-green-500/15 dark:text-green-300 dark:border-green-500/25' : 'bg-gray-50 text-gray-500 border-gray-200 dark:bg-neutral-800 dark:text-neutral-400 dark:border-neutral-700']">
              <span class="w-1.5 h-1.5 rounded-full" :class="row.is_active ? 'bg-green-500' : 'bg-gray-400'"></span>
              {{ row.is_active ? $t('status.active') : $t('status.inactive') }}
            </span>
          </template>
          <template #actions="{ row }">
            <BaseDropdown align="right">
              <template #default="{ toggle }">
                <button @click.stop="toggle" class="p-1.5 text-text-tertiary hover:text-text-primary hover:bg-surface-secondary rounded-lg transition-colors">
                  <span class="text-text-tertiary"><EllipsisVerticalIcon class="w-4 h-4" /></span>
                </button>
              </template>
              <template #menu>
                <router-link :to="{ name: 'WarehouseEdit', params: { id: row.id } }" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                  <span class="text-text-tertiary"><PencilIcon class="w-4 h-4" /></span>{{ $t('common.edit') }}
                </router-link>
                <hr class="my-1 border-border" />
                <button v-if="can('delete_warehouse')" @click="confirmDelete(row)" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                  <span class="text-red-600"><TrashIcon class="w-4 h-4" /></span>{{ $t('common.delete') }}
                </button>
              </template>
            </BaseDropdown>
          </template>
        </BaseTable>
        <BasePagination
          v-if="meta && meta.last_page > 1"
          :current-page="meta.current_page"
          :last-page="meta.last_page"
          :total="meta.total"
          :per-page="perPage"
          @change="changePage"
        />
      </template>
    </div>

    <BaseModal v-model="deleteTarget" :title="$t('common.confirm_delete')" size="sm">
      <p class="text-sm text-text-secondary">{{ $t('page.warehouses.delete_confirm', { name: deleteTarget?.name }) }}</p>
      <template #footer>
        <BaseButton variant="ghost" @click="deleteTarget = null">{{ $t('common.cancel') }}</BaseButton>
        <BaseButton variant="danger" @click="executeDelete()">{{ $t('common.delete') }}</BaseButton>
      </template>
    </BaseModal>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, inject, watch } from 'vue';
import axios from 'axios';
import { toastApiError } from '../../utils/api';
import { usePermissions } from '../../composables/usePermissions';
import { usePersistedFilters } from '../../composables/usePersistedFilters';

const { can } = usePermissions();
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
import {
  PlusIcon, TrashIcon, PencilIcon,
  EllipsisVerticalIcon,
} from '@heroicons/vue/24/outline';

const { t: $t } = useI18n();
const showToast = inject('showToast');

const warehouses = ref([]);
const loading = ref(true);
const meta = ref(null);
const perPage = ref(25);
const sortBy = ref('name');
const sortOrder = ref('asc');
const deleteTarget = ref(null);
const search = ref('');
let debounceTimer = null;
let suppressFilterWatch = true;

// Persistance des filtres de la liste.
const { restore: restoreFilters, persist: persistFilters } = usePersistedFilters('warehouses.index', {
  search, perPage,
});
restoreFilters();
persistFilters();
suppressFilterWatch = false;

const hasActiveFilters = computed(() => search.value);

const sortedWarehouses = computed(() => {
  if (!sortBy.value) return warehouses.value;
  return [...warehouses.value].sort((a, b) => {
    let aVal = a[sortBy.value] ?? '';
    let bVal = b[sortBy.value] ?? '';
    if (typeof aVal === 'string') aVal = aVal.toLowerCase();
    if (typeof bVal === 'string') bVal = bVal.toLowerCase();
    if (aVal < bVal) return sortOrder.value === 'asc' ? -1 : 1;
    if (aVal > bVal) return sortOrder.value === 'asc' ? 1 : -1;
    return 0;
  });
});

function toggleSort(field) {
  if (sortBy.value === field) { sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc'; }
  else { sortBy.value = field; sortOrder.value = 'asc'; }
}

onMounted(() => { fetchWarehouses(); });
onBeforeUnmount(() => { clearTimeout(debounceTimer); });

async function fetchWarehouses(page) {
  loading.value = true;
  try {
    const params = { page: page || 1, per_page: perPage.value };
    if (search.value) params.search = search.value;
    const { data } = await axios.get('/warehouses', { params });
    warehouses.value = data.data ?? data;
    meta.value = data.meta ?? null;
  } catch { showToast($t('page.warehouses.load_error'), 'error'); } finally { loading.value = false; }
}

function resetFilters() { search.value = ''; }

watch([search, perPage], () => {
  if (suppressFilterWatch) return;
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(fetchWarehouses, 300);
});

function changePage(page) {
  if (page < 1 || (meta.value && page > meta.value.last_page)) return;
  fetchWarehouses(page);
}

function confirmDelete(w) { deleteTarget.value = w; }

async function executeDelete() {
  if (!deleteTarget.value) return;
  const w = deleteTarget.value;
  const id = w.id;
  const currentPage = meta.value?.current_page || 1;
  deleteTarget.value = null;
  try {
    await axios.delete(`/warehouses/${id}`);
    showToast($t('page.warehouses.deleted', { name: w.name }), 'success');
    const isLastItemOfLastPage = warehouses.value.length === 1 && meta.value?.last_page > 1 && currentPage === meta.value.last_page;
    fetchWarehouses(isLastItemOfLastPage ? currentPage - 1 : currentPage);
  } catch (err) {
    if (err.response?.status === 409 || (err.response?.data?.message && err.response.status !== 403)) {
      showToast(err.response.data.message || $t('page.warehouses.delete_blocked'), 'error');
    } else { toastApiError(err, showToast, $t, 'common.delete_error'); }
  }
}
</script>
