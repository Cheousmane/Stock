<template>
  <AdminLayout>
    <div class="space-y-6">
      <div v-if="loading" class="py-12">
        <BaseSkeleton :count="4" />
      </div>

      <div v-else-if="error" class="py-12 text-center text-text-tertiary">{{ error }}</div>

      <template v-else-if="product">
        <nav class="flex items-center gap-1.5 text-sm text-text-tertiary">
          <router-link :to="{ name: 'Products' }" class="font-medium hover:text-text-primary transition-colors">
            {{ $t('page.products.title') }}
          </router-link>
          <ChevronRightIcon class="w-4 h-4 text-text-tertiary/70" />
          <span class="font-medium text-text-primary truncate">{{ product.name }}</span>
        </nav>

        <BasePageHeader :title="product.name">
          <template #badge>
            <BaseBadge :variant="product.is_active ? 'success' : 'default'" size="sm" dot>
              {{ product.is_active ? $t('status.active') : $t('status.inactive') }}
            </BaseBadge>
            <BaseBadge v-if="stockState === 'out'" variant="danger" size="sm" dot>
              {{ $t('status.out_of_stock') }}
            </BaseBadge>
            <BaseBadge v-else-if="stockState === 'low'" variant="warning" size="sm" dot>
              {{ $t('status.low_stock') }}
            </BaseBadge>
          </template>
          <template #actions>
            <BaseButton variant="secondary" size="sm" :to="{ name: 'ProductEdit', params: { id: product.id } }">
              <PencilIcon class="w-4 h-4" />{{ $t('common.edit') }}
            </BaseButton>
            <BaseButton variant="secondary" size="sm" :loading="duplicating" @click="duplicateProduct">
              <DocumentDuplicateIcon class="w-4 h-4" />{{ $t('page.products.duplicate') }}
            </BaseButton>
            <BaseButton variant="danger-ghost" size="sm" @click="deleteOpen = true">
              <ArchiveBoxIcon class="w-4 h-4" />{{ $t('page.products.delete_or_archive') }}
            </BaseButton>
            <BaseButton variant="secondary" size="sm" :to="{ name: 'Products' }">
              <ArrowLeftIcon class="w-4 h-4" />{{ $t('common.back') }}
            </BaseButton>
          </template>
        </BasePageHeader>

        <!-- Indicateurs clés -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="rounded-2xl border border-border bg-surface p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.sale_price_label') }}</p>
            <p class="mt-1 text-xl font-extrabold text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(product.price_xof) }}</p>
          </div>
          <div class="rounded-2xl border border-border bg-surface p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.total_stock') }}</p>
            <div class="mt-1 flex items-center gap-2">
              <p class="text-xl font-extrabold tabular-nums" :class="stockTextClass">{{ product.quantity }}<span v-if="unitLabel" class="ml-1 text-sm font-semibold text-text-tertiary">{{ unitLabel }}</span></p>
              <BaseBadge v-if="stockState === 'out'" variant="danger" size="xs">{{ $t('status.out_of_stock') }}</BaseBadge>
              <BaseBadge v-else-if="stockState === 'low'" variant="warning" size="xs">{{ $t('status.low_stock') }}</BaseBadge>
            </div>
            <p class="mt-1 text-[11px] font-medium text-text-tertiary">
              <span v-if="product.min_stock > 0">{{ $t('page.products.alert_threshold', { n: product.min_stock, unit: unitLabel || $t('page.products.unit_generic_base') }) }}</span>
              <span v-else>{{ $t('page.products.no_threshold') }}</span>
            </p>
          </div>
          <div class="rounded-2xl border border-border bg-surface p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.margin_cost_label') }}</p>
            <template v-if="hasMargin">
              <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap" :class="marginClass">{{ formatXOF(marginAmount) }}</p>
              <p class="text-[11px] font-medium text-text-tertiary">{{ marginPercent }} % {{ $t('page.products.margin_on_cost_short') }}</p>
            </template>
            <p v-else class="mt-1 text-xl font-extrabold text-text-tertiary">—</p>
          </div>
        </div>

        <!-- Informations -->
        <BaseCard :title="$t('page.products.information')" padding="lg">
          <div class="flex flex-col sm:flex-row gap-6">
            <div class="shrink-0">
              <div class="w-28 h-28 sm:w-36 sm:h-36 rounded-2xl overflow-hidden border border-border bg-surface-tertiary">
                <img
                  v-if="product.image_url && !imageError"
                  :src="product.image_url"
                  :alt="product.name"
                  class="w-full h-full object-cover"
                  @error="imageError = true"
                />
                <div v-else class="w-full h-full flex items-center justify-center bg-[var(--dash-accent)]/10">
                  <span class="text-2xl font-extrabold text-[var(--dash-accent)]">{{ initials }}</span>
                </div>
              </div>
            </div>

            <dl class="flex-1 min-w-0 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
              <div>
                <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.name_label') }}</dt>
                <dd class="mt-1 font-medium text-text-primary break-words">{{ product.name }}</dd>
              </div>
              <div>
                <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.sku_label') }}</dt>
                <dd class="mt-1 text-text-primary font-mono break-words">{{ product.sku || '—' }}</dd>
              </div>
              <div>
                <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.barcode_label') }}</dt>
                <dd class="mt-1 text-text-primary font-mono break-words">{{ product.barcode || '—' }}</dd>
              </div>
              <div>
                <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.category_label') }}</dt>
                <dd class="mt-1">
                  <BaseBadge v-if="product.category_name" variant="default" size="xs" class="normal-case tracking-normal">
                    {{ product.category_name }}
                  </BaseBadge>
                  <span v-else class="text-text-tertiary">—</span>
                </dd>
              </div>
              <div>
                <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.unit_label') }}</dt>
                <dd class="mt-1 text-text-primary">{{ product.unit_name || $t('page.products.no_unit') }}</dd>
              </div>
              <div>
                <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.supplier_label') }}</dt>
                <dd class="mt-1 text-text-primary break-words">
                  <span v-if="product.supplier_name">{{ product.supplier_name }}</span>
                  <router-link v-else :to="{ name: 'PurchaseOrderCreate' }" class="text-[var(--dash-accent)] font-medium hover:underline">
                    {{ $t('page.products.link_supplier') }}
                  </router-link>
                </dd>
              </div>

              <div class="sm:col-span-2">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.description_label') }}</dt>
                <dd class="mt-1 text-text-primary whitespace-pre-line break-words">{{ product.description || '—' }}</dd>
              </div>

              <div class="sm:col-span-2 pt-1">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.prices') }}</dt>
                <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3">
                  <div class="flex items-baseline justify-between gap-3 border-b border-border/60 pb-2">
                    <span class="text-text-secondary">{{ $t('page.products.sale_price_label') }}</span>
                    <span class="font-semibold text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(product.price_xof) }}</span>
                  </div>
                  <div v-if="buyPrice > 0" class="flex items-baseline justify-between gap-3 border-b border-border/60 pb-2">
                    <span class="text-text-secondary">{{ $t('page.products.purchase_price_label') }}</span>
                    <span class="font-semibold text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(buyPrice) }}</span>
                  </div>
                  <div v-if="hasMargin" class="flex items-baseline justify-between gap-3 border-b border-border/60 pb-2">
                    <span class="text-text-secondary">{{ $t('page.products.margin_cost_label') }}</span>
                    <span class="font-semibold tabular-nums whitespace-nowrap" :class="marginClass">
                      {{ formatXOF(marginAmount) }} <span class="text-xs font-medium text-text-tertiary">({{ marginPercent }} %)</span>
                    </span>
                  </div>
                  <div v-if="product.wholesale_price_xof > 0" class="flex items-baseline justify-between gap-3 border-b border-border/60 pb-2">
                    <span class="text-text-secondary">{{ $t('page.products.wholesale_price_label') }}</span>
                    <span class="font-semibold text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(product.wholesale_price_xof) }}</span>
                  </div>
                  <div v-if="product.cost_price_xof > 0" class="flex items-baseline justify-between gap-3 border-b border-border/60 pb-2">
                    <span class="text-text-secondary">{{ $t('page.products.cost_price_label') }}</span>
                    <span class="font-semibold text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(product.cost_price_xof) }}</span>
                  </div>
                </div>
                <p v-if="hasMargin" class="mt-2 text-[11px] font-medium text-text-tertiary">
                  {{ $t('page.products.margin_cost_help', { sale: marginPercentOnSale }) }}
                </p>
              </div>

              <div>
                <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.created_at_label') }}</dt>
                <dd class="mt-1 text-text-secondary">{{ formatDate(product.created_at) }}</dd>
              </div>
              <div>
                <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.updated_at_label') }}</dt>
                <dd class="mt-1 text-text-secondary">{{ formatDate(product.updated_at) }}</dd>
              </div>
            </dl>
          </div>
        </BaseCard>

        <!-- Stock -->
        <BaseCard :title="$t('page.products.stock_by_warehouse')" padding="lg">
          <template #actions>
            <BaseButton variant="secondary" size="sm" @click="openAdjust">
              <AdjustmentsHorizontalIcon class="w-4 h-4" />{{ $t('page.products.adjust_stock') }}
            </BaseButton>
          </template>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="rounded-xl border border-border bg-surface-secondary/40 p-4">
              <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.stock_value') }}</p>
              <p class="mt-1 text-2xl font-extrabold text-text-primary tabular-nums whitespace-nowrap">
                {{ stockValue !== null ? formatXOF(stockValue) : '—' }}
              </p>
              <p class="mt-1 text-xs font-medium text-text-tertiary">
                <span v-if="stockValue !== null">{{ $t('page.products.stock_value_hint', { qty: product.quantity, unit: unitLabel || $t('page.products.unit_generic'), price: formatXOF(buyPrice) }) }}</span>
                <span v-else>{{ $t('page.products.stock_value_no_cost') }}</span>
              </p>
            </div>
            <div class="rounded-xl border border-border bg-surface-secondary/40 p-4">
              <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.products.sales_last_30_days') }}</p>
              <p class="mt-1 text-2xl font-extrabold text-text-primary tabular-nums">
                {{ formatCount(product.sales_last_30_days ?? 0, (product.unit_name || $t('page.products.unit_generic_base')).toLowerCase()) }}
                <span class="ml-1 text-sm font-semibold text-text-tertiary">{{ soldLabel(product.sales_last_30_days ?? 0) }}</span>
              </p>
              <p class="mt-1 text-xs font-medium text-text-tertiary">{{ $t('page.products.sales_window') }}</p>
            </div>
          </div>

          <div v-if="stockState === 'out'" class="mt-4 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-3.5 dark:border-red-500/25 dark:bg-red-500/10">
            <ExclamationTriangleIcon class="w-5 h-5 text-red-500 shrink-0" />
            <p class="text-sm font-medium text-red-700 dark:text-red-300">{{ $t('page.products.out_of_stock_hint') }}</p>
          </div>
          <div v-else-if="stockState === 'low'" class="mt-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3.5 dark:border-amber-500/25 dark:bg-amber-500/10">
            <ExclamationTriangleIcon class="w-5 h-5 text-amber-500 shrink-0" />
            <p class="text-sm font-medium text-amber-700 dark:text-amber-300">{{ $t('page.products.low_stock_hint') }}</p>
          </div>

          <div class="mt-5">
            <div v-if="stocks.length === 0" class="text-sm text-text-tertiary">{{ $t('page.products.no_stock') }}</div>
            <div v-else class="overflow-x-auto">
              <table class="w-full min-w-[480px] divide-y divide-border">
                <thead class="bg-surface-secondary">
                  <tr>
                    <th class="px-4 py-3 text-xs font-medium tracking-wider text-left text-text-tertiary uppercase">{{ $t('form.warehouse') }}</th>
                    <th class="px-4 py-3 text-xs font-medium tracking-wider text-right text-text-tertiary uppercase">{{ $t('page.products.current_stock') }}</th>
                    <th class="px-4 py-3 text-xs font-medium tracking-wider text-right text-text-tertiary uppercase">{{ $t('page.products.available_stock') }}</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-border">
                  <tr v-for="s in stocks" :key="s.id || s.warehouse_id || s.warehouse_name" class="hover:bg-surface-secondary">
                    <td class="px-4 py-3 text-sm text-text-primary">{{ s.warehouse_name || s.warehouse?.name || $t('page.products.main_warehouse') }}</td>
                    <td class="px-4 py-3 text-sm text-right text-text-primary tabular-nums whitespace-nowrap">{{ s.quantity ?? 0 }}</td>
                    <td class="px-4 py-3 text-sm text-right text-text-tertiary tabular-nums whitespace-nowrap">{{ s.available_quantity ?? s.quantity ?? 0 }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </BaseCard>

        <!-- Mouvements -->
        <BaseCard :title="$t('page.products.stock_movements')" padding="lg">
          <div v-if="movements.length === 0" class="text-sm text-text-tertiary">
            <p>{{ $t('page.products.no_movements') }}</p>
            <p class="mt-1 text-xs">
              {{ product.quantity > 0 ? $t('page.products.no_movements_but_stock', { qty: product.quantity, unit: unitLabel || $t('page.products.unit_generic') }) : $t('page.products.no_movements_hint') }}
            </p>
          </div>
          <div v-else class="overflow-x-auto">
            <table class="w-full min-w-[640px] divide-y divide-border">
              <thead class="bg-surface-secondary">
                <tr>
                  <th class="px-4 py-3 text-xs font-medium tracking-wider text-left text-text-tertiary uppercase">{{ $t('common.date') }}</th>
                  <th class="px-4 py-3 text-xs font-medium tracking-wider text-center text-text-tertiary uppercase">{{ $t('common.type') }}</th>
                  <th class="px-4 py-3 text-xs font-medium tracking-wider text-right text-text-tertiary uppercase">{{ $t('common.quantity') }}</th>
                  <th class="px-4 py-3 text-xs font-medium tracking-wider text-right text-text-tertiary uppercase">{{ $t('page.products.movement_before_after') }}</th>
                  <th class="px-4 py-3 text-xs font-medium tracking-wider text-left text-text-tertiary uppercase">{{ $t('common.reference') }}</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border">
                <tr v-for="m in movements" :key="m.id" class="hover:bg-surface-secondary">
                  <td class="px-4 py-3 text-sm text-text-tertiary whitespace-nowrap">{{ formatDate(m.created_at) }}</td>
                  <td class="px-4 py-3 text-center">
                    <BaseBadge :variant="movementMeta(m).variant" size="xs">{{ movementMeta(m).label }}</BaseBadge>
                  </td>
                  <td class="px-4 py-3 text-sm text-right font-semibold tabular-nums whitespace-nowrap" :class="movementSign(m) > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'">
                    {{ movementSign(m) > 0 ? '+' : '−' }}{{ Math.abs(m.quantity) }}
                  </td>
                  <td class="px-4 py-3 text-sm text-right text-text-secondary tabular-nums whitespace-nowrap">{{ m.before_quantity ?? '—' }} → {{ m.after_quantity ?? '—' }}</td>
                  <td class="px-4 py-3 text-sm text-text-tertiary break-words">
                    <router-link
                      v-if="movementReferenceRoute(m)"
                      :to="movementReferenceRoute(m)"
                      class="text-[var(--dash-accent)] font-medium hover:underline"
                    >
                      {{ m.reason || $t('page.products.view_source') }}
                    </router-link>
                    <span v-else>{{ m.reason || '—' }}</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </BaseCard>

        <!-- Modale d'ajustement de stock -->
        <BaseModal v-model="adjustOpen" :title="$t('page.products.adjust_stock')" size="sm">
          <div class="space-y-4">
            <BaseSelect
              v-model="adjustForm.type"
              :label="$t('page.products.adjust_type')"
              :options="[
                { value: 'in', label: $t('status.entry') },
                { value: 'out', label: $t('status.exit') },
              ]"
            />
            <BaseInput
              v-model="adjustForm.quantity"
              type="number"
              min="1"
              :label="$t('page.products.adjust_quantity')"
              :hint="$t('page.products.adjust_quantity_hint', { unit: unitLabel || $t('page.products.unit_generic') })"
              required
            />
            <BaseInput
              v-model="adjustForm.reason"
              :label="$t('page.products.adjust_reason')"
              :placeholder="$t('page.products.adjust_reason_placeholder')"
            />
            <p v-if="adjustError" class="text-xs font-medium text-red-500">{{ adjustError }}</p>
          </div>
          <template #footer>
            <BaseButton variant="ghost" @click="adjustOpen = false">{{ $t('common.cancel') }}</BaseButton>
            <BaseButton :loading="adjustSaving" @click="submitAdjust">{{ $t('page.products.adjust_submit') }}</BaseButton>
          </template>
        </BaseModal>

        <!-- Modale de suppression / archivage -->
        <BaseModal v-model="deleteOpen" :title="$t('page.products.delete_confirm')" size="sm">
          <p class="text-sm text-text-secondary">
            {{ $t('page.products.delete_question', { name: product.name }) }}
          </p>
          <p class="mt-2 text-xs font-medium text-text-tertiary">{{ $t('page.products.delete_archive_note') }}</p>
          <template #footer>
            <BaseButton variant="ghost" @click="deleteOpen = false">{{ $t('common.cancel') }}</BaseButton>
            <BaseButton variant="danger" :loading="deleting" @click="executeDelete">{{ $t('common.delete') }}</BaseButton>
          </template>
        </BaseModal>
      </template>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, inject, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import axios from 'axios';
import { useI18n } from 'vue-i18n';
import { toastApiError } from '../../utils/api';
import AdminLayout from '../../Components/AdminLayout.vue';
import BaseBadge from '../../Components/ui/BaseBadge.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseCard from '../../Components/ui/BaseCard.vue';
import BasePageHeader from '../../Components/ui/BasePageHeader.vue';
import BaseSkeleton from '../../Components/ui/BaseSkeleton.vue';
import BaseModal from '../../Components/ui/BaseModal.vue';
import BaseInput from '../../Components/ui/BaseInput.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';
import {
  PencilIcon,
  ArrowLeftIcon,
  DocumentDuplicateIcon,
  ArchiveBoxIcon,
  AdjustmentsHorizontalIcon,
  ExclamationTriangleIcon,
  ChevronRightIcon,
} from '@heroicons/vue/24/outline';

const { t } = useI18n();
const route = useRoute();
const router = useRouter();
const showToast = inject('showToast');

const product = ref(null);
const loading = ref(true);
const error = ref('');
const stocks = ref([]);
const movements = ref([]);
const imageError = ref(false);
const duplicating = ref(false);
const deleting = ref(false);
const deleteOpen = ref(false);
const adjustOpen = ref(false);
const adjustSaving = ref(false);
const adjustError = ref('');
const adjustForm = ref({ type: 'in', quantity: '', reason: '' });

const initials = computed(() => {
  const parts = String(product.value?.name || '').trim().split(/\s+/).filter(Boolean).slice(0, 2);
  return parts.map((word) => word.charAt(0).toUpperCase()).join('');
});

const buyPrice = computed(() => Number(product.value?.purchase_price_xof) || Number(product.value?.cost_price_xof) || 0);
const hasMargin = computed(() => Number(product.value?.price_xof) > 0 && buyPrice.value > 0);
const marginAmount = computed(() => (Number(product.value?.price_xof) || 0) - buyPrice.value);
const marginPercent = computed(() => (buyPrice.value > 0 ? Math.round((marginAmount.value / buyPrice.value) * 100) : 0));
const marginPercentOnSale = computed(() => {
  const sale = Number(product.value?.price_xof) || 0;
  if (sale <= 0) return '0';
  return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format((marginAmount.value / sale) * 100);
});

const stockValue = computed(() => {
  if (buyPrice.value <= 0) return null;
  return (Number(product.value?.quantity) || 0) * buyPrice.value;
});

const unitLabel = computed(() => {
  const name = product.value?.unit_name || '';
  if (!name) return '';
  const qty = Number(product.value?.quantity) || 0;
  let label = name.charAt(0).toLowerCase() + name.slice(1);
  if (qty > 1 && !label.endsWith('s') && !label.endsWith('x')) label += 's';
  return label;
});

const stockState = computed(() => {
  const qty = Number(product.value?.quantity) || 0;
  const min = Number(product.value?.min_stock) || 0;
  if (qty <= 0) return 'out';
  if (min > 0 && qty <= min) return 'low';
  return '';
});

const stockTextClass = computed(() => {
  if (stockState.value === 'out') return 'text-red-600 dark:text-red-400';
  if (stockState.value === 'low') return 'text-amber-600 dark:text-amber-400';
  return 'text-text-primary';
});

const marginClass = computed(() => {
  if (marginAmount.value < 0) return 'text-red-600 dark:text-red-400';
  if (marginPercent.value < 10) return 'text-amber-600 dark:text-amber-400';
  return 'text-emerald-600 dark:text-emerald-400';
});

function formatXOF(amount) {
  return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(amount) || 0)} FCFA`;
}

function formatCount(n, unit) {
  const qty = Number(n) || 0;
  const label = String(unit || '');
  if (!label) return String(qty);
  // unitLabel() already pluralizes; for explicit count we adapt simply.
  if (qty <= 1) {
    // remove trailing 's'/'x' only when we added it naively; keep simple
    const singular = label.endsWith('s') && !label.endsWith('ss') ? label.slice(0, -1) : label;
    return `${qty} ${singular}`;
  }
  const plural = (label.endsWith('s') || label.endsWith('x')) ? label : `${label}s`;
  return `${qty} ${plural}`;
}

function soldLabel(n) {
  const qty = Number(n) || 0;
  return qty > 1 ? t('page.products.sold_plural') : t('page.products.sold_singular');
}

function formatDate(value) {
  if (!value) return '—';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return '—';
  return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }).format(date);
}

function movementMeta(movement) {
  const map = {
    in: { label: t('status.entry'), variant: 'success' },
    out: { label: t('status.exit'), variant: 'danger' },
    adjustment: { label: t('status.adjustment'), variant: 'warning' },
    transfer: { label: t('status.transfer'), variant: 'info' },
    return: { label: t('status.return'), variant: 'info' },
  };
  return map[movement.type] || { label: movement.type || '—', variant: 'default' };
}

function movementSign(movement) {
  if (movement.type === 'out') return -1;
  if (movement.type === 'in' || movement.type === 'return') return 1;
  const before = Number(movement.before_quantity) || 0;
  const after = Number(movement.after_quantity) || 0;
  return after >= before ? 1 : -1;
}

function movementReferenceRoute(movement) {
  const type = String(movement?.reference_type || '');
  const id = movement?.reference_id;
  if (!type || !id) return null;

  const map = {
    'App\\Models\\Invoice': 'InvoiceShow',
    Invoice: 'InvoiceShow',
    'App\\Models\\Quote': 'QuoteShow',
    Quote: 'QuoteShow',
    'App\\Models\\CreditNote': 'CreditNoteShow',
    CreditNote: 'CreditNoteShow',
    'App\\Models\\DeliveryNote': 'DeliveryNoteShow',
    DeliveryNote: 'DeliveryNoteShow',
    'App\\Models\\PurchaseOrder': 'PurchaseOrderEdit',
    PurchaseOrder: 'PurchaseOrderEdit',
  };

  const name = map[type] || map[type.split('\\').pop()];
  if (!name) return null;

  // Avoid linking a product initial-movement back to the same product page.
  if ((type.endsWith('Product') || type === 'Product') && Number(id) === Number(product.value?.id)) {
    return null;
  }

  return { name, params: { id } };
}

async function fetchProduct() {
  loading.value = true;
  error.value = '';
  try {
    const { data } = await axios.get(`/products/${route.params.id}`);
    const payload = data.data ?? data;
    product.value = payload;
    imageError.value = false;
    const stockRows = payload.stocks || [];
    stocks.value = stockRows.length
      ? stockRows
      : (Number(payload.quantity) > 0
        ? [{ id: 'fallback', warehouse_name: null, quantity: Number(payload.quantity), available_quantity: Number(payload.quantity) }]
        : []);
    movements.value = payload.stock_movements || [];
  } catch (err) {
    error.value = t('page.products.load_error');
    toastApiError(err, showToast, t, 'page.products.load_error');
  } finally {
    loading.value = false;
  }
}

function openAdjust() {
  adjustForm.value = { type: 'in', quantity: '', reason: '' };
  adjustError.value = '';
  adjustOpen.value = true;
}

async function submitAdjust() {
  const quantity = Number(adjustForm.value.quantity);
  if (!Number.isFinite(quantity) || quantity <= 0) {
    adjustError.value = t('page.products.adjust_invalid_quantity');
    return;
  }
  adjustSaving.value = true;
  adjustError.value = '';
  try {
    await axios.post('/stock-movements', {
      product_id: product.value.id,
      type: adjustForm.value.type,
      quantity,
      reason: adjustForm.value.reason || null,
    });
    showToast(t('page.products.adjust_success'), 'success');
    adjustOpen.value = false;
    await fetchProduct();
  } catch (err) {
    adjustError.value = err?.response?.data?.errors?.quantity?.[0]
      || err?.response?.data?.message
      || t('page.products.adjust_error');
  } finally {
    adjustSaving.value = false;
  }
}

async function duplicateProduct() {
  duplicating.value = true;
  try {
    const { data } = await axios.post(`/products/${product.value.id}/duplicate`);
    const copy = data.data ?? data;
    showToast(t('page.products.duplicated'), 'success');
    if (copy?.id) router.push({ name: 'ProductShow', params: { id: copy.id } });
    else await fetchProduct();
  } catch (err) {
    toastApiError(err, showToast, t, 'common.error');
  } finally {
    duplicating.value = false;
  }
}

async function executeDelete() {
  deleting.value = true;
  try {
    const { data } = await axios.delete(`/products/${product.value.id}`);
    const archived = data?.archived === true;
    showToast(archived ? t('page.products.archived_success') : t('page.products.delete_success'), 'success');
    deleteOpen.value = false;
    if (archived) await fetchProduct();
    else router.push({ name: 'Products' });
  } catch (err) {
    toastApiError(err, showToast, t, 'page.products.delete_error');
  } finally {
    deleting.value = false;
  }
}

onMounted(fetchProduct);
</script>
