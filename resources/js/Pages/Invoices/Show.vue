<template>
  <AdminLayout>
    <div class="space-y-6">
      <div v-if="loading" class="flex justify-center py-12">
        <div class="w-8 h-8 border-4 border-emerald-600 border-t-transparent rounded-full animate-spin"></div>
      </div>

      <div v-else-if="error" class="py-12 text-center text-text-tertiary">{{ error }}</div>

      <template v-else-if="invoice">
        <div class="flex flex-col gap-4">
          <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
              <p class="pro-eyebrow">{{ $t('page.invoices.show') }}</p>
                            <div class="flex flex-wrap items-center gap-3 min-w-0">
                <h1 class="pro-title">{{ $t('page.invoices.invoice_title') }}</h1>
                <span class="text-lg sm:text-xl font-black tracking-tight text-text-secondary whitespace-nowrap">{{ invoice.number }}</span>
                <span :class="['inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-full border shadow-2xs whitespace-nowrap', statusClass(displayStatus)]">
                  <span class="w-1.5 h-1.5 rounded-full" :class="statusDotClass(displayStatus)"></span>
                  {{ displayStatusLabel }}
                </span>
              </div>
              <div class="pro-subtitle flex flex-wrap items-center gap-x-3 gap-y-1">
                <span class="whitespace-nowrap">{{ $t('invoice.issue_date') }} : <span class="font-semibold text-text-primary">{{ formatDate(invoice.issue_date) }}</span></span>
                <span class="text-text-tertiary hidden sm:inline">•</span>
                <span class="whitespace-nowrap">
                  {{ $t('invoice.due_date') }} : <span class="font-semibold" :class="isOverdue ? 'text-red-600 dark:text-red-400' : 'text-text-primary'">{{ formatDate(invoice.due_date) }}</span>
                  <span v-if="isOverdue" class="ml-1 text-red-600 dark:text-red-400 font-semibold">({{ $t('page.invoices.overdue_days', { n: overdueDays }) }})</span>
                </span>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 lg:justify-end">
              <BaseButton variant="secondary" size="sm" @click="printInvoice">
                <PrinterIcon class="w-4 h-4" />{{ $t('page.invoices.print') }}
              </BaseButton>
              <BaseButton variant="secondary" size="sm" @click="downloadPdf">
                <ArrowDownTrayIcon class="w-4 h-4" />{{ $t('page.invoices.pdf') }}
              </BaseButton>
              <BaseButton v-if="invoice.status === 'draft'" size="sm" @click="updateStatus('sent')">
                <CheckIcon class="w-4 h-4" />{{ $t('page.invoices.mark_sent') }}
              </BaseButton>
              <BaseButton v-if="canRecordPayment" variant="primary" size="sm" :to="{ name: 'Payments', query: { invoice_id: invoice.id } }">
                <CreditCardIcon class="w-4 h-4" />{{ $t('page.invoices.record_payment') }}
              </BaseButton>

              <BaseDropdown align="right" menu-class="min-w-[220px]">
                <template #default="{ toggle }">
                  <BaseButton variant="secondary" size="sm" @click="toggle">
                    <EllipsisHorizontalIcon class="w-4 h-4" />{{ $t('page.invoices.more_actions') }}
                  </BaseButton>
                </template>
                <template #menu>
                  <button @click="sendWhatsApp" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <ChatBubbleLeftRightIcon class="w-4 h-4 text-text-tertiary" />{{ $t('page.invoices.whatsapp') }}
                  </button>
                  <button @click="sendEmail" :disabled="sendingEmail" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors disabled:opacity-60">
                    <EnvelopeIcon class="w-4 h-4 text-text-tertiary" />{{ sendingEmail ? $t('common.sending') : $t('common.send_email') }}
                  </button>
                  <button @click="duplicateInvoice" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <DocumentDuplicateIcon class="w-4 h-4 text-text-tertiary" />{{ $t('page.invoices.duplicate') }}
                  </button>
                  <router-link :to="{ name: 'CreditNoteCreate', query: { invoice_id: invoice.id, customer_id: invoice.customer?.id } }" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                    <ReceiptRefundIcon class="w-4 h-4 text-text-tertiary" />{{ $t('page.invoices.create_credit_note') }}
                  </router-link>
                  <div class="my-1 border-t border-border/70"></div>
                  <button
                    v-if="canCancel"
                    @click="openCancelModal"
                    class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-red-600 dark:text-red-400 hover:bg-red-500/5 transition-colors"
                  >
                    <XCircleIcon class="w-4 h-4" />{{ $t('page.invoices.mark_cancelled') }}
                  </button>
                </template>
              </BaseDropdown>

              <BaseButton variant="ghost" size="sm" :to="{ name: 'Invoices' }">
                <ArrowLeftIcon class="w-4 h-4" />{{ $t('common.back') }}
              </BaseButton>
            </div>
          </div>
        </div>

        <div class="pro-card p-6 sm:p-8 space-y-8">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-5 rounded-2xl bg-surface-secondary/50 border border-border/60">
            <div class="min-w-0">
              <p class="text-[11px] font-extrabold uppercase tracking-wider text-text-tertiary">{{ $t('page.invoices.customer') }}</p>
              <router-link
                v-if="invoice.customer?.id"
                :to="{ name: 'CustomerShow', params: { id: invoice.customer.id } }"
                class="mt-1.5 inline-flex text-base font-black text-text-primary hover:text-[var(--dash-accent)] hover:underline"
              >
                {{ invoice.customer?.name }}
              </router-link>
              <p v-else class="mt-1.5 text-base font-black text-text-primary">{{ invoice.customer?.name || '—' }}</p>
              <p v-if="invoice.customer?.email" class="text-xs font-medium text-text-tertiary mt-1">{{ invoice.customer.email }}</p>
              <a
                v-if="invoice.customer?.phone"
                :href="whatsappLink(invoice.customer.phone, '')"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline mt-1"
                :title="$t('page.invoices.whatsapp')"
              >
                <span>{{ invoice.customer.phone }}</span>
                <span class="text-[10px] font-bold uppercase tracking-wide text-text-tertiary">(WhatsApp)</span>
              </a>
              <p v-if="invoice.customer?.address" class="text-xs font-medium text-text-tertiary mt-1">
                {{ invoice.customer.address }}{{ invoice.customer?.city ? ', ' + invoice.customer.city : '' }}
              </p>
            </div>
            <div class="flex flex-col md:items-end justify-center gap-1">
              <p class="text-[11px] font-extrabold uppercase tracking-wider text-text-tertiary">{{ $t('page.invoices.total_ttc') }}</p>
              <p class="text-3xl font-black font-mono tracking-tight text-text-primary mt-1 tabular-nums">{{ formatXOF(invoice.total_xof) }}</p>
              <p class="text-xs font-semibold mt-1" :class="balanceDue > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400'">
                <span v-if="balanceDue > 0">{{ $t('page.invoices.balance_due') }} : {{ formatXOF(balanceDue) }}</span>
                <span v-else>{{ $t('status.paid') }}</span>
              </p>
            </div>
          </div>

          <div class="pro-table-wrap">
            <div class="overflow-x-auto">
              <table class="w-full min-w-[720px]">
                <thead>
                  <tr class="pro-table-head">
                    <th class="px-4 py-3 text-left">{{ $t('invoice.description') }}</th>
                    <th class="px-4 py-3 text-left whitespace-nowrap">{{ $t('invoice.sku') }}</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">{{ $t('invoice.qty') }}</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">{{ $t('invoice.unit_price') }}</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">{{ $t('page.invoices.vat') }}</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">{{ $t('invoice.total') }}</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                  <tr v-for="item in (invoice.items || [])" :key="item.id" class="hover:bg-emerald-500/[0.03] transition-colors">
                    <td class="px-4 py-3.5 text-sm font-semibold text-text-primary">
                      <div class="min-w-0">
                        <p class="truncate max-w-[320px]">{{ item.description || item.product?.name || '—' }}</p>
                      </div>
                    </td>
                    <td class="px-4 py-3.5 text-xs font-mono text-text-tertiary whitespace-nowrap">{{ item.product?.sku || '—' }}</td>
                    <td class="px-4 py-3.5 text-sm font-semibold text-right text-text-secondary tabular-nums whitespace-nowrap">
                      {{ formatQty(item.quantity) }}<span v-if="unitLabel(item)" class="text-text-tertiary font-medium"> {{ unitLabel(item) }}</span>
                    </td>
                    <td class="px-4 py-3.5 text-sm font-semibold text-right text-text-secondary tabular-nums whitespace-nowrap">{{ formatXOF(item.unit_price_xof) }}</td>
                    <td class="px-4 py-3.5 text-sm font-semibold text-right text-text-secondary tabular-nums whitespace-nowrap">{{ formatRate(item.tax_rate) }}</td>
                    <td class="px-4 py-3.5 text-sm font-black text-right text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(item.total_xof) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <div class="space-y-4">
              <div v-if="invoice.notes" class="rounded-2xl border border-border/70 bg-surface-secondary/30 p-4">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-text-tertiary">{{ $t('page.invoices.notes') }}</p>
                <p class="mt-2 text-sm text-text-secondary whitespace-pre-line">{{ invoice.notes }}</p>
              </div>
              <div v-if="invoice.terms" class="rounded-2xl border border-border/70 bg-surface-secondary/30 p-4">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-text-tertiary">{{ $t('page.invoices.terms') }}</p>
                <p class="mt-2 text-sm text-text-secondary whitespace-pre-line">{{ invoice.terms }}</p>
              </div>

              <div class="rounded-2xl border border-border/70 bg-surface-secondary/30 p-4">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-text-tertiary">{{ $t('page.invoices.timeline') }}</p>
                <ul class="mt-3 space-y-3">
                  <li class="flex gap-3 text-sm">
                    <span class="mt-1.5 h-2 w-2 rounded-full bg-text-tertiary shrink-0"></span>
                    <div class="min-w-0">
                      <p class="font-semibold text-text-primary">{{ $t('page.invoices.timeline_created') }}</p>
                      <p class="text-xs text-text-tertiary">
                        {{ formatDateTime(invoice.created_at) }}
                        <span v-if="invoice.creator?.name"> · {{ $t('page.invoices.by_user', { name: invoice.creator.name }) }}</span>
                      </p>
                    </div>
                  </li>
                  <li v-if="invoice.status !== 'draft'" class="flex gap-3 text-sm">
                    <span class="mt-1.5 h-2 w-2 rounded-full bg-blue-500 shrink-0"></span>
                    <div class="min-w-0">
                      <p class="font-semibold text-text-primary">{{ $t('page.invoices.timeline_issued') }}</p>
                      <p class="text-xs text-text-tertiary">{{ formatDate(invoice.issue_date) }}</p>
                    </div>
                  </li>
                  <li v-for="payment in (invoice.payments || [])" :key="'p-'+payment.id" class="flex gap-3 text-sm">
                    <span class="mt-1.5 h-2 w-2 rounded-full bg-emerald-500 shrink-0"></span>
                    <div class="min-w-0">
                      <p class="font-semibold text-text-primary">{{ $t('page.invoices.payment_on') }} {{ formatDate(payment.payment_date) }}</p>
                      <p class="text-xs text-text-tertiary">{{ formatXOF(payment.amount_xof) }}<span v-if="payment.method"> · {{ payment.method }}</span><span v-if="payment.reference"> · {{ payment.reference }}</span></p>
                    </div>
                  </li>
                  <li v-if="invoice.status === 'paid'" class="flex gap-3 text-sm">
                    <span class="mt-1.5 h-2 w-2 rounded-full bg-emerald-500 shrink-0"></span>
                    <div class="min-w-0">
                      <p class="font-semibold text-text-primary">{{ $t('page.invoices.timeline_paid') }}</p>
                      <p class="text-xs text-text-tertiary">{{ $t('page.invoices.balance_due') }} : {{ formatXOF(0) }}</p>
                    </div>
                  </li>
                  <li v-if="invoice.status === 'cancelled'" class="flex gap-3 text-sm">
                    <span class="mt-1.5 h-2 w-2 rounded-full bg-red-500 shrink-0"></span>
                    <div class="min-w-0">
                      <p class="font-semibold text-text-primary">{{ $t('page.invoices.timeline_cancelled') }}</p>
                      <p class="text-xs text-text-tertiary">{{ formatDateTime(invoice.updated_at) }}</p>
                      <p v-if="cancellationReason" class="text-xs text-text-secondary mt-0.5">{{ cancellationReason }}</p>
                    </div>
                  </li>
                </ul>
              </div>
            </div>

            <div class="space-y-4">
              <div class="w-full lg:max-w-sm lg:ml-auto space-y-2.5 p-5 rounded-2xl bg-surface-secondary/40 border border-border/70">
                <div class="flex justify-between text-sm">
                  <span class="text-text-tertiary">{{ $t('page.invoices.total_ht') }}</span>
                  <span class="text-text-primary font-mono font-semibold tabular-nums whitespace-nowrap">{{ formatXOF(invoice.subtotal_xof) }}</span>
                </div>
                <div class="flex justify-between text-sm">
                  <span class="text-text-tertiary">{{ $t('page.invoices.vat') }} <span class="text-text-tertiary">({{ formatRate(invoiceTaxRate) }})</span></span>
                  <span class="text-text-primary font-mono font-semibold tabular-nums whitespace-nowrap">{{ formatXOF(invoice.tax_xof) }}</span>
                </div>
                <div v-if="invoice.discount_xof" class="flex justify-between text-sm">
                  <span class="text-text-tertiary">{{ $t('invoice.discount') }}</span>
                  <span class="text-text-primary font-mono font-semibold tabular-nums whitespace-nowrap">-{{ formatXOF(invoice.discount_xof) }}</span>
                </div>
                <div class="flex justify-between text-base font-black border-t border-border/80 pt-3">
                  <span class="text-text-primary">{{ $t('page.invoices.total_ttc') }}</span>
                  <span class="text-text-primary font-mono tabular-nums whitespace-nowrap">{{ formatXOF(invoice.total_xof) }}</span>
                </div>
                <div class="flex justify-between text-sm pt-1">
                  <span class="text-text-tertiary">{{ $t('page.invoices.paid') }}</span>
                  <span class="font-mono font-semibold tabular-nums whitespace-nowrap text-emerald-700 dark:text-emerald-400">{{ formatXOF(paidAmount) }}</span>
                </div>
                <div class="flex justify-between text-sm font-bold">
                  <span :class="balanceDue > 0 ? 'text-red-600 dark:text-red-400' : 'text-text-tertiary'">{{ $t('page.invoices.balance_due') }}</span>
                  <span class="font-mono tabular-nums whitespace-nowrap" :class="balanceDue > 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-700 dark:text-emerald-400'">{{ formatXOF(balanceDue) }}</span>
                </div>
              </div>

              <div class="w-full lg:max-w-sm lg:ml-auto rounded-2xl border border-border/70 bg-surface-secondary/30 p-4">
                <div class="flex items-center justify-between gap-3">
                  <p class="text-[11px] font-extrabold uppercase tracking-wider text-text-tertiary">{{ $t('page.invoices.payments') }}</p>
                  <router-link
                    v-if="canRecordPayment"
                    :to="{ name: 'Payments', query: { invoice_id: invoice.id } }"
                    class="text-xs font-bold text-[var(--dash-accent)] hover:underline whitespace-nowrap"
                  >
                    {{ $t('page.invoices.record_payment') }}
                  </router-link>
                </div>

                <div v-if="invoice.payments && invoice.payments.length" class="mt-3 space-y-2">
                  <div v-for="payment in invoice.payments" :key="payment.id" class="flex items-start justify-between gap-3 text-sm py-2 border-b border-border/50 last:border-0 last:pb-0">
                    <div class="min-w-0">
                      <p class="font-semibold text-text-primary">{{ formatDate(payment.payment_date) }}</p>
                      <p class="text-xs text-text-tertiary">
                        <span v-if="payment.method">{{ payment.method }}</span>
                        <span v-if="payment.method && payment.reference"> · </span>
                        <span v-if="payment.reference">{{ payment.reference }}</span>
                        <span v-if="!payment.method && !payment.reference">—</span>
                      </p>
                    </div>
                    <span class="font-mono font-bold text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(payment.amount_xof) }}</span>
                  </div>
                </div>
                <p v-else class="mt-3 text-sm text-text-tertiary">{{ $t('page.invoices.no_payments') }}</p>
              </div>
            </div>
          </div>
        </div>
      </template>
    </div>

    <BaseModal v-model="cancelModalOpen" :title="$t('page.invoices.cancel_title')" size="md">
      <div class="space-y-4">
        <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
          <p class="font-semibold">{{ $t('page.invoices.cancel_warning') }}</p>
          <p v-if="hasPayments" class="mt-2 font-semibold text-red-700 dark:text-red-300">{{ $t('page.invoices.cancel_warning_has_payments') }}</p>
        </div>

        <div class="space-y-1.5">
          <label class="block text-[13px] font-bold text-text-primary">
            {{ $t('page.invoices.cancel_reason') }} <span class="text-red-500">*</span>
          </label>
          <textarea
            v-model="cancelReason"
            rows="3"
            class="pro-form-control"
            :placeholder="$t('page.invoices.cancel_reason_placeholder')"
            :disabled="cancelling || hasPayments"
          ></textarea>
          <p v-if="cancelReasonError" class="text-xs font-medium text-red-500">{{ cancelReasonError }}</p>
        </div>
      </div>
      <template #footer>
        <BaseButton variant="ghost" @click="cancelModalOpen = false">{{ $t('common.cancel') }}</BaseButton>
        <BaseButton variant="danger" :loading="cancelling" :disabled="hasPayments" @click="confirmCancel">
          {{ $t('page.invoices.mark_cancelled') }}
        </BaseButton>
      </template>
    </BaseModal>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, onMounted, inject } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import AdminLayout from '../../Components/AdminLayout.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseDropdown from '../../Components/ui/BaseDropdown.vue';
import BaseModal from '../../Components/ui/BaseModal.vue';
import { formatDate, formatDateTime, formatXOF } from '../../utils/format';
import {
  ArrowLeftIcon,
  ArrowDownTrayIcon,
  EnvelopeIcon,
  CheckIcon,
  CreditCardIcon,
  XCircleIcon,
  PrinterIcon,
  EllipsisHorizontalIcon,
  ChatBubbleLeftRightIcon,
  DocumentDuplicateIcon,
  ReceiptRefundIcon,
} from '@heroicons/vue/24/outline';

const { t } = useI18n();
const route = useRoute();
const router = useRouter();
const showToast = inject('showToast');
const invoice = ref(null);
const loading = ref(true);
const error = ref('');
const sendingEmail = ref(false);
const cancelModalOpen = ref(false);
const cancelReason = ref('');
const cancelReasonError = ref('');
const cancelling = ref(false);

const statusMap = {
  draft: { class: 'bg-surface-tertiary text-text-secondary border-border', dot: 'bg-text-tertiary', label: 'status.draft' },
  sent: { class: 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20', dot: 'bg-blue-500', label: 'status.sent' },
  unpaid: { class: 'bg-amber-500/10 text-amber-700 dark:text-amber-400 border-amber-500/20', dot: 'bg-amber-500', label: 'page.invoices.status_unpaid' },
  partial: { class: 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20', dot: 'bg-amber-500', label: 'status.partial' },
  paid: { class: 'bg-emerald-500/10 text-emerald-600 dark:text-[var(--dash-accent)] border-emerald-500/20', dot: 'bg-emerald-500', label: 'status.paid' },
  cancelled: { class: 'bg-red-500/10 text-red-600 dark:text-red-400 border-red-500/20', dot: 'bg-red-500', label: 'status.cancelled' },
  overdue: { class: 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20', dot: 'bg-rose-500', label: 'status.overdue' },
};

function statusClass(s) { return statusMap[s]?.class || 'bg-surface-tertiary text-text-secondary border-border'; }
function statusDotClass(s) { return statusMap[s]?.dot || 'bg-text-tertiary'; }
function statusLabel(s) { return statusMap[s]?.label || s; }

const paidAmount = computed(() => Number(invoice.value?.paid_xof) || 0);
const balanceDue = computed(() => {
  const explicit = invoice.value?.balance_due_xof;
  if (explicit !== null && explicit !== undefined) return Math.max(0, Number(explicit) || 0);
  return Math.max(0, (Number(invoice.value?.total_xof) || 0) - paidAmount.value);
});
const hasPayments = computed(() => paidAmount.value > 0 || (invoice.value?.payments?.length || 0) > 0);
const canRecordPayment = computed(() => ['sent', 'partial', 'overdue'].includes(invoice.value?.status));
const canCancel = computed(() => !['cancelled', 'paid'].includes(invoice.value?.status));

const overdueDays = computed(() => {
  if (!invoice.value?.due_date) return 0;
  if (['paid', 'cancelled', 'draft'].includes(invoice.value?.status)) return 0;
  const due = new Date(invoice.value.due_date);
  if (Number.isNaN(due.getTime())) return 0;
  const today = new Date();
  today.setHours(0,0,0,0); due.setHours(0,0,0,0);
  const diff = Math.floor((today - due) / 86400000);
  return diff > 0 ? diff : 0;
});

const isOverdue = computed(() => overdueDays.value > 0 && balanceDue.value > 0);

const displayStatus = computed(() => {
  const s = invoice.value?.status;
  if (s === 'sent' && balanceDue.value > 0) return 'unpaid';
  if ((s === 'overdue' || isOverdue.value) && balanceDue.value > 0 && s !== 'partial') return 'overdue';
  return s;
});

const displayStatusLabel = computed(() => {
  if (displayStatus.value === 'unpaid') return t('page.invoices.status_unpaid');
  return t(statusLabel(displayStatus.value));
});

const invoiceTaxRate = computed(() => {
  const items = invoice.value?.items || [];
  const rates = [...new Set(items.map((i) => Number(i.tax_rate) || 0))];
  if (rates.length === 1) return rates[0];
  const subtotal = Number(invoice.value?.subtotal_xof) || 0;
  const tax = Number(invoice.value?.tax_xof) || 0;
  if (subtotal > 0) return Math.round((tax / subtotal) * 10000) / 100;
  return 0;
});

const cancellationReason = computed(() => {
  const meta = invoice.value?.metadata;
  if (!meta || typeof meta !== 'object') return '';
  return meta.cancellation?.reason || '';
});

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

function cleanPhone(phone) {
  return String(phone || '').replace(/[^\d+]/g, '').replace(/^\+/, '');
}

function whatsappLink(phone, text) {
  const digits = cleanPhone(phone);
  const base = digits ? `https://wa.me/${digits}` : 'https://wa.me/';
  const message = String(text || '').trim();
  return message ? `${base}?text=${encodeURIComponent(message)}` : base;
}

function buildInvoiceMessage() {
  const name = invoice.value?.customer?.name || '';
  const number = invoice.value?.number || '';
  const total = formatXOF(invoice.value?.total_xof);
  const due = formatXOF(balanceDue.value);
  const dueDate = formatDate(invoice.value?.due_date);
  const parts = [
    `Bonjour ${name},`.trim(),
    `Voici la facture ${number} d'un montant de ${total}.`,
    balanceDue.value > 0 ? `Reste à payer : ${due} (échéance : ${dueDate}).` : 'Facture soldée. Merci.',
  ];
  return parts.join('\n');
}

async function downloadPdf() {
  try {
    const response = await axios.get(`/invoices/${route.params.id}/pdf`, { responseType: 'blob' });
    const url = window.URL.createObjectURL(new Blob([response.data], { type: 'application/pdf' }));
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', `Facture_${invoice.value.number}.pdf`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    window.URL.revokeObjectURL(url);
  } catch {
    showToast(t('common.download_error'), 'error');
  }
}

async function printInvoice() {
  try {
    const response = await axios.get(`/invoices/${route.params.id}/pdf`, { responseType: 'blob' });
    const url = window.URL.createObjectURL(new Blob([response.data], { type: 'application/pdf' }));
    const win = window.open(url, '_blank');
    if (!win) {
      const link = document.createElement('a');
      link.href = url;
      link.setAttribute('download', `Facture_${invoice.value.number}.pdf`);
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    }
    setTimeout(() => window.URL.revokeObjectURL(url), 60000);
  } catch {
    showToast(t('common.download_error'), 'error');
  }
}

async function sendEmail() {
  sendingEmail.value = true;
  try {
    await axios.post(`/invoices/${route.params.id}/send`);
    showToast(t('common.email_sent'), 'success');
  } catch {
    showToast(t('common.email_error'), 'error');
  } finally {
    sendingEmail.value = false;
  }
}

function sendWhatsApp() {
  const phone = invoice.value?.customer?.phone;
  const url = whatsappLink(phone, buildInvoiceMessage());
  window.open(url, '_blank', 'noopener');
}

async function duplicateInvoice() {
  try {
    const src = invoice.value;
    const payload = {
      customer_id: src.customer?.id || src.customer_id,
      issue_date: new Date().toISOString().slice(0, 10),
      due_date: new Date().toISOString().slice(0, 10),
      discount_xof: Number(src.discount_xof) || 0,
      discount_type: src.discount_type || 'fixed',
      notes: src.notes || null,
      terms: src.terms || null,
      items: (src.items || []).map((i) => ({
        product_id: i.product_id || null,
        description: i.description || '',
        quantity: Number(i.quantity) || 1,
        unit_price_xof: Math.round(Number(i.unit_price_xof) || 0),
        tax_rate: Number(i.tax_rate) || 0,
      })),
    };
    const { data } = await axios.post('/invoices', payload);
    const created = data.data ?? data;
    showToast(t('page.invoices.duplicated'), 'success');
    router.push({ name: 'InvoiceShow', params: { id: created.id } });
  } catch {
    showToast(t('page.invoices.duplicate_error'), 'error');
  }
}

function openCancelModal() {
  cancelReason.value = '';
  cancelReasonError.value = '';
  cancelModalOpen.value = true;
}

async function fetchInvoice() {
  loading.value = true;
  try {
    const { data } = await axios.get(`/invoices/${route.params.id}`);
    invoice.value = data.data ?? data;
  } catch {
    error.value = t('page.invoices.load_error');
  } finally {
    loading.value = false;
  }
}

async function updateStatus(status) {
  try {
    if (status === 'sent') {
      await axios.patch(`/invoices/${route.params.id}/mark-as-sent`);
      await fetchInvoice();
      showToast(t('common.status_updated'), 'success');
    }
  } catch {
    showToast(t('common.update_error'), 'error');
  }
}

async function confirmCancel() {
  cancelReasonError.value = '';
  if (hasPayments.value) {
    cancelReasonError.value = t('page.invoices.cancel_warning_has_payments');
    return;
  }
  if (!cancelReason.value.trim()) {
    cancelReasonError.value = t('page.invoices.cancel_reason_required');
    return;
  }
  cancelling.value = true;
  try {
    await axios.patch(`/invoices/${route.params.id}/mark-as-cancelled`, { reason: cancelReason.value.trim() });
    cancelModalOpen.value = false;
    await fetchInvoice();
    showToast(t('page.invoices.cancelled_success'), 'success');
  } catch (e) {
    const msg = e.response?.data?.message || t('common.update_error');
    cancelReasonError.value = msg;
    showToast(msg, 'error');
  } finally {
    cancelling.value = false;
  }
}

onMounted(fetchInvoice);
</script>
