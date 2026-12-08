<template>
  <AdminLayout>
    <div class="space-y-6">
      <div v-if="loading" class="space-y-4">
        <div v-for="n in 4" :key="n" class="h-16 bg-surface-tertiary rounded-xl animate-pulse"></div>
      </div>

      <template v-else-if="cn">
        <nav class="flex items-center gap-1.5 text-sm text-text-tertiary">
          <router-link :to="{ name: 'CreditNotes' }" class="font-medium hover:text-text-primary transition-colors">{{ $t('page.credit_notes.title') }}</router-link>
          <ChevronRightIcon class="w-4 h-4 text-text-tertiary/70" />
          <span class="font-medium text-text-primary truncate">{{ cn.number }}</span>
        </nav>

        <BasePageHeader :title="$t('page.credit_notes.detail_title')" :subtitle="cn.number">
          <template #badge>
            <BaseBadge :variant="badgeVariant" size="sm" dot>{{ statusLabel(cn.status) }}</BaseBadge>
          </template>
          <template #actions>
            <BaseButton v-if="cn.invoice?.id" variant="secondary" size="sm" :to="{ name: 'InvoiceShow', params: { id: cn.invoice.id } }">
              <DocumentTextIcon class="w-4 h-4" />{{ $t('page.credit_notes.view_invoice') }}
            </BaseButton>
            <BaseButton v-if="cn.status === 'draft'" variant="primary" size="sm" @click="validateCreditNote">
              <CheckIcon class="w-4 h-4" />{{ $t('page.credit_notes.validate') }}
            </BaseButton>
          </template>
        </BasePageHeader>

        <BaseCard padding="lg">
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 p-4 rounded-2xl bg-surface-secondary/50 border border-border/60 mb-6">
            <div>
              <p class="text-[11px] font-extrabold text-text-tertiary uppercase tracking-wider">{{ $t('common.date') }}</p>
              <p class="mt-1 text-sm font-bold text-text-primary whitespace-nowrap">{{ formatDate(cn.issue_date) }}</p>
            </div>
            <div>
              <p class="text-[11px] font-extrabold text-text-tertiary uppercase tracking-wider">{{ $t('page.credit_notes.customer') }}</p>
              <router-link v-if="cn.customer?.id" :to="{ name: 'CustomerShow', params: { id: cn.customer.id } }" class="mt-1 inline-block text-sm font-bold text-[var(--dash-accent)] hover:underline">
                {{ cn.customer?.name || '—' }}
              </router-link>
              <p v-else class="mt-1 text-sm font-bold text-text-primary">—</p>
            </div>
            <div>
              <p class="text-[11px] font-extrabold text-text-tertiary uppercase tracking-wider">{{ $t('page.credit_notes.linked_invoice') }}</p>
              <router-link v-if="cn.invoice?.id" :to="{ name: 'InvoiceShow', params: { id: cn.invoice.id } }" class="mt-1 inline-block text-sm font-bold text-[var(--dash-accent)] hover:underline whitespace-nowrap">
                {{ cn.invoice?.number || '—' }}
              </router-link>
              <p v-else class="mt-1 text-sm font-bold text-text-primary">—</p>
            </div>
            <div>
              <p class="text-[11px] font-extrabold text-text-tertiary uppercase tracking-wider">{{ $t('page.credit_notes.treatment') }}</p>
              <p class="mt-1 text-sm font-bold text-text-primary">{{ treatmentLabel(cn) }}</p>
            </div>
          </div>

          <div class="pro-table-wrap mb-6">
            <div class="overflow-x-auto">
              <table class="w-full min-w-[560px]">
                <thead>
                  <tr class="pro-table-head">
                    <th class="px-5 py-3 text-left">{{ $t('page.products.title') }}</th>
                    <th class="px-5 py-3 text-right whitespace-nowrap">{{ $t('invoice.qty') }}</th>
                    <th class="px-5 py-3 text-right whitespace-nowrap">{{ $t('invoice.unit_price') }}</th>
                    <th class="px-5 py-3 text-right whitespace-nowrap">{{ $t('page.invoices.vat') }}</th>
                    <th class="px-5 py-3 text-right whitespace-nowrap">{{ $t('common.total') }}</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                  <tr v-for="item in cn.items" :key="item.id" class="hover:bg-surface-secondary/30 transition-colors">
                    <td class="px-5 py-3.5 text-sm font-semibold text-text-primary">{{ item.description || item.name || item.product?.name || '—' }}</td>
                    <td class="px-5 py-3.5 text-sm font-semibold text-right text-text-secondary tabular-nums whitespace-nowrap">
                      {{ formatQty(item.quantity) }}<span v-if="unitLabel(item)" class="text-text-tertiary font-medium"> {{ unitLabel(item) }}</span>
                    </td>
                    <td class="px-5 py-3.5 text-sm font-semibold text-right text-text-secondary tabular-nums whitespace-nowrap">{{ formatXOF(item.unit_price_xof) }}</td>
                    <td class="px-5 py-3.5 text-sm font-semibold text-right text-text-secondary tabular-nums whitespace-nowrap">{{ formatRate(item.tax_rate) }}</td>
                    <td class="px-5 py-3.5 text-sm font-black text-right text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(item.total_xof ?? item.subtotal_xof) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <div class="space-y-4">
              <div v-if="cn.notes" class="rounded-2xl border border-border/70 bg-surface-secondary/30 p-4">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-text-tertiary">{{ $t('page.credit_notes.reason') }}</p>
                <p class="mt-2 text-sm text-text-secondary whitespace-pre-line">{{ cn.notes }}</p>
              </div>

              <div class="rounded-2xl border border-border/70 bg-surface-secondary/30 p-4">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-text-tertiary">{{ $t('page.credit_notes.impact_title') }}</p>
                <p class="mt-2 text-sm text-text-secondary">
                  {{ treatmentLabel(cn) }}<span v-if="cn.invoice?.number"> — {{ $t('page.credit_notes.linked_invoice') }} {{ cn.invoice.number }}</span>.
                </p>
                <p v-if="cn.metadata?.restock_warehouse_id" class="mt-1 text-sm text-text-secondary">
                  {{ $t('page.credit_notes.restocked_to') }} : {{ cn.metadata.restock_warehouse_name || cn.metadata.restock_warehouse_id }}
                </p>
              </div>
            </div>

            <div class="w-full lg:max-w-sm lg:ml-auto space-y-2.5 p-5 rounded-2xl bg-surface-secondary/40 border border-border/70">
              <div class="flex justify-between text-sm">
                <span class="text-text-tertiary">{{ $t('page.invoices.total_ht') }}</span>
                <span class="text-text-primary font-mono font-semibold tabular-nums whitespace-nowrap">{{ formatXOF(cn.subtotal_xof) }}</span>
              </div>
              <div class="flex justify-between text-sm">
                <span class="text-text-tertiary">{{ $t('page.invoices.vat') }}</span>
                <span class="text-text-primary font-mono font-semibold tabular-nums whitespace-nowrap">{{ formatXOF(cn.tax_xof) }}</span>
              </div>
              <div v-if="cn.discount_xof" class="flex justify-between text-sm">
                <span class="text-text-tertiary">{{ $t('common.discount') }}</span>
                <span class="font-mono text-text-primary tabular-nums whitespace-nowrap">-{{ formatXOF(cn.discount_xof) }}</span>
              </div>
              <div class="flex justify-between text-base font-black border-t border-border/80 pt-3">
                <span class="text-text-primary">{{ $t('page.invoices.total_ttc') }}</span>
                <span class="text-text-primary font-mono tabular-nums whitespace-nowrap">{{ formatXOF(cn.total_xof) }}</span>
              </div>
            </div>
          </div>
        </BaseCard>

        <div v-if="cn.status === 'draft'" class="flex flex-wrap items-end gap-3">
          <div class="w-full sm:w-72">
            <BaseSelect v-model="warehouseId" :label="$t('page.credit_notes.restock_warehouse')" :options="warehouseOptions" />
          </div>
        </div>
      </template>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, inject, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import AdminLayout from '../../Components/AdminLayout.vue';
import BaseBadge from '../../Components/ui/BaseBadge.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseCard from '../../Components/ui/BaseCard.vue';
import BasePageHeader from '../../Components/ui/BasePageHeader.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';
import { CheckIcon, ChevronRightIcon, DocumentTextIcon } from '@heroicons/vue/24/outline';

const { t } = useI18n();
const route = useRoute();
const router = useRouter();
const showToast = inject('showToast');

const cn = ref(null);
const loading = ref(true);
const warehouses = ref([]);
const warehouseId = ref('');

const warehouseOptions = computed(() => [
  { value: '', label: t('page.credit_notes.restock_none') },
  ...warehouses.value.map((w) => ({ value: String(w.id), label: w.name })),
]);

const badgeVariant = computed(() => ({ draft: 'default', validated: 'info', refunded: 'success' }[cn.value?.status] || 'default'));

function formatXOF(amount) {
  return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(amount) || 0)} FCFA`;
}
function formatDate(value) {
  if (!value) return '—';
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return '—';
  return new Intl.DateTimeFormat('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' }).format(d);
}
function formatQty(value) {
  const n = Number(value);
  if (!Number.isFinite(n)) return '0';
  return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(n);
}
function formatRate(value) {
  const n = Number(value) || 0;
  if (n === 0) return t('page.invoices.vat_exempt');
  return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(n)} %`;
}
function unitLabel(item) {
  return item?.product?.unit?.symbol || item?.product?.unit?.name || '';
}
function statusLabel(status) {
  return ({ draft: t('status.draft'), validated: t('page.credit_notes.status_validated'), refunded: t('status.refunded') }[status] || status);
}
function treatmentLabel(row) {
  if (row?.status === 'refunded') return t('page.credit_notes.treatment_refunded');
  if (row?.status === 'validated') return t('page.credit_notes.treatment_applied');
  return t('page.credit_notes.treatment_draft');
}

async function validateCreditNote() {
  try {
    const payload = { warehouse_id: warehouseId.value || null };
    const res = await axios.post(`/credit-notes/${cn.value.id}/validate`, payload);
    cn.value = res.data.credit_note ?? res.data.data ?? cn.value;
    showToast(res.data.message || t('page.credit_notes.validated_success'), 'success');
  } catch (e) {
    showToast(e.response?.data?.message || t('common.error'), 'error');
  }
}

onMounted(async () => {
  try {
    const [{ data }, wRes] = await Promise.all([
      axios.get(`/credit-notes/${route.params.id}`),
      axios.get('/warehouses', { params: { per_page: 1000 } }).catch(() => ({ data: { data: [] } })),
    ]);
    cn.value = data.data ?? data;
    warehouses.value = wRes.data.data ?? wRes.data ?? [];
  } catch {
    showToast(t('common.load_error'), 'error');
    router.push({ name: 'CreditNotes' });
  } finally {
    loading.value = false;
  }
});
</script>
