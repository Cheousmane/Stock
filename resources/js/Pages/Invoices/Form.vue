<template>
  <AdminLayout>
    <BaseModal :model-value="open" title="" size="wide" :loading="submitting" @update:model-value="onClose">
      <template #header>
        <h3 class="text-base font-extrabold tracking-tight text-text-primary">{{ isEdit ? $t('page.invoices.edit') : $t('page.invoices.new') }}</h3>
      </template>
      <form @submit.prevent="submit('draft')" class="space-y-5">
        <BaseCard>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2 space-y-2">
              <BaseSelect v-model="form.customer_id" :label="$t('page.invoices.customer')" required
                :options="customers.map(c => ({ value: c.id, label: c.email ? `${c.name} (${c.email})` : (c.phone ? `${c.name} (${c.phone})` : c.name) }))"
                :placeholder="$t('form.select_customer')" :error="errors.customer_id?.[0] || ''" />
              <button type="button" class="text-xs font-semibold text-[var(--dash-accent)] hover:underline" @click="showQuickCustomer = !showQuickCustomer">
                {{ showQuickCustomer ? $t('common.cancel') : '+ ' + $t('page.customers.new') }}
              </button>
              <div v-if="showQuickCustomer" class="grid grid-cols-1 sm:grid-cols-3 gap-2 rounded-xl border border-border/70 bg-surface-secondary/40 p-3">
                <input v-model="quickCustomerName" type="text" :placeholder="$t('form.name') + ' *'" class="pro-form-control" />
                <input v-model="quickCustomerPhone" type="tel" :placeholder="$t('form.phone') + ' *'" class="pro-form-control" />
                <BaseButton type="button" variant="primary" size="sm" :loading="quickCustomerSaving" @click="createQuickCustomer">{{ $t('common.save') }}</BaseButton>
              </div>
            </div>
            <BaseInput v-model="form.issue_date" type="date" :label="$t('invoice.issue_date')" required :error="errors.issue_date?.[0] || ''" @change="onIssueDateChange" />
            <div class="space-y-2">
              <BaseInput v-model="form.due_date" type="date" :label="$t('invoice.due_date')" required :error="errors.due_date?.[0] || ''" :min="form.issue_date || undefined" @change="selectedDueDays = null" />
              <div class="flex flex-wrap gap-1.5">
                <button
                  v-for="opt in duePresets"
                  :key="opt.days"
                  type="button"
                  class="px-2 py-1 rounded-md text-[11px] font-semibold border transition-colors"
                  :class="isDuePresetActive(opt.days) ? 'bg-[var(--dash-accent)]/10 border-[var(--dash-accent)]/30 text-[var(--dash-accent)]' : 'border-border/70 text-text-tertiary hover:text-text-primary hover:bg-surface-secondary'"
                  @click="setDueDays(opt.days)"
                >
                  {{ opt.label }}
                </button>
              </div>
            </div>
          </div>
        </BaseCard>

        <BaseCard>
          <div class="space-y-3">
            <div class="hidden md:grid gap-2 px-1 text-[11px] font-bold uppercase tracking-wide text-text-tertiary md:[grid-template-columns:minmax(0,2.2fr)_minmax(0,1.4fr)_90px_120px_120px_72px]">
              <span>{{ $t('page.stock.product') }}</span>
              <span>{{ $t('form.description') }}</span>
              <span class="text-right">{{ $t('form.quantity') }}</span>
              <span class="text-right">{{ $t('form.unit_price') }}</span>
              <span class="text-right">{{ $t('invoice.total') }}</span>
              <span></span>
            </div>

            <div v-for="(line, index) in form.items" :key="index" class="p-3 rounded-2xl bg-surface-secondary/40 border border-border/60 space-y-2">
              <div class="grid grid-cols-1 md:items-start gap-2 md:[grid-template-columns:minmax(0,2.2fr)_minmax(0,1.4fr)_90px_120px_120px_72px]">
                <div class="min-w-0 space-y-1">
                  <label class="md:hidden text-[11px] font-semibold text-text-tertiary">{{ $t('page.stock.product') }}</label>
                  <BaseSelect v-model="line.product_id" :options="productLineOptions" :aria-label="$t('page.stock.product')" @change="selectProduct(index)" />
                  <p v-if="line.product_id && line.product_id !== 'other'" class="text-[11px] font-medium" :class="stockFor(line) <= 0 ? 'text-red-500' : 'text-text-tertiary'">
                    {{ $t('page.invoices.stock_available', { count: stockFor(line) }) }}
                  </p>
                </div>
                <div class="min-w-0 space-y-1">
                  <label class="md:hidden text-[11px] font-semibold text-text-tertiary">{{ $t('form.description') }}</label>
                  <input v-if="line.product_id === 'other'" v-model="line.custom_name" type="text" :placeholder="$t('form.name')" :aria-label="$t('form.name')" class="pro-form-control" />
                  <input v-else v-model="line.description" type="text" :placeholder="$t('form.description')" :aria-label="$t('form.description')" class="pro-form-control" />
                </div>
                <div class="space-y-1">
                  <label class="md:hidden text-[11px] font-semibold text-text-tertiary">{{ $t('form.quantity') }}</label>
                  <input v-model.number="line.quantity" type="number" min="1" @input="calcLine(index)" :placeholder="$t('form.quantity')" :aria-label="$t('form.quantity')"
                    class="pro-form-control text-right font-mono font-semibold"
                    :class="stockError(line) ? '!border-red-500 focus:!ring-red-500/15' : ''" />
                </div>
                <div class="space-y-1">
                  <label class="md:hidden text-[11px] font-semibold text-text-tertiary">{{ $t('form.unit_price') }}</label>
                  <input v-model.number="line.unit_price" type="number" min="0" step="1" @input="calcLine(index)" :placeholder="$t('form.unit_price')" :aria-label="$t('form.unit_price')" class="pro-form-control text-right font-mono font-semibold" />
                </div>
                <div class="space-y-1">
                  <label class="md:hidden text-[11px] font-semibold text-text-tertiary">{{ $t('invoice.total') }}</label>
                  <div class="px-1 py-2 text-sm font-mono font-black text-text-primary text-right tabular-nums whitespace-nowrap">{{ formatXOF(line.total) }}</div>
                </div>
                <div class="flex items-center gap-1 md:justify-end">
                  <button type="button" @click="removeLine(index)" class="pro-icon-btn hover:!text-red-600 hover:!bg-red-500/10" :title="$t('common.remove_line')" :disabled="form.items.length === 1">
                    <XMarkIcon class="w-4 h-4" />
                  </button>
                </div>
              </div>
              <p v-if="stockError(line)" class="text-xs font-bold text-red-500">
                {{ $t('page.invoices.stock_insufficient') }} ({{ $t('page.invoices.stock_available', { count: stockFor(line) }) }})
              </p>
              <p v-if="lineErrors(index)" class="text-xs font-medium text-red-500">{{ lineErrors(index) }}</p>
            </div>

            <button type="button" @click="addLine" class="inline-flex items-center gap-2 text-sm font-semibold text-[var(--dash-accent)] hover:underline px-1">
              <PlusIcon class="w-4 h-4" />{{ $t('common.add_line') }}
            </button>
          </div>
        </BaseCard>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <BaseCard>
            <div class="space-y-4">
              <BaseTextarea v-model="form.notes" :label="$t('page.invoices.notes_label')" :rows="3" :placeholder="$t('page.invoices.notes_placeholder')" />
              <BaseTextarea v-model="form.terms" :label="$t('page.invoices.terms_label')" :rows="2" :placeholder="$t('page.invoices.terms_placeholder')" />
            </div>
          </BaseCard>

          <BaseCard>
            <div class="space-y-3 p-1">
              <div class="flex justify-between text-sm">
                <span class="text-text-tertiary">{{ $t('invoice.subtotal') }}</span>
                <span class="font-semibold font-mono text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(subtotal) }}</span>
              </div>
              <div class="flex justify-between text-sm items-center gap-3">
                <span class="text-text-tertiary">{{ $t('invoice.tax') }}</span>
                <div class="flex items-center gap-2 ml-auto">
                  <input v-model.number="form.tax_rate" type="number" min="0" step="0.01" class="w-20 bg-surface border border-border/80 rounded-lg px-2 py-1.5 text-sm font-mono text-text-primary text-right focus:outline-none focus:border-[var(--dash-accent)]" />
                  <span class="text-xs text-text-tertiary">%</span>
                </div>
                <span class="font-semibold font-mono text-text-primary w-28 text-right tabular-nums whitespace-nowrap">{{ formatXOF(tax) }}</span>
              </div>
              <div class="flex justify-between text-sm items-center gap-3">
                <div class="flex items-center gap-2">
                  <span class="text-text-tertiary">{{ $t('invoice.discount') }}</span>
                  <div class="inline-flex rounded-lg border border-border/70 overflow-hidden">
                    <button type="button" class="px-2 py-1 text-[11px] font-semibold" :class="form.discount_type === 'fixed' ? 'bg-[var(--dash-accent)]/10 text-[var(--dash-accent)]' : 'text-text-tertiary'" @click="form.discount_type='fixed'">FCFA</button>
                    <button type="button" class="px-2 py-1 text-[11px] font-semibold border-l border-border/70" :class="form.discount_type === 'percentage' ? 'bg-[var(--dash-accent)]/10 text-[var(--dash-accent)]' : 'text-text-tertiary'" @click="form.discount_type='percentage'">%</button>
                  </div>
                </div>
                <div class="flex items-center gap-2 ml-auto">
                  <input v-model.number="form.discount" type="number" min="0" :step="form.discount_type === 'percentage' ? '0.01' : '1'" class="w-24 bg-surface border border-border/80 rounded-lg px-2 py-1.5 text-sm font-mono text-text-primary text-right focus:outline-none focus:border-[var(--dash-accent)]" />
                </div>
                <span class="font-semibold font-mono text-emerald-600 dark:text-emerald-400 w-28 text-right tabular-nums whitespace-nowrap">-{{ formatXOF(discountAmount) }}</span>
              </div>
              <div class="flex justify-between text-base font-black border-t border-border/80 pt-3">
                <span class="text-text-primary">{{ $t('invoice.total') }}</span>
                <span class="text-text-primary font-mono tabular-nums whitespace-nowrap">{{ formatXOF(total) }}</span>
              </div>
              <p v-if="errors.discount_xof?.[0]" class="text-xs font-medium text-red-500">{{ errors.discount_xof[0] }}</p>
            </div>
          </BaseCard>
        </div>

        <div class="flex flex-col items-end gap-2">
          <p v-if="!canSubmit" class="text-xs text-text-tertiary">{{ $t('page.invoices.submit_hint') }}</p>
          <div class="flex flex-wrap items-center justify-end gap-3">
            <BaseButton variant="ghost" type="button" @click="onClose">{{ $t('common.cancel') }}</BaseButton>
            <BaseButton variant="secondary" type="submit" :loading="submittingMode === 'draft'" :disabled="submitting || !canSubmit" :title="!canSubmit ? $t('page.invoices.submit_hint') : ''">
              {{ isEdit ? $t('common.save') : $t('page.invoices.save_draft') }}
            </BaseButton>
            <BaseButton v-if="!isEdit" variant="primary" type="button" :loading="submittingMode === 'emit'" :disabled="submitting || !canSubmit" :title="!canSubmit ? $t('page.invoices.submit_hint') : ''" @click="submit('emit')">
              {{ $t('page.invoices.emit_invoice') }}
            </BaseButton>
          </div>
        </div>
      </form>
    </BaseModal>
  </AdminLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted, inject } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import AdminLayout from '../../Components/AdminLayout.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseCard from '../../Components/ui/BaseCard.vue';
import BaseModal from '../../Components/ui/BaseModal.vue';
import BaseInput from '../../Components/ui/BaseInput.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';
import BaseTextarea from '../../Components/ui/BaseTextarea.vue';
import { PlusIcon, XMarkIcon } from '@heroicons/vue/24/outline';

const { t } = useI18n();
const showToast = inject('showToast', (msg, type) => console.log('[toast]', type, msg));

const route = useRoute();
const router = useRouter();
const isEdit = computed(() => !!route.params.id);
const submittingMode = ref(null);
const submitting = computed(() => submittingMode.value !== null);
const customers = ref([]);
const products = ref([]);
const productLineOptions = computed(() => [
  { value: '', label: t('form.select') },
  ...products.value.map((p) => ({ value: p.id, label: `${p.name}${p.sku ? ` (${p.sku})` : ''}` })),
  { value: 'other', label: t('page.invoices.free_line') },
]);
const errors = reactive({});
const open = ref(true);
const showQuickCustomer = ref(false);
const quickCustomerName = ref('');
const quickCustomerPhone = ref('');
const quickCustomerSaving = ref(false);

const duePresets = [
  { days: 0, label: 'Comptant' },
  { days: 15, label: '15 j' },
  { days: 30, label: '30 j' },
  { days: 60, label: '60 j' },
];
const selectedDueDays = ref(30);

function onClose() {
  open.value = false;
  router.push({ name: 'Invoices' });
}

function todayIso() {
  return new Date().toISOString().slice(0, 10);
}
function addDays(dateStr, days) {
  const d = new Date(dateStr || todayIso());
  if (Number.isNaN(d.getTime())) return todayIso();
  d.setDate(d.getDate() + Number(days || 0));
  return d.toISOString().slice(0, 10);
}

const form = reactive({
  customer_id: '',
  issue_date: todayIso(),
  due_date: addDays(todayIso(), 30),
  tax_rate: 0,
  discount: 0,
  discount_type: 'fixed',
  notes: '',
  terms: '',
  items: [{ product_id: '', description: '', quantity: 1, unit_price: 0, total: 0, custom_name: '' }],
});

function isDuePresetActive(days) {
  return form.due_date === addDays(form.issue_date || todayIso(), days);
}

function setDueDays(days) {
  selectedDueDays.value = days;
  form.due_date = addDays(form.issue_date || todayIso(), days);
}
function onIssueDateChange() {
  if (selectedDueDays.value !== null && selectedDueDays.value !== undefined) {
    form.due_date = addDays(form.issue_date || todayIso(), selectedDueDays.value);
    return;
  }
  if (!form.due_date || form.due_date < form.issue_date) {
    form.due_date = addDays(form.issue_date, 30);
  }
}

function formatXOF(amount) {
  return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(amount) || 0)} FCFA`;
}

const subtotal = computed(() => form.items.reduce((s, l) => s + (Number(l.total) || 0), 0));
const tax = computed(() => subtotal.value * (Number(form.tax_rate) || 0) / 100);
const discountAmount = computed(() => {
  const d = Number(form.discount) || 0;
  if (form.discount_type === 'percentage') return Math.min(subtotal.value + tax.value, (subtotal.value + tax.value) * d / 100);
  return Math.min(subtotal.value + tax.value, d);
});
const total = computed(() => Math.max(0, subtotal.value + tax.value - discountAmount.value));

const canSubmit = computed(() => {
  if (!form.customer_id || !form.issue_date || !form.due_date) return false;
  if (!form.items.length) return false;
  return form.items.some((l) => (Number(l.quantity) > 0) && (l.product_id === 'other' ? String(l.custom_name || '').trim() : l.product_id));
});

function calcLine(index) {
  const line = form.items[index];
  line.total = (Number(line.quantity) || 0) * (Number(line.unit_price) || 0);
}

function selectProduct(index) {
  const line = form.items[index];
  if (!line.product_id) return;
  if (line.product_id === 'other') {
    line.description = '';
    line.custom_name = '';
    line.unit_price = 0;
    calcLine(index);
    return;
  }
  const prod = products.value.find(p => String(p.id) === String(line.product_id));
  if (prod) {
    line.description = prod.name;
    line.unit_price = Number(prod.price_xof) || 0;
    calcLine(index);
  }
}

function addLine() {
  form.items.push({ product_id: '', description: '', quantity: 1, unit_price: 0, total: 0, custom_name: '' });
}
function removeLine(index) {
  if (form.items.length > 1) form.items.splice(index, 1);
}

function productFor(id) {
  return products.value.find(p => String(p.id) === String(id));
}
function stockFor(line) {
  if (!line.product_id || line.product_id === 'other') return Infinity;
  const prod = productFor(line.product_id);
  return prod ? (Number(prod.quantity) || 0) : Infinity;
}
function usedQty(line) {
  if (!line.product_id || line.product_id === 'other') return 0;
  return form.items.reduce((sum, l) => sum + (String(l.product_id) === String(line.product_id) ? (Number(l.quantity) || 0) : 0), 0);
}
function stockError(line) {
  if (!line.product_id || line.product_id === 'other') return false;
  const available = stockFor(line);
  const needed = usedQty(line);
  return needed > 0 && needed > available;
}
function lineErrors(index) {
  const e = errors[`items.${index}.quantity`] || errors[`items.${index}.unit_price_xof`] || errors[`items.${index}.description`];
  return Array.isArray(e) ? e[0] : (e || '');
}

async function createQuickCustomer() {
  const name = quickCustomerName.value.trim();
  const phone = quickCustomerPhone.value.trim();
  if (!name || !phone) {
    showToast(t('common.required'), 'error');
    return;
  }
  quickCustomerSaving.value = true;
  try {
    const { data } = await axios.post('/customers', { name, phone });
    const created = data.data ?? data;
    customers.value = [created, ...customers.value];
    form.customer_id = created.id;
    showQuickCustomer.value = false;
    quickCustomerName.value = '';
    quickCustomerPhone.value = '';
    showToast(t('page.customers.created'), 'success');
  } catch (err) {
    const msg = err.response?.data?.errors ? Object.values(err.response.data.errors).flat()[0] : (err.response?.data?.message || t('common.save_error'));
    showToast(msg, 'error');
  } finally {
    quickCustomerSaving.value = false;
  }
}

onMounted(async () => {
  try {
    const [cRes, pRes] = await Promise.all([axios.get('/customers?limit=1000'), axios.get('/products?limit=1000')]);
    customers.value = cRes.data.data ?? cRes.data;
    products.value = pRes.data.data ?? pRes.data;
  } catch { showToast(t('common.load_error'), 'error'); }
  if (isEdit.value) {
    try {
      const { data } = await axios.get(`/invoices/${route.params.id}`);
      const inv = data.data ?? data;
      form.customer_id = inv.customer_id ?? inv.customer?.id ?? '';
      form.issue_date = inv.issue_date?.slice(0, 10) ?? todayIso();
      form.due_date = inv.due_date?.slice(0, 10) ?? addDays(form.issue_date, 30);
      form.tax_rate = Number(inv.tax_rate) || 0;
      form.discount = Number(inv.discount_xof ?? inv.discount ?? 0);
      form.discount_type = inv.discount_type || 'fixed';
      form.notes = inv.notes ?? '';
      form.terms = inv.terms ?? '';
      const matched = duePresets.find((p) => form.due_date === addDays(form.issue_date, p.days));
      selectedDueDays.value = matched ? matched.days : null;
      if (inv.items?.length) {
        form.items = inv.items.map(i => ({
          product_id: i.product_id ?? '',
          description: i.description ?? '',
          quantity: Number(i.quantity ?? 1),
          unit_price: Number(i.unit_price ?? i.unit_price_xof ?? 0),
          total: Number(i.quantity ?? 0) * Number(i.unit_price ?? i.unit_price_xof ?? 0),
          custom_name: '',
        }));
      }
    } catch {
      showToast(t('page.invoices.load_error'), 'error');
    }
  } else {
    form.due_date = addDays(form.issue_date, 30);
  }
});

function validate() {
  Object.keys(errors).forEach((k) => delete errors[k]);
  let valid = true;
  if (!form.customer_id) { errors.customer_id = [t('common.required')]; valid = false; }
  if (!form.issue_date) { errors.issue_date = [t('common.required')]; valid = false; }
  if (!form.due_date) { errors.due_date = [t('common.required')]; valid = false; }
  if (form.due_date && form.issue_date && form.due_date < form.issue_date) {
    errors.due_date = [t('page.invoices.due_after_issue')]; valid = false;
  }
  if (!form.items.length) { valid = false; }
  form.items.forEach((line, i) => {
    const hasProduct = line.product_id && line.product_id !== 'other';
    const hasCustom = line.product_id === 'other' && String(line.custom_name || '').trim();
    if (!hasProduct && !hasCustom) {
      errors[`items.${i}.description`] = [t('page.invoices.line_required')]; valid = false;
    }
    if (!line.quantity || Number(line.quantity) < 1) {
      errors[`items.${i}.quantity`] = [t('common.required')]; valid = false;
    }
    if (line.unit_price === undefined || line.unit_price === null || Number(line.unit_price) < 0) {
      errors[`items.${i}.unit_price_xof`] = [t('common.required')]; valid = false;
    }
    if (stockError(line)) {
      errors[`items.${i}.quantity`] = [t('page.invoices.stock_insufficient')]; valid = false;
    }
  });
  if (!valid) showToast(t('common.validation_error'), 'error');
  return valid;
}

async function submit(mode = 'draft') {
  if (submitting.value) return;
  if (!validate()) return;
  if (mode === 'emit') {
    const ok = window.confirm(t('page.invoices.emit_confirm'));
    if (!ok) return;
  }
  submittingMode.value = mode;
  try {
    const payload = {
      customer_id: form.customer_id,
      issue_date: form.issue_date,
      due_date: form.due_date,
      discount_xof: Math.round(discountAmount.value) || 0,
      discount_type: 'fixed',
      notes: form.notes || null,
      terms: form.terms || null,
      items: form.items.map(i => ({
        product_id: i.product_id === 'other' || !i.product_id ? null : i.product_id,
        description: i.product_id === 'other' ? (i.custom_name || '').trim() : (i.description || '').trim(),
        quantity: Number(i.quantity) || 1,
        unit_price_xof: Math.round(Number(i.unit_price) || 0),
        tax_rate: Number(form.tax_rate) || 0,
      })),
    };

    let invoice;
    if (isEdit.value) {
      const { data } = await axios.put(`/invoices/${route.params.id}`, payload);
      invoice = data.data ?? data;
    } else {
      const { data } = await axios.post('/invoices', payload);
      invoice = data.data ?? data;
      if (mode === 'emit' && invoice?.id) {
        try {
          await axios.patch(`/invoices/${invoice.id}/mark-as-sent`);
        } catch (e) {
          // Invoice created as draft; show partial warning
          showToast(t('page.invoices.created_emit_failed'), 'warning');
          router.push({ name: 'InvoiceShow', params: { id: invoice.id } });
          return;
        }
      }
    }

    showToast(
      isEdit.value ? t('page.invoices.updated') : (mode === 'emit' ? t('page.invoices.created_emitted') : t('page.invoices.created')),
      'success'
    );
    router.push(isEdit.value ? { name: 'InvoiceShow', params: { id: route.params.id } } : { name: 'Invoices' });
  } catch (err) {
    if (err.response?.status === 422) {
      const apiErrors = err.response.data.errors || {};
      Object.keys(apiErrors).forEach((k) => { errors[k] = apiErrors[k]; });
      const first = Object.values(apiErrors).flat()[0];
      if (first) showToast(first, 'error');
      else showToast(t('common.validation_error'), 'error');
    } else {
      showToast(t('common.save_error'), 'error');
    }
  } finally {
    submittingMode.value = null;
  }
}
</script>
