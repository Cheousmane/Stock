<template>
  <AdminLayout>
    <div class="space-y-6">
      <BasePageHeader eyebrow="Finance" :title="$t('capital.title')" :subtitle="$t('capital.subtitle')" />

      <!-- Période -->
      <div class="flex flex-wrap items-end gap-3">
        <div class="w-44">
          <BaseSelect v-model="period" :label="$t('common.period')" size="sm" :options="periodOptions" />
        </div>
        <template v-if="period === 'custom'">
          <div class="w-40"><BaseInput v-model="dateFrom" type="date" :label="$t('common.date_from')" size="sm" /></div>
          <div class="w-40"><BaseInput v-model="dateTo" type="date" :label="$t('common.date_to')" size="sm" /></div>
        </template>
      </div>

      <!-- Chargement -->
      <div v-if="loading && !data" class="space-y-4">
        <div v-for="n in 4" :key="n" class="h-24 pro-card shimmer"></div>
      </div>

      <!-- Erreur -->
      <BaseEmptyState v-else-if="error && !data" :title="error" :description="$t('capital.load_error')">
        <BaseButton variant="primary" size="sm" :to="linkTo('Dashboard')" class="mt-2">
          {{ $t('common.back_to_dashboard') }}
        </BaseButton>
      </BaseEmptyState>

      <!-- Contenu -->
      <template v-else-if="data">
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
          <!-- Solde estimé -->
          <BaseCard
            class="xl:col-span-2"
            :class="isNegative ? '!border-red-500/20 !bg-red-500/[0.04]' : '!border-emerald-500/20 !bg-emerald-500/[0.05]'"
          >
            <div class="flex flex-col gap-2">
              <p class="text-sm font-bold" :class="resultTextClass">{{ $t('capital.calculated_label') }}</p>
              <p class="text-4xl font-black tabular-nums whitespace-nowrap" :class="resultTextClass">
                {{ formatXOF(data.calculated) }}
              </p>
              <p class="text-sm font-semibold" :class="variationClass">
                {{ $t('capital.variation_label') }} : {{ signedFormatXOF(data.variation ?? 0) }}
              </p>
              <p class="text-[13px] text-text-secondary leading-relaxed max-w-3xl">{{ $t('capital.definition') }}</p>
              <p class="text-xs font-medium text-text-tertiary">
                {{ $t('capital.as_of', { date: formatDate(data.as_of) }) }}
              </p>
            </div>
          </BaseCard>

          <!-- Capital initial -->
          <BaseCard>
            <div class="flex items-center gap-2">
              <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">
                {{ $t('capital.initial_capital') }}
              </p>
              <span class="inline-flex h-5 w-5 items-center justify-center rounded-full border border-border text-[11px] font-bold text-text-tertiary cursor-help" :title="$t('capital.initial_capital_help')">i</span>
            </div>
            <div class="mt-3">
              <input
                :value="capitalInputDisplay"
                type="text" inputmode="numeric"
                class="pro-form-control text-right font-mono tabular-nums"
                @focus="onCapitalFocus"
                @input="onCapitalInput"
                @blur="onCapitalBlur"
              />
              <p class="mt-1 text-xs text-text-tertiary tabular-nums">{{ formatXOF(form.initial_capital || 0) }}</p>
            </div>
            <p class="mt-2 text-xs text-text-tertiary">{{ $t('capital.initial_capital_desc') }}</p>
            <div class="mt-3 flex justify-end">
              <BaseButton
                variant="primary" size="sm"
                :loading="saving" :disabled="saving || !hasChanges"
                @click="saveCapital"
              >
                {{ $t('common.save') }}
              </BaseButton>
            </div>
          </BaseCard>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <!-- Décomposition -->
          <BaseCard :title="$t('capital.breakdown')">
            <div class="space-y-3">
              <div class="flex items-center justify-between gap-3 p-4 bg-surface-secondary/60 rounded-xl border border-border/60">
                <div>
                  <p class="text-sm font-bold text-text-primary">{{ $t('capital.initial_capital') }}</p>
                  <p class="text-xs font-medium text-text-tertiary">{{ $t('capital.initial_capital_line_desc') }}</p>
                </div>
                <p class="text-base font-bold text-text-primary tabular-nums whitespace-nowrap">
                  {{ formatXOF(data.initial_capital) }}
                </p>
              </div>

              <router-link
                v-for="row in flowRows"
                :key="row.key"
                :to="linkTo(row.route)"
                class="flex items-center justify-between gap-3 p-4 rounded-xl border transition-colors"
                :class="row.amount === 0 ? 'bg-surface-secondary/40 border-border/60 hover:bg-surface-secondary/60' : TONES[row.tone].box"
              >
                <div class="min-w-0">
                  <p class="text-sm font-bold" :class="row.amount === 0 ? 'text-text-secondary' : TONES[row.tone].title">{{ row.label }}</p>
                  <p class="text-xs font-medium" :class="row.amount === 0 ? 'text-text-tertiary' : TONES[row.tone].desc">{{ row.desc }}</p>
                </div>
                <p class="text-base font-bold tabular-nums whitespace-nowrap" :class="row.amount === 0 ? 'text-text-tertiary' : TONES[row.tone].title">
                  {{ row.sign }} {{ formatXOF(row.amount) }}
                </p>
              </router-link>

              <p class="text-xs text-text-tertiary px-1">{{ $t('capital.formula_note') }}</p>

              <div class="pt-3 border-t border-border/60">
                <div class="flex items-center justify-between gap-2 mb-2">
                  <p class="text-sm font-bold text-text-primary">{{ $t('capital.recent_expenses') }}</p>
                  <router-link v-if="router.hasRoute('Expenses')" :to="{ name: 'Expenses' }" class="text-xs font-semibold text-[var(--dash-accent)] hover:underline">{{ $t('capital.view_all_expenses') }}</router-link>
                </div>
                <div v-if="recentExpenses.length" class="space-y-2">
                  <div v-for="exp in recentExpenses" :key="exp.id" class="flex items-start justify-between gap-3 text-sm">
                    <div class="min-w-0">
                      <p class="text-text-primary truncate">{{ exp.description || $t('capital.expense') }}</p>
                      <p class="text-xs text-text-tertiary">{{ formatDate(exp.date) }}<span v-if="exp.category"> · {{ exp.category }}</span></p>
                    </div>
                    <span class="font-semibold font-mono tabular-nums whitespace-nowrap text-rose-600 dark:text-rose-400">- {{ formatXOF(exp.amount) }}</span>
                  </div>
                </div>
                <p v-else class="text-xs text-text-tertiary">{{ $t('capital.no_expenses_period') }}</p>
              </div>
            </div>
          </BaseCard>

          <!-- Autres indicateurs -->
          <BaseCard :title="$t('capital.other_indicators')">
            <div class="space-y-3">
              <router-link
                v-for="row in indicatorRows"
                :key="row.key"
                :to="linkTo(row.route)"
                class="flex items-center justify-between gap-3 p-4 rounded-xl border border-border/60 bg-surface-secondary/40 hover:bg-surface-secondary/70 transition-colors"
              >
                <div>
                  <p class="text-sm font-bold text-text-primary">{{ row.label }}</p>
                  <p class="text-xs font-medium text-text-tertiary">{{ row.desc }}</p>
                </div>
                <p class="text-base font-bold tabular-nums whitespace-nowrap" :class="row.amount === 0 ? 'text-text-tertiary' : row.amountClass">
                  {{ formatXOF(row.amount) }}
                </p>
              </router-link>

              <div class="pt-2 border-t border-border/60">
                <p class="text-sm font-bold text-text-primary mb-2">{{ $t('capital.by_payment_method') }}</p>
                <div v-if="paymentMethods.length" class="space-y-2">
                  <div
                    v-for="row in paymentMethods"
                    :key="row.method"
                    class="flex items-center justify-between gap-3 text-sm"
                  >
                    <span class="text-text-secondary">
                      {{ methodLabel(row.method) }} <span class="text-text-tertiary">({{ row.count }})</span>
                    </span>
                    <span class="font-semibold font-mono tabular-nums whitespace-nowrap text-text-primary">
                      {{ formatXOF(row.total) }}
                    </span>
                  </div>
                </div>
                <p v-else class="text-xs text-text-tertiary">{{ $t('capital.no_payments') }}</p>
              </div>

              <div class="p-4 rounded-xl border border-border/60 bg-surface-secondary/30">
                <p class="text-xs text-text-tertiary">{{ $t('capital.indicators_note') }}</p>
              </div>
            </div>
          </BaseCard>
        </div>
      </template>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onBeforeUnmount, inject } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';
import { useI18n } from 'vue-i18n';
import AdminLayout from '../../Components/AdminLayout.vue';
import BasePageHeader from '../../Components/ui/BasePageHeader.vue';
import BaseCard from '../../Components/ui/BaseCard.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseEmptyState from '../../Components/ui/BaseEmptyState.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';
import BaseInput from '../../Components/ui/BaseInput.vue';

const { t: $t } = useI18n();
const router = useRouter();
const showToast = inject('showToast', null);

/* ---------- État ---------- */
const loading = ref(true);
const saving = ref(false);
const data = ref(null);
const error = ref('');
const hasChanges = ref(false);
const form = reactive({ initial_capital: 0 });
const period = ref('all');
const dateFrom = ref('');
const dateTo = ref('');

let controller = null; // annule la requête précédente
let alive = true;      // false après démontage

/* ---------- Options ---------- */
const periodOptions = computed(() => [
  { value: 'all', label: $t('page.invoices.period_all') },
  { value: 'today', label: $t('capital.period_today') },
  { value: 'month', label: $t('page.invoices.period_month') },
  { value: 'year', label: $t('capital.period_year') },
  { value: 'custom', label: $t('page.invoices.period_custom') },
]);

/* Classes Tailwind écrites en entier (pas de concaténation) pour ne pas être purgées */
const TONES = {
  blue: {
    box: 'bg-blue-500/[0.06] border-blue-500/15 hover:bg-blue-500/[0.09]',
    title: 'text-blue-700 dark:text-blue-300',
    desc: 'text-blue-600/80 dark:text-blue-400/80',
  },
  rose: {
    box: 'bg-rose-500/[0.06] border-rose-500/15 hover:bg-rose-500/[0.09]',
    title: 'text-rose-700 dark:text-rose-300',
    desc: 'text-rose-600/80 dark:text-rose-400/80',
  },
};

/* ---------- Dérivés ---------- */
const breakdown = computed(() => data.value?.breakdown || {});
const paymentMethods = computed(() => breakdown.value.payment_methods || []);
const recentExpenses = computed(() => breakdown.value.recent_expenses || []);
const isNegative = computed(() => (data.value?.calculated ?? 0) < 0);
const resultTextClass = computed(() =>
  isNegative.value ? 'text-red-700 dark:text-red-400' : 'text-emerald-700 dark:text-emerald-400'
);
const variationClass = computed(() => {
  const v = Number(data.value?.variation ?? 0);
  if (v > 0) return 'text-emerald-700 dark:text-emerald-400';
  if (v < 0) return 'text-red-700 dark:text-red-400';
  return 'text-text-secondary';
});

const capitalEditing = ref(false);
const capitalDraft = ref('');
const capitalInputDisplay = computed(() => {
  if (capitalEditing.value) return capitalDraft.value;
  return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(form.initial_capital) || 0);
});
function onCapitalFocus() {
  capitalEditing.value = true;
  capitalDraft.value = String(Number(form.initial_capital) || 0);
}
function onCapitalInput(e) {
  const raw = String(e.target.value ?? '').replace(/[^\d-]/g, '');
  capitalDraft.value = raw;
  form.initial_capital = raw === '' ? 0 : parseInt(raw, 10) || 0;
  hasChanges.value = true;
}
function onCapitalBlur() {
  capitalEditing.value = false;
  capitalDraft.value = '';
}

const flowRows = computed(() => {
  const b = breakdown.value;
  return [
    { key: 'inv', route: 'Payments', tone: 'blue', sign: '+',
      label: $t('capital.revenue_invoices'),
      desc: $t('capital.revenue_invoices_desc', { n: b.invoice_payments_count || 0 }),
      amount: b.invoice_payments_total || 0 },
    { key: 'pos', route: 'PosIndex', tone: 'blue', sign: '+',
      label: $t('capital.revenue_pos'),
      desc: $t('capital.revenue_pos_desc', { n: b.pos_sales_count || 0 }),
      amount: b.pos_sales_total || 0 },
    { key: 'exp', route: 'Expenses', tone: 'rose', sign: '-',
      label: $t('capital.expenses'),
      desc: $t('capital.expenses_desc', { n: b.expenses_count || 0 }),
      amount: b.expenses_total || 0 },
    { key: 'pur', route: 'PurchaseOrders', tone: 'rose', sign: '-',
      label: $t('capital.supplier_payments'),
      desc: $t('capital.supplier_payments_desc', { n: b.supplier_payments_count ?? b.purchases_received_count ?? 0 }),
      amount: b.supplier_payments_total ?? b.purchases_received_total ?? 0 },
    { key: 'cn', route: 'CreditNotes', tone: 'rose', sign: '-',
      label: $t('capital.credit_notes_refunded'),
      desc: $t('capital.credit_notes_refunded_desc', { n: b.credit_notes_refunded_count || 0 }),
      amount: b.credit_notes_refunded_total || 0 },
  ];
});

const indicatorRows = computed(() => {
  const b = breakdown.value;
  return [
    { key: 'rec', route: 'Invoices',
      label: $t('capital.receivables'), desc: $t('capital.receivables_desc'),
      amount: b.receivables_total || 0, amountClass: 'text-amber-600 dark:text-amber-400' },
    { key: 'supdebt', route: 'PurchaseOrders',
      label: $t('capital.supplier_debts'), desc: $t('capital.supplier_debts_desc'),
      amount: b.supplier_debts_total || 0, amountClass: 'text-rose-600 dark:text-rose-400' },
    { key: 'custcredit', route: 'CreditNotes',
      label: $t('capital.customer_credit_outstanding'), desc: $t('capital.customer_credit_outstanding_desc'),
      amount: b.customer_credit_outstanding_xof || 0, amountClass: 'text-amber-600 dark:text-amber-400' },
    { key: 'stk', route: 'Stock',
      label: $t('capital.stock_value'), desc: $t('capital.stock_value_desc'),
      amount: b.stock_value_total || 0, amountClass: 'text-text-primary' },
  ];
});

/* ---------- Utilitaires ---------- */
/* Évite le crash "No match for { name }" si une route n'existe pas */
function linkTo(name) {
  if (router.hasRoute(name)) return { name };
  if (import.meta.env.DEV) console.warn(`[Capital] Route introuvable : "${name}"`);
  return '/';
}

function computeRange() {
  const now = new Date();
  const iso = (d) => d.toISOString().slice(0, 10);
  switch (period.value) {
    case 'today':  return { date_from: iso(now), date_to: iso(now) };
    case 'month':  return { date_from: iso(new Date(now.getFullYear(), now.getMonth(), 1)), date_to: iso(now) };
    case 'year':   return { date_from: iso(new Date(now.getFullYear(), 0, 1)), date_to: iso(now) };
    case 'custom': return { date_from: dateFrom.value || undefined, date_to: dateTo.value || undefined };
    default:       return {};
  }
}

function formatXOF(amount) {
  const n = Number(amount) || 0;
  return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(n)}\u00A0FCFA`;
}

function signedFormatXOF(amount) {
  const n = Number(amount) || 0;
  const sign = n > 0 ? '+' : n < 0 ? '-' : '';
  return `${sign ? sign + '\u00A0' : ''}${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Math.abs(n))}\u00A0FCFA`;
}

function formatDate(iso) {
  if (!iso) return '—';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return '—';
  return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'long', timeStyle: 'short' }).format(d);
}

function methodLabel(method) {
  const map = {
    cash: $t('payments.cash'),
    mobile_money: $t('payments.mobile_money'),
    orange_money: 'Orange Money',
    moov_money: 'Moov Money',
    bank_transfer: $t('payments.bank_transfer'),
    card: $t('payments.card'),
    check: $t('payments.check'),
    unknown: $t('common.other'),
  };
  return map[method] || method;
}

function normalize(payload = {}) {
  return {
    initial_capital: 0,
    revenue: 0,
    outflows: 0,
    variation: 0,
    calculated: 0,
    as_of: null,
    ...payload,
    breakdown: { payment_methods: [], ...(payload.breakdown || {}) },
  };
}

/* ---------- Chargement ---------- */
async function fetchCapital(silent = false) {
  controller?.abort();
  controller = new AbortController();
  const { signal } = controller;

  if (!silent) loading.value = true;
  try {
    const res = await axios.get('/capital', { params: computeRange(), signal });
    if (!alive || signal.aborted) return;

    data.value = normalize(res.data?.data);
    if (!hasChanges.value) form.initial_capital = data.value.initial_capital;
    error.value = '';
  } catch (e) {
    if (axios.isCancel(e) || !alive) return;
    if (!silent) {
      error.value = e.response?.status === 403
        ? $t('capital.unauthorized')
        : (e.response?.data?.message || $t('capital.load_error'));
    }
  } finally {
    if (!silent && alive && !signal.aborted) loading.value = false;
  }
}

async function saveCapital() {
  saving.value = true;
  try {
    await axios.put('/capital', { initial_capital: Number(form.initial_capital) || 0 });
    hasChanges.value = false;
    await fetchCapital(true); // recharge avec la période en cours
    form.initial_capital = data.value?.initial_capital ?? form.initial_capital;
    showToast?.($t('capital.save_success'), 'success');
  } catch (e) {
    if (e.response?.status === 403) error.value = $t('capital.unauthorized');
    else showToast?.(e.response?.data?.message || $t('capital.save_error'), 'error');
  } finally {
    if (alive) saving.value = false;
  }
}

/* ---------- Cycle de vie ---------- */
watch([period, dateFrom, dateTo], () => fetchCapital(true));
onMounted(() => fetchCapital());
onBeforeUnmount(() => {
  alive = false;
  controller?.abort();
});
</script>