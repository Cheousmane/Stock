<template>
  <AdminLayout>
    <BaseModal :model-value="open" title="" size="wide" :loading="submitting" @update:model-value="onClose">
      <template #header>
        <div>
          <h3 class="text-base font-extrabold tracking-tight text-text-primary">{{ isEdit ? $t('page.credit_notes.edit') : $t('page.credit_notes.new') }}</h3>
          <p class="mt-1 text-xs text-text-tertiary">{{ $t('page.credit_notes.form_help') }}</p>
        </div>
      </template>

      <form @submit.prevent="submit('draft')" class="space-y-5">
        <BaseCard>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <BaseSelect
              v-model="form.invoice_id"
              :label="$t('page.credit_notes.linked_invoice')"
              required
              :options="invoiceOptions"
              :placeholder="$t('page.credit_notes.select_invoice')"
              :error="errors.invoice_id?.[0] || ''"
              @change="onInvoiceChange"
            />
            <BaseInput v-model="form.issue_date" type="date" :label="$t('form.date')" required :error="errors.issue_date?.[0] || ''" />

            <div class="sm:col-span-2 rounded-xl border border-border/70 bg-surface-secondary/40 p-3 text-sm" v-if="selectedInvoice">
              <div class="flex flex-wrap gap-x-4 gap-y-1">
                <span><span class="text-text-tertiary">{{ $t('page.invoices.customer') }} :</span> <span class="font-semibold text-text-primary">{{ selectedInvoice.customer?.name || selectedInvoice.customer_name || '—' }}</span></span>
                <span><span class="text-text-tertiary">{{ $t('invoice.total') }} :</span> <span class="font-semibold text-text-primary">{{ formatXOF(selectedInvoice.total_xof || selectedInvoice.total) }}</span></span>
                <span><span class="text-text-tertiary">{{ $t('page.invoices.balance_due') }} :</span> <span class="font-semibold" :class="Number(selectedInvoice.balance_due_xof) > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-text-primary'">{{ formatXOF(selectedInvoice.balance_due_xof ?? selectedInvoice.total_xof) }}</span></span>
              </div>
            </div>

            <BaseSelect v-model="form.reason_preset" :label="$t('page.credit_notes.reason')" :options="reasonOptions" :error="errors.notes?.[0] || ''" required />
            <BaseInput v-model="form.reason_detail" :label="$t('page.credit_notes.reason_detail')" :placeholder="$t('page.credit_notes.reason_detail_placeholder')" />
          </div>
        </BaseCard>

        <BaseCard>
          <div class="space-y-3">
            <div class="hidden md:grid gap-2 px-1 text-[11px] font-bold uppercase tracking-wide text-text-tertiary md:[grid-template-columns:minmax(0,2fr)_minmax(0,1.4fr)_100px_130px_130px_44px]">
              <span>{{ $t('page.stock.product') }}</span>
              <span>{{ $t('form.description') }}</span>
              <span class="text-right">{{ $t('form.quantity') }}</span>
              <span class="text-right">{{ $t('form.unit_price') }}</span>
              <span class="text-right">{{ $t('invoice.total') }}</span>
              <span></span>
            </div>

            <div v-for="(line, index) in form.items" :key="index" class="p-3 rounded-2xl bg-surface-secondary/40 border border-border/60 space-y-2">
              <div class="grid grid-cols-1 md:items-start gap-2 md:[grid-template-columns:minmax(0,2fr)_minmax(0,1.4fr)_100px_130px_130px_44px]">
                <div class="min-w-0 space-y-1">
                  <label class="md:hidden text-[11px] font-semibold text-text-tertiary">{{ $t('page.stock.product') }}</label>
                  <BaseSelect v-model="line.product_id" :options="productLineOptions" :aria-label="$t('page.stock.product')" @change="onProductChange(index)" />
                  <p v-if="line.max_quantity !== null && line.max_quantity !== undefined" class="text-[11px] text-text-tertiary">
                    {{ $t('page.credit_notes.max_qty', { n: line.max_quantity }) }}
                  </p>
                </div>
                <div class="min-w-0 space-y-1">
                  <label class="md:hidden text-[11px] font-semibold text-text-tertiary">{{ $t('form.description') }}</label>
                  <BaseInput v-model="line.description" :placeholder="$t('form.description')" />
                </div>
                <div class="space-y-1">
                  <label class="md:hidden text-[11px] font-semibold text-text-tertiary">{{ $t('form.quantity') }}</label>
                  <input v-model.number="line.quantity" type="number" min="1" :max="line.max_quantity || undefined" step="1" class="pro-form-control text-right font-mono font-semibold" @input="clampLine(index)" />
                </div>
                <div class="space-y-1">
                  <label class="md:hidden text-[11px] font-semibold text-text-tertiary">{{ $t('form.unit_price') }}</label>
                  <input v-model.number="line.unit_price_xof" type="number" min="0" step="1" class="pro-form-control text-right font-mono font-semibold" :readonly="!!form.invoice_id && !!line.product_id" />
                </div>
                <div class="space-y-1">
                  <label class="md:hidden text-[11px] font-semibold text-text-tertiary">{{ $t('invoice.total') }}</label>
                  <div class="px-1 py-2 text-sm font-mono font-black text-text-primary text-right tabular-nums whitespace-nowrap">{{ formatXOF(lineTotal(line)) }}</div>
                </div>
                <div class="flex items-center md:justify-end">
                  <button type="button" @click="removeLine(index)" class="pro-icon-btn hover:!text-red-600 hover:!bg-red-500/10" :aria-label="$t('common.delete')" :disabled="form.items.length === 1">
                    <XMarkIcon class="w-4 h-4" />
                  </button>
                </div>
              </div>
              <p v-if="lineError(index)" class="text-xs font-medium text-red-500">{{ lineError(index) }}</p>
            </div>

            <button type="button" @click="addLine" class="inline-flex items-center gap-2 text-sm font-semibold text-[var(--dash-accent)] hover:underline px-1">
              <PlusIcon class="w-4 h-4" />{{ $t('common.add_line') }}
            </button>
          </div>
        </BaseCard>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
          <BaseCard>
            <div class="space-y-3">
              <p class="text-sm font-semibold text-text-primary">{{ $t('page.credit_notes.impact_title') }}</p>
              <p class="text-sm text-text-secondary">
                <span v-if="selectedInvoice">{{ $t('page.credit_notes.impact_balance', { before: formatXOF(selectedInvoice.balance_due_xof ?? selectedInvoice.total_xof), after: formatXOF(projectedBalance) }) }}</span>
                <span v-else>{{ $t('page.credit_notes.impact_hint') }}</span>
              </p>
              <p class="text-xs text-text-tertiary">{{ $t('page.credit_notes.impact_note') }}</p>
            </div>
          </BaseCard>

          <BaseCard>
            <div class="space-y-2.5 p-1">
              <div class="flex justify-between text-sm">
                <span class="text-text-tertiary">{{ $t('page.invoices.total_ht') }}</span>
                <span class="font-semibold font-mono text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(subtotal) }}</span>
              </div>
              <div class="flex justify-between text-sm">
                <span class="text-text-tertiary">{{ $t('page.invoices.vat') }}</span>
                <span class="font-semibold font-mono text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(taxTotal) }}</span>
              </div>
              <div class="flex justify-between text-base font-black border-t border-border/80 pt-3">
                <span class="text-text-primary">{{ $t('page.invoices.total_ttc') }}</span>
                <span class="text-text-primary font-mono tabular-nums whitespace-nowrap">{{ formatXOF(total) }}</span>
              </div>
            </div>
          </BaseCard>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3">
          <BaseButton variant="ghost" type="button" @click="onClose">{{ $t('common.cancel') }}</BaseButton>
          <BaseButton variant="secondary" type="submit" :loading="submittingMode === 'draft'" :disabled="submitting || !canSubmit">
            {{ $t('page.credit_notes.save_draft') }}
          </BaseButton>
          <BaseButton v-if="!isEdit" variant="primary" type="button" :loading="submittingMode === 'emit'" :disabled="submitting || !canSubmit" @click="submit('emit')">
            {{ $t('page.credit_notes.emit') }}
          </BaseButton>
        </div>
      </form>
    </BaseModal>
  </AdminLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted, inject, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import axios from 'axios';
import AdminLayout from '../../Components/AdminLayout.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseCard from '../../Components/ui/BaseCard.vue';
import BaseInput from '../../Components/ui/BaseInput.vue';
import BaseModal from '../../Components/ui/BaseModal.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';
import { PlusIcon, XMarkIcon } from '@heroicons/vue/24/outline';

const route = useRoute();
const router = useRouter();
const { t: $t } = useI18n();
const showToast = inject('showToast', (msg, type) => console.log('[toast]', type, msg));
const isEdit = computed(() => !!route.params.id);
const submittingMode = ref(null);
const submitting = computed(() => submittingMode.value !== null);
const errors = reactive({});
const open = ref(true);
const invoices = ref([]);
const products = ref([]);
const selectedInvoice = ref(null);

const form = reactive({
  invoice_id: route.query.invoice_id ? String(route.query.invoice_id) : '',
  customer_id: '',
  issue_date: new Date().toISOString().slice(0, 10),
  reason_preset: '',
  reason_detail: '',
  items: [{ product_id: '', description: '', quantity: 1, unit_price_xof: 0, tax_rate: 0, max_quantity: null }],
});

const reasonOptions = computed(() => [
  { value: '', label: $t('form.select') },
  { value: 'Retour de marchandise', label: $t('page.credit_notes.reason_return') },
  { value: 'Erreur de facturation', label: $t('page.credit_notes.reason_billing_error') },
  { value: 'Remise commerciale', label: $t('page.credit_notes.reason_discount') },
  { value: 'Produit défectueux', label: $t('page.credit_notes.reason_defective') },
  { value: 'Annulation', label: $t('page.credit_notes.reason_cancel') },
  { value: 'Autre', label: $t('common.other') },
]);

const invoiceOptions = computed(() => [
  { value: '', label: $t('page.credit_notes.select_invoice') },
  ...invoices.value
    .filter((i) => ['sent', 'paid', 'partial', 'overdue'].includes(i.status))
    .map((i) => ({
      value: String(i.id),
      label: `${i.number} · ${i.customer?.name || i.customer_name || '—'} · ${formatXOF(i.total_xof || i.total)}`,
    })),
]);

const productLineOptions = computed(() => [
  { value: '', label: $t('form.select') },
  ...products.value.map((p) => ({ value: String(p.id), label: `${p.name}${p.sku ? ` (${p.sku})` : ''}` })),
]);

const canSubmit = computed(() => {
  if (!form.invoice_id || !form.issue_date || !form.reason_preset) return false;
  return form.items.some((l) => Number(l.quantity) > 0 && (l.product_id || String(l.description || '').trim()));
});

const subtotal = computed(() => form.items.reduce((s, l) => s + (Number(l.quantity) || 0) * (Number(l.unit_price_xof) || 0), 0));
const taxTotal = computed(() => form.items.reduce((s, l) => s + ((Number(l.quantity) || 0) * (Number(l.unit_price_xof) || 0) * (Number(l.tax_rate) || 0) / 100), 0));
const total = computed(() => subtotal.value + taxTotal.value);
const projectedBalance = computed(() => Math.max(0, Number(selectedInvoice.value?.balance_due_xof ?? selectedInvoice.value?.total_xof ?? 0) - total.value));

function onClose() { open.value = false; router.push({ name: 'CreditNotes' }); }
function formatXOF(n) { return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(n) || 0)} FCFA`; }
function lineTotal(line) { return (Number(line.quantity) || 0) * (Number(line.unit_price_xof) || 0) * (1 + (Number(line.tax_rate) || 0) / 100); }
function lineError(index) { const e = errors[`items.${index}.quantity`] || errors[`items.${index}.product_id`] || errors[`items.${index}.description`]; return Array.isArray(e) ? e[0] : (e || ''); }

function addLine() { form.items.push({ product_id: '', description: '', quantity: 1, unit_price_xof: 0, tax_rate: 0, max_quantity: null }); }
function removeLine(i) { if (form.items.length > 1) form.items.splice(i, 1); }
function clampLine(index) {
  const line = form.items[index];
  if (line.max_quantity !== null && line.max_quantity !== undefined && Number(line.quantity) > Number(line.max_quantity)) {
    line.quantity = Number(line.max_quantity);
  }
}

function onProductChange(index) {
  const line = form.items[index];
  const p = products.value.find((x) => String(x.id) === String(line.product_id));
  if (p) {
    line.description = p.name;
    line.unit_price_xof = Number(p.price_xof) || 0;
  }
}

async function onInvoiceChange() {
  selectedInvoice.value = null;
  if (!form.invoice_id) return;
  try {
    const { data } = await axios.get(`/invoices/${form.invoice_id}`);
    const inv = data.data ?? data;
    selectedInvoice.value = inv;
    form.customer_id = String(inv.customer_id ?? inv.customer?.id ?? '');
    // Prefill lines from invoice items
    const items = inv.items || [];
    if (items.length) {
      form.items = items.map((it) => ({
        product_id: it.product_id ? String(it.product_id) : '',
        description: it.description || it.product?.name || '',
        quantity: Number(it.quantity) || 1,
        unit_price_xof: Number(it.unit_price_xof ?? it.unit_price ?? 0),
        tax_rate: Number(it.tax_rate) || 0,
        max_quantity: Number(it.quantity) || 1,
      }));
    }
  } catch {
    showToast($t('common.load_error'), 'error');
  }
}

watch(() => route.query.invoice_id, (v) => { if (v && !form.invoice_id) { form.invoice_id = String(v); onInvoiceChange(); } });

onMounted(async () => {
  try {
    const [invRes, prodRes] = await Promise.all([
      axios.get('/invoices', { params: { per_page: 100 } }),
      axios.get('/products', { params: { per_page: 100 } }),
    ]);
    invoices.value = invRes.data.data ?? invRes.data ?? [];
    products.value = prodRes.data.data ?? prodRes.data ?? [];
  } catch { /* silent */ }

  if (form.invoice_id) await onInvoiceChange();

  if (isEdit.value) {
    try {
      const { data } = await axios.get(`/credit-notes/${route.params.id}`);
      const item = data.data ?? data;
      form.invoice_id = item.invoice_id ? String(item.invoice_id) : '';
      form.customer_id = item.customer_id ? String(item.customer_id) : '';
      form.issue_date = item.issue_date?.slice(0,10) || item.date || form.issue_date;
      form.reason_preset = item.notes || '';
      form.reason_detail = '';
      if (item.items?.length) {
        form.items = item.items.map((i) => ({
          product_id: i.product_id ? String(i.product_id) : '',
          description: i.description || '',
          quantity: Number(i.quantity) || 1,
          unit_price_xof: Number(i.unit_price_xof ?? i.unit_price ?? 0),
          tax_rate: Number(i.tax_rate) || 0,
          max_quantity: null,
        }));
      }
      if (form.invoice_id) await onInvoiceChange();
    } catch {
      showToast($t('page.credit_notes.load_error'), 'error');
      router.push({ name: 'CreditNotes' });
    }
  }
});

async function submit(mode = 'draft') {
  if (submitting.value) return;
  if (!form.invoice_id) { showToast($t('page.credit_notes.select_invoice'), 'error'); return; }
  if (!form.customer_id && selectedInvoice.value) form.customer_id = String(selectedInvoice.value.customer_id ?? selectedInvoice.value.customer?.id ?? '');
  if (!form.customer_id) { showToast($t('common.validation_error'), 'error'); return; }
  if (!form.reason_preset) { showToast($t('common.required'), 'error'); return; }

  submittingMode.value = mode;
  Object.keys(errors).forEach((k) => delete errors[k]);
  try {
    const payload = {
      customer_id: Number(form.customer_id),
      invoice_id: form.invoice_id ? Number(form.invoice_id) : null,
      issue_date: form.issue_date,
      notes: [form.reason_preset, String(form.reason_detail || '').trim()].filter(Boolean).join(' — '),
      items: form.items
        .filter((l) => Number(l.quantity) > 0)
        .map((l) => ({
          product_id: l.product_id ? Number(l.product_id) : null,
          description: String(l.description || '').trim() || null,
          quantity: Number(l.quantity) || 1,
          unit_price_xof: Math.round(Number(l.unit_price_xof) || 0),
          tax_rate: Number(l.tax_rate) || 0,
        })),
    };

    let creditNote;
    if (isEdit.value) {
      const { data } = await axios.put(`/credit-notes/${route.params.id}`, payload);
      creditNote = data.data ?? data;
    } else {
      const { data } = await axios.post('/credit-notes', payload);
      creditNote = data.data ?? data;
      if (mode === 'emit' && creditNote?.id) {
        try {
          await axios.post(`/credit-notes/${creditNote.id}/validate`, {});
        } catch (e) {
          showToast(t('page.credit_notes.emit_failed'), 'warning');
          router.push({ name: 'CreditNoteShow', params: { id: creditNote.id } });
          return;
        }
      }
    }

    showToast(isEdit.value ? $t('page.credit_notes.updated') : (mode === 'emit' ? $t('page.credit_notes.emitted') : $t('page.credit_notes.created')), 'success');
    router.push(isEdit.value || (mode === 'emit' && creditNote?.id) ? { name: 'CreditNoteShow', params: { id: creditNote?.id || route.params.id } } : { name: 'CreditNotes' });
  } catch (err) {
    if (err.response?.status === 422) {
      const apiErrors = err.response.data.errors || {};
      Object.keys(apiErrors).forEach((k) => { errors[k] = apiErrors[k]; });
      const first = Object.values(apiErrors).flat()[0];
      if (first) showToast(first, 'error');
      else showToast($t('common.validation_error'), 'error');
    } else {
      showToast(err.response?.data?.message || $t('common.save_error'), 'error');
    }
  } finally {
    submittingMode.value = null;
  }
}
</script>
