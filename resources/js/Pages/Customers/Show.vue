<template>
  <AdminLayout>
    <div class="space-y-6">
      <div v-if="loading" class="py-12">
        <BaseSkeleton :count="4" />
      </div>

      <div v-else-if="error" class="py-12 text-center text-text-tertiary">{{ error }}</div>

      <template v-else-if="customer">
        <nav class="flex items-center gap-1.5 text-sm text-text-tertiary">
          <router-link :to="{ name: 'Customers' }" class="font-medium hover:text-text-primary transition-colors">
            {{ $t('page.customers.title') }}
          </router-link>
          <ChevronRightIcon class="w-4 h-4 text-text-tertiary/70" />
          <span class="font-medium text-text-primary truncate">{{ customer.name }}</span>
        </nav>

        <BasePageHeader :title="customer.name">
          <template #badge>
            <BaseBadge :variant="customer.is_active ? 'success' : 'default'" size="sm" dot>
              {{ customer.is_active ? $t('status.active') : $t('status.inactive') }}
            </BaseBadge>
            <BaseBadge v-if="Number(customer.balance_xof) > 0" variant="warning" size="sm" dot>
              {{ $t('page.customers.balance_due_badge') }}
            </BaseBadge>
          </template>
          <template #actions>
            <a
              v-if="customer.phone"
              :href="Number(customer.balance_xof) > 0 ? whatsAppReminderLink() : whatsAppLink(customer.phone)"
              target="_blank"
              rel="noopener"
              class="inline-flex items-center justify-center gap-2 font-semibold whitespace-nowrap transition-[transform,box-shadow,background-color,border-color,color,filter,opacity] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)] active:scale-[0.97] bg-emerald-600 text-white shadow-sm hover:brightness-105 rounded-xl px-3.5 py-2 text-[13px]"
            >
              <ChatBubbleOvalLeftEllipsisIcon class="w-4 h-4" />{{ Number(customer.balance_xof) > 0 ? $t('page.customers.send_reminder') : 'WhatsApp' }}
            </a>
            <a
              v-if="customer.phone"
              :href="`tel:${sanitizePhone(customer.phone)}`"
              class="inline-flex items-center justify-center gap-2 font-semibold whitespace-nowrap transition-[transform,box-shadow,background-color,border-color,color,filter,opacity] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)] active:scale-[0.97] bg-surface border border-border/80 text-text-primary shadow-xs hover:border-[var(--dash-accent)]/40 hover:bg-surface-secondary rounded-xl px-3.5 py-2 text-[13px]"
            >
              <PhoneIcon class="w-4 h-4" />{{ $t('page.customers.call') }}
            </a>
            <BaseButton
              v-if="Number(customer.balance_xof) > 0"
              variant="primary"
              size="sm"
              :to="unpaidInvoice ? { name: 'InvoiceShow', params: { id: unpaidInvoice.id } } : { name: 'Payments' }"
            >
              <BanknotesIcon class="w-4 h-4" />{{ $t('page.customers.collect_payment') }}
            </BaseButton>
            <BaseButton :variant="Number(customer.balance_xof) > 0 ? 'secondary' : 'primary'" size="sm" :to="{ name: 'InvoiceCreate', query: { customer_id: customer.id } }">
              <PlusIcon class="w-4 h-4" />{{ $t('page.customers.new_invoice') }}
            </BaseButton>

            <BaseDropdown align="right">
              <template #default="{ toggle }">
                <BaseButton variant="secondary" size="sm" @click="toggle">
                  {{ $t('common.more') }}
                  <ChevronDownIcon class="w-4 h-4" />
                </BaseButton>
              </template>
              <template #menu>
                <a v-if="customer.phone && Number(customer.balance_xof) > 0" :href="whatsAppReminderLink()" target="_blank" rel="noopener" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                  <ChatBubbleOvalLeftEllipsisIcon class="w-4 h-4 text-emerald-600" />{{ $t('page.customers.send_reminder') }}
                </a>
                <router-link :to="{ name: 'QuoteCreate', query: { customer_id: customer.id } }" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                  <DocumentPlusIcon class="w-4 h-4 text-text-tertiary" />{{ $t('page.customers.new_quote') }}
                </router-link>
                <router-link :to="{ name: 'CustomerEdit', params: { id: customer.id } }" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-text-primary hover:bg-surface-secondary transition-colors">
                  <PencilIcon class="w-4 h-4 text-text-tertiary" />{{ $t('common.edit') }}
                </router-link>
                <hr class="my-1 border-border" />
                <button @click="deleteOpen = true" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                  <TrashIcon class="w-4 h-4" />{{ hasHistory ? $t('page.customers.archive') : $t('common.delete') }}
                </button>
              </template>
            </BaseDropdown>
          </template>
        </BasePageHeader>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
          <div class="rounded-2xl border border-border bg-surface p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.customers.balance_due') }}</p>
            <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap" :class="Number(customer.balance_xof) > 0 ? 'text-red-600 dark:text-red-400' : 'text-text-tertiary'">
              {{ formatXOF(customer.balance_xof) }}
            </p>
            <p class="mt-1 text-[11px] font-medium text-text-tertiary">
              {{ Number(customer.balance_xof) > 0 ? $t('page.customers.balance_due_hint') : $t('page.customers.no_balance_due') }}
            </p>
          </div>
          <div class="rounded-2xl border border-border bg-surface p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.customers.total_purchased') }}</p>
            <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap" :class="totalPurchased > 0 ? 'text-text-primary' : 'text-text-tertiary'">
              {{ formatXOF(totalPurchased) }}
            </p>
            <p class="mt-1 text-[11px] font-medium text-text-tertiary">{{ $t('page.customers.invoice_count', { n: invoices.filter(i => i.status !== 'cancelled').length }) }}</p>
          </div>
          <div class="rounded-2xl border border-border bg-surface p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.customers.last_purchase') }}</p>
            <p class="mt-1 text-xl font-extrabold" :class="customer.last_invoice_at ? 'text-text-primary' : 'text-text-tertiary'">
              {{ customer.last_invoice_at ? formatDate(customer.last_invoice_at) : $t('page.customers.no_purchase') }}
            </p>
          </div>
          <div class="rounded-2xl border border-border bg-surface p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.customers.credit_limit_label') }}</p>
            <p class="mt-1 text-xl font-extrabold tabular-nums whitespace-nowrap" :class="creditState === 'danger' ? 'text-red-600 dark:text-red-400' : creditState === 'warning' ? 'text-amber-600 dark:text-amber-400' : 'text-text-primary'">
              {{ creditLimitLabel }}
            </p>
            <div v-if="customer.credit_limit_xof !== null && customer.credit_limit_xof !== undefined && Number(customer.credit_limit_xof) > 0" class="mt-2">
              <div class="h-1.5 w-full rounded-full bg-surface-tertiary overflow-hidden">
                <div class="h-full rounded-full transition-all" :class="creditState === 'danger' ? 'bg-red-500' : creditState === 'warning' ? 'bg-amber-400' : 'bg-emerald-400'" :style="{ width: `${creditUsagePercent}%` }"></div>
              </div>
              <p class="mt-1 text-[11px] font-medium text-text-tertiary">
                {{ $t('page.customers.credit_used', { used: formatXOF(customer.balance_xof), limit: formatXOF(customer.credit_limit_xof) }) }}
              </p>
            </div>
            <p v-else class="mt-1 text-[11px] font-medium text-text-tertiary">{{ $t('page.customers.no_credit_limit') }}</p>
          </div>
        </div>

        <BaseCard :title="$t('page.customers.info')" padding="lg">
          <dl class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-x-6 gap-y-4 text-sm">
            <div>
              <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('form.name') }}</dt>
              <dd class="mt-1 font-medium text-text-primary break-words">{{ customer.name }}</dd>
            </div>
            <div>
              <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.customers.type_label') }}</dt>
              <dd class="mt-1 text-text-primary">{{ customerTypeLabel }}</dd>
            </div>
            <div>
              <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('form.phone') }}</dt>
              <dd class="mt-1">
                <a v-if="customer.phone" :href="`tel:${sanitizePhone(customer.phone)}`" class="font-medium text-[var(--dash-accent)] hover:underline tabular-nums">{{ formatPhoneDisplay(customer.phone) }}</a>
                <span v-else class="text-text-tertiary">—</span>
              </dd>
            </div>
            <div>
              <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('form.email') }}</dt>
              <dd class="mt-1 break-words">
                <a v-if="customer.email" :href="`mailto:${customer.email}`" class="text-[var(--dash-accent)] hover:underline">{{ customer.email }}</a>
                <span v-else class="text-text-tertiary">—</span>
              </dd>
            </div>
            <div v-if="customer.address || customer.city || customer.country">
              <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('form.address') }}</dt>
              <dd class="mt-1 text-text-primary whitespace-pre-line break-words">
                {{ [customer.address, [customer.city, customer.country].filter(Boolean).join(', ')].filter(Boolean).join('\n') }}
              </dd>
            </div>
            <div>
              <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.customers.created_at_label') }}</dt>
              <dd class="mt-1 text-text-primary">{{ formatDate(customer.created_at) }}</dd>
            </div>

            <div v-if="isCompany && (customer.tax_number || customer.registration_number)">
              <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.customers.company_ids') }}</dt>
              <dd class="mt-1 text-text-primary space-y-0.5">
                <p v-if="customer.tax_number"><span class="text-text-tertiary">{{ $t('page.customers.tax_number_label') }} :</span> {{ customer.tax_number }}</p>
                <p v-if="customer.registration_number"><span class="text-text-tertiary">{{ $t('page.customers.registration_number_label') }} :</span> {{ customer.registration_number }}</p>
              </dd>
            </div>

            <div v-if="customer.notes" class="sm:col-span-2 xl:col-span-3">
              <dt class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('page.customers.notes_label') }}</dt>
              <dd class="mt-1 text-text-primary whitespace-pre-line break-words">{{ customer.notes }}</dd>
            </div>
          </dl>

          <div v-if="!hasExtraInfo" class="mt-4">
            <router-link :to="{ name: 'CustomerEdit', params: { id: customer.id } }" class="text-sm font-semibold text-[var(--dash-accent)] hover:underline">
              {{ $t('page.customers.complete_profile') }}
            </router-link>
          </div>
        </BaseCard>

        <div class="border-b border-border overflow-x-auto">
          <div class="flex min-w-max">
            <button @click="tab = 'invoices'" :class="tabClass('invoices')">{{ $t('page.customers.invoices_tab') }} ({{ invoices.length }})</button>
            <button @click="tab = 'quotes'" :class="tabClass('quotes')">{{ $t('page.customers.quotes_tab') }} ({{ quotes.length }})</button>
            <button @click="tab = 'payments'" :class="tabClass('payments')">{{ $t('page.customers.payments_tab') }} ({{ customerPayments.length }})</button>
            <button @click="tab = 'statement'" :class="tabClass('statement')">{{ $t('page.customers.statement_tab') }}</button>
            <button @click="tab = 'notes'" :class="tabClass('notes')">
              <span class="inline-flex items-center gap-1.5">
                {{ $t('page.customers.notes_tab') }}
                <span v-if="customer.notes" class="w-1.5 h-1.5 rounded-full bg-[var(--dash-accent)]"></span>
              </span>
            </button>
          </div>
        </div>

        <div v-if="tabLoading" class="py-8">
          <BaseSkeleton :count="3" />
        </div>

        <div v-else-if="tab === 'invoices'">
          <BaseEmptyState
            v-if="invoices.length === 0"
            :icon="DocumentTextIcon"
            :title="$t('page.customers.no_invoices_title')"
            :description="$t('page.customers.no_invoices_description')"
          >
            <BaseButton variant="primary" size="sm" :to="{ name: 'InvoiceCreate', query: { customer_id: customer.id } }">
              <PlusIcon class="w-4 h-4" />{{ $t('page.customers.new_invoice') }}
            </BaseButton>
          </BaseEmptyState>
          <div v-else class="bg-surface border border-border rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
              <table class="w-full min-w-[640px] divide-y divide-border">
                <thead class="bg-surface-secondary">
                  <tr>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-left text-text-tertiary uppercase">{{ $t('page.invoices.number') }}</th>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-left text-text-tertiary uppercase">{{ $t('page.invoices.date') }}</th>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-right text-text-tertiary uppercase">{{ $t('invoice.total') }}</th>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-center text-text-tertiary uppercase">{{ $t('common.status') }}</th>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-right text-text-tertiary uppercase">{{ $t('page.invoices.actions') }}</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-border">
                  <tr v-for="inv in invoices" :key="inv.id" class="hover:bg-surface-secondary">
                    <td class="px-6 py-4 text-sm font-medium text-text-primary">{{ inv.number }}</td>
                    <td class="px-6 py-4 text-sm text-text-tertiary">{{ formatDate(inv.issue_date) }}</td>
                    <td class="px-6 py-4 text-sm text-right font-medium text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(inv.total || inv.total_xof) }}</td>
                    <td class="px-6 py-4 text-center">
                      <BaseBadge :variant="invoiceBadgeVariant(inv.status)" size="sm">{{ $t(invoiceStatusLabel(inv.status)) }}</BaseBadge>
                    </td>
                    <td class="px-6 py-4 text-right">
                      <BaseButton variant="ghost" size="sm" :to="{ name: 'InvoiceShow', params: { id: inv.id } }">{{ $t('common.view') }}</BaseButton>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div v-else-if="tab === 'quotes'">
          <BaseEmptyState
            v-if="quotes.length === 0"
            :icon="DocumentDuplicateIcon"
            :title="$t('page.customers.no_quotes_title')"
            :description="$t('page.customers.no_quotes_description')"
          >
            <BaseButton variant="primary" size="sm" :to="{ name: 'QuoteCreate', query: { customer_id: customer.id } }">
              <PlusIcon class="w-4 h-4" />{{ $t('page.customers.new_quote') }}
            </BaseButton>
          </BaseEmptyState>
          <div v-else class="bg-surface border border-border rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
              <table class="w-full min-w-[640px] divide-y divide-border">
                <thead class="bg-surface-secondary">
                  <tr>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-left text-text-tertiary uppercase">{{ $t('page.quotes.number') }}</th>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-left text-text-tertiary uppercase">{{ $t('page.quotes.date') }}</th>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-right text-text-tertiary uppercase">{{ $t('common.total') }}</th>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-center text-text-tertiary uppercase">{{ $t('common.status') }}</th>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-right text-text-tertiary uppercase">{{ $t('page.quotes.actions') }}</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-border">
                  <tr v-for="q in quotes" :key="q.id" class="hover:bg-surface-secondary">
                    <td class="px-6 py-4 text-sm font-medium text-text-primary">{{ q.number }}</td>
                    <td class="px-6 py-4 text-sm text-text-tertiary">{{ formatDate(q.issue_date) }}</td>
                    <td class="px-6 py-4 text-sm text-right font-medium text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(q.total || q.total_xof) }}</td>
                    <td class="px-6 py-4 text-center">
                      <BaseBadge :variant="quoteBadgeVariant(q.status)" size="sm">{{ $t(quoteStatusLabel(q.status)) }}</BaseBadge>
                    </td>
                    <td class="px-6 py-4 text-right">
                      <BaseButton variant="ghost" size="sm" :to="{ name: 'QuoteShow', params: { id: q.id } }">{{ $t('common.view') }}</BaseButton>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div v-else-if="tab === 'payments'">
          <BaseEmptyState
            v-if="customerPayments.length === 0"
            :icon="BanknotesIcon"
            :title="$t('page.customers.no_payments_title')"
            :description="$t('page.customers.no_payments_description')"
          />
          <div v-else class="bg-surface border border-border rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
              <table class="w-full min-w-[560px] divide-y divide-border">
                <thead class="bg-surface-secondary">
                  <tr>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-left text-text-tertiary uppercase">{{ $t('common.date') }}</th>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-left text-text-tertiary uppercase">{{ $t('common.reference') }}</th>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-right text-text-tertiary uppercase">{{ $t('common.amount') }}</th>
                    <th class="px-6 py-3 text-xs font-medium tracking-wider text-center text-text-tertiary uppercase">{{ $t('common.status') }}</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-border">
                  <tr v-for="p in customerPayments" :key="p.id" class="hover:bg-surface-secondary">
                    <td class="px-6 py-4 text-sm text-text-tertiary whitespace-nowrap">{{ formatDate(p.payment_date || p.created_at) }}</td>
                    <td class="px-6 py-4 text-sm text-text-primary">{{ p.reference || p.invoice?.number || '—' }}</td>
                    <td class="px-6 py-4 text-sm text-right font-medium text-text-primary tabular-nums whitespace-nowrap">{{ formatXOF(p.amount_xof || p.amount) }}</td>
                    <td class="px-6 py-4 text-center">
                      <BaseBadge :variant="paymentBadgeVariant(p.status)" size="sm">{{ $t(paymentStatusLabel(p.status)) }}</BaseBadge>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div v-else-if="tab === 'statement'">
          <BaseCard padding="none">
            <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-border">
              <div>
                <p class="text-sm font-semibold text-text-primary">{{ $t('page.customers.statement_title') }}</p>
                <p class="text-xs text-text-tertiary">{{ $t('page.customers.statement_description') }}</p>
              </div>
              <BaseButton variant="secondary" size="sm" @click="printStatement">
                {{ $t('page.customers.print_statement') }}
              </BaseButton>
            </div>
            <div v-if="statementRows.length === 0" class="px-5 py-8 text-sm text-text-tertiary text-center">
              {{ $t('page.customers.no_statement') }}
            </div>
            <div v-else class="overflow-x-auto">
              <table class="w-full min-w-[680px] divide-y divide-border">
                <thead class="bg-surface-secondary">
                  <tr>
                    <th class="px-5 py-3 text-xs font-medium tracking-wider text-left text-text-tertiary uppercase">{{ $t('common.date') }}</th>
                    <th class="px-5 py-3 text-xs font-medium tracking-wider text-left text-text-tertiary uppercase">{{ $t('page.customers.statement_label') }}</th>
                    <th class="px-5 py-3 text-xs font-medium tracking-wider text-right text-text-tertiary uppercase">{{ $t('page.customers.debit') }}</th>
                    <th class="px-5 py-3 text-xs font-medium tracking-wider text-right text-text-tertiary uppercase">{{ $t('page.customers.credit') }}</th>
                    <th class="px-5 py-3 text-xs font-medium tracking-wider text-right text-text-tertiary uppercase">{{ $t('page.customers.running_balance') }}</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-border">
                  <tr v-for="(row, idx) in statementRows" :key="idx" class="hover:bg-surface-secondary">
                    <td class="px-5 py-3 text-sm text-text-tertiary whitespace-nowrap">{{ formatDate(row.date) }}</td>
                    <td class="px-5 py-3 text-sm text-text-primary">
                      <router-link v-if="row.to" :to="row.to" class="hover:text-[var(--dash-accent)] hover:underline">{{ row.label }}</router-link>
                      <span v-else>{{ row.label }}</span>
                    </td>
                    <td class="px-5 py-3 text-sm text-right tabular-nums whitespace-nowrap" :class="row.debit ? 'text-text-primary font-medium' : 'text-text-tertiary'">{{ row.debit ? formatXOF(row.debit) : '—' }}</td>
                    <td class="px-5 py-3 text-sm text-right tabular-nums whitespace-nowrap" :class="row.credit ? 'text-emerald-600 dark:text-emerald-400 font-medium' : 'text-text-tertiary'">{{ row.credit ? formatXOF(row.credit) : '—' }}</td>
                    <td class="px-5 py-3 text-sm text-right tabular-nums whitespace-nowrap font-semibold" :class="row.balance > 0 ? 'text-red-600 dark:text-red-400' : 'text-text-primary'">{{ formatXOF(row.balance) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </BaseCard>
        </div>

        <div v-else-if="tab === 'notes'">
          <BaseCard padding="lg">
            <p v-if="customer.notes" class="text-sm text-text-primary whitespace-pre-line break-words">{{ customer.notes }}</p>
            <p v-else class="text-sm text-text-tertiary">{{ $t('page.customers.no_notes') }}</p>
          </BaseCard>
        </div>

        <BaseModal v-model="deleteOpen" :title="hasHistory ? $t('page.customers.archive_title') : $t('common.confirm_delete')" size="sm">
          <p class="text-sm text-text-secondary">
            {{ hasHistory ? $t('page.customers.archive_confirm', { name: customer.name }) : $t('page.customers.delete_confirm', { name: customer.name }) }}
          </p>
          <template #footer>
            <BaseButton variant="ghost" @click="deleteOpen = false">{{ $t('common.cancel') }}</BaseButton>
            <BaseButton variant="danger" :loading="deleting" @click="executeDelete">
              {{ hasHistory ? $t('page.customers.archive') : $t('common.delete') }}
            </BaseButton>
          </template>
        </BaseModal>
      </template>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, onMounted, inject } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import AdminLayout from '../../Components/AdminLayout.vue';
import BaseBadge from '../../Components/ui/BaseBadge.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseCard from '../../Components/ui/BaseCard.vue';
import BasePageHeader from '../../Components/ui/BasePageHeader.vue';
import BaseSkeleton from '../../Components/ui/BaseSkeleton.vue';
import BaseModal from '../../Components/ui/BaseModal.vue';
import BaseEmptyState from '../../Components/ui/BaseEmptyState.vue';
import BaseDropdown from '../../Components/ui/BaseDropdown.vue';
import {
  PencilIcon,
  ArrowLeftIcon,
  TrashIcon,
  PlusIcon,
  PhoneIcon,
  DocumentPlusIcon,
  DocumentTextIcon,
  DocumentDuplicateIcon,
  BanknotesIcon,
  ChevronRightIcon,
  ChevronDownIcon,
  ChatBubbleOvalLeftEllipsisIcon,
} from '@heroicons/vue/24/outline';

const { t } = useI18n();
const showToast = inject('showToast');
const route = useRoute();
const router = useRouter();
const customer = ref(null);
const loading = ref(true);
const error = ref('');
const tab = ref('invoices');
const invoices = ref([]);
const quotes = ref([]);
const payments = ref([]);
const tabLoading = ref(false);
const deleteOpen = ref(false);
const deleting = ref(false);

const invoiceStatusMap = {
  draft: { variant: 'default', label: 'status.draft' },
  sent: { variant: 'info', label: 'status.sent' },
  paid: { variant: 'success', label: 'status.paid' },
  partial: { variant: 'warning', label: 'status.partial' },
  cancelled: { variant: 'danger', label: 'status.cancelled' },
  overdue: { variant: 'warning', label: 'status.overdue' },
};
const quoteStatusMap = {
  draft: { variant: 'default', label: 'status.draft' },
  sent: { variant: 'info', label: 'status.sent' },
  accepted: { variant: 'success', label: 'status.accepted' },
  rejected: { variant: 'danger', label: 'status.rejected' },
  converted: { variant: 'purple', label: 'status.converted' },
};

function invoiceBadgeVariant(s) { return invoiceStatusMap[s]?.variant || 'default'; }
function invoiceStatusLabel(s) { return invoiceStatusMap[s]?.label || s; }
function quoteBadgeVariant(s) { return quoteStatusMap[s]?.variant || 'default'; }
function quoteStatusLabel(s) { return quoteStatusMap[s]?.label || s; }

function paymentBadgeVariant(status) {
  const map = { completed: 'success', paid: 'success', pending: 'warning', failed: 'danger', cancelled: 'danger' };
  return map[status] || 'default';
}
function paymentStatusLabel(status) {
  const map = { completed: 'status.paid', paid: 'status.paid', pending: 'status.pending', failed: 'status.cancelled', cancelled: 'status.cancelled' };
  return map[status] || status || 'status.pending';
}

const isCompany = computed(() => !!(customer.value?.tax_number || customer.value?.registration_number));
const customerTypeLabel = computed(() => isCompany.value ? t('page.customers.type_company') : t('page.customers.type_individual'));

const totalPurchased = computed(() => {
  return invoices.value
    .filter((inv) => inv.status !== 'cancelled')
    .reduce((sum, inv) => sum + (Number(inv.total || inv.total_xof) || 0), 0);
});

const customerPayments = computed(() => {
  const invoiceIds = new Set(invoices.value.map((i) => i.id));
  return payments.value.filter((p) => invoiceIds.has(p.invoice_id));
});

const creditLimitLabel = computed(() => {
  const limit = customer.value?.credit_limit_xof;
  if (limit === null || limit === undefined || limit === '') return t('page.customers.unlimited');
  return formatXOF(limit);
});

const creditUsagePercent = computed(() => {
  const limit = Number(customer.value?.credit_limit_xof) || 0;
  const balance = Number(customer.value?.balance_xof) || 0;
  if (limit <= 0) return 0;
  return Math.min((balance / limit) * 100, 100);
});

const creditState = computed(() => {
  const pct = creditUsagePercent.value;
  if (pct >= 100) return 'danger';
  if (pct >= 80) return 'warning';
  return 'ok';
});

const hasExtraInfo = computed(() => {
  const c = customer.value || {};
  return !!(c.email || c.phone || c.address || c.city || c.country || c.tax_number || c.registration_number || c.notes);
});

const hasHistory = computed(() => ((Number(customer.value?.balance_xof) || 0) > 0) || invoices.value.length > 0);

const unpaidInvoice = computed(() => invoices.value.find((inv) => Number(inv.balance_due || inv.balance_due_xof || 0) > 0 && inv.status !== 'cancelled') || null);

const statementRows = computed(() => {
  const rows = [];
  for (const inv of invoices.value) {
    rows.push({
      date: inv.issue_date || inv.created_at,
      label: `${t('page.customers.statement_invoice')} ${inv.number || ''}`.trim(),
      debit: Number(inv.total || inv.total_xof) || 0,
      credit: 0,
      ref: inv.number,
      to: { name: 'InvoiceShow', params: { id: inv.id } },
    });
  }
  for (const p of customerPayments.value) {
    rows.push({
      date: p.payment_date || p.created_at,
      label: `${t('page.customers.statement_payment')}${p.reference ? ` (${p.reference})` : ''}`,
      debit: 0,
      credit: Number(p.amount_xof || p.amount) || 0,
      ref: p.reference || p.invoice?.number || '',
      to: null,
    });
  }
  rows.sort((a, b) => new Date(a.date || 0) - new Date(b.date || 0));
  let running = 0;
  return rows.map((r) => {
    running += r.debit - r.credit;
    return { ...r, balance: running };
  });
});

function tabClass(name) {
  return [
    'px-4 py-3 text-sm font-medium border-b-2 transition-colors',
    tab.value === name
      ? 'border-[var(--dash-accent)] text-[var(--dash-accent)]'
      : 'border-transparent text-text-tertiary hover:text-text-primary',
  ];
}

function formatXOF(amount) {
  return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Number(amount) || 0)} FCFA`;
}

function formatDate(value) {
  if (!value) return '—';
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return '—';
  return new Intl.DateTimeFormat('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(d);
}

function sanitizePhone(phone) {
  return String(phone || '').replace(/[^\d+]/g, '');
}
function formatPhoneDisplay(phone) {
  const raw = String(phone || '').trim();
  if (!raw) return '';
  const compact = raw.replace(/[\s.\-()]/g, '');
  const m = compact.match(/^(\+\d{3})(\d+)$/);
  if (m) {
    const code = m[1];
    const rest = m[2].replace(/(\d{2})(?=\d)/g, '$1 ').trim();
    return `${code} ${rest}`;
  }
  return raw;
}
function whatsAppLink(phone) {
  const raw = String(phone || '').trim();
  const digits = raw.replace(/\D/g, '');
  return `https://wa.me/${digits}`;
}

function whatsAppReminderLink() {
  const digits = String(customer.value?.phone || '').replace(/\D/g, '');
  const name = customer.value?.name || '';
  const amount = formatXOF(customer.value?.balance_xof || 0);
  const msg = t('page.customers.reminder_message', { name, amount });
  return `https://wa.me/${digits}?text=${encodeURIComponent(msg)}`;
}

async function fetchCustomer() {
  loading.value = true;
  try {
    const { data } = await axios.get(`/customers/${route.params.id}`);
    customer.value = data.data ?? data;
    await Promise.all([fetchInvoices(), fetchQuotes(), fetchPayments()]);
  } catch {
    error.value = t('page.customers.load_error');
  } finally {
    loading.value = false;
  }
}

async function fetchInvoices() {
  tabLoading.value = true;
  try {
    const { data } = await axios.get('/invoices', { params: { customer_id: route.params.id, per_page: 50 } });
    invoices.value = data.data ?? data ?? [];
  } catch { /* silent */ } finally { tabLoading.value = false; }
}

async function fetchQuotes() {
  try {
    const { data } = await axios.get('/quotes', { params: { customer_id: route.params.id, per_page: 50 } });
    quotes.value = data.data ?? data ?? [];
  } catch { /* silent */ }
}

async function fetchPayments() {
  try {
    const { data } = await axios.get('/payments', { params: { per_page: 100 } });
    payments.value = data.data ?? data ?? [];
  } catch { /* silent */ }
}

function printStatement() {
  const rows = statementRows.value.map((r) => `
    <tr>
      <td>${formatDate(r.date)}</td>
      <td>${r.label}</td>
      <td style="text-align:right">${r.debit ? formatXOF(r.debit) : '—'}</td>
      <td style="text-align:right">${r.credit ? formatXOF(r.credit) : '—'}</td>
      <td style="text-align:right;font-weight:700">${formatXOF(r.balance)}</td>
    </tr>`).join('');
  const html = `<!doctype html><html><head><meta charset="utf-8"><title>${t('page.customers.statement_title')} - ${customer.value?.name || ''}</title>
  <style>body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;padding:24px;color:#111}h1{font-size:20px;margin:0 0 4px}p{margin:0 0 16px;color:#555}table{width:100%;border-collapse:collapse;font-size:13px}th,td{padding:8px 6px;border-bottom:1px solid #e5e7eb}th{text-align:left;font-size:11px;text-transform:uppercase;color:#666}</style></head>
  <body>
    <h1>${t('page.customers.statement_title')} — ${customer.value?.name || ''}</h1>
    <p>${t('page.customers.balance_due')}: ${formatXOF(customer.value?.balance_xof || 0)}</p>
    <table><thead><tr><th>${t('common.date')}</th><th>${t('page.customers.statement_label')}</th><th style="text-align:right">${t('page.customers.debit')}</th><th style="text-align:right">${t('page.customers.credit')}</th><th style="text-align:right">${t('page.customers.running_balance')}</th></tr></thead><tbody>${rows}</tbody></table>
  </body></html>`;
  const w = window.open('', '_blank');
  if (!w) return;
  w.document.write(html);
  w.document.close();
  w.focus();
  w.print();
}

async function executeDelete() {
  deleting.value = true;
  try {
    const { data } = await axios.delete(`/customers/${customer.value.id}`);
    if (data?.archived) {
      showToast(t('page.customers.archived_success'), 'success');
    } else {
      showToast(t('page.customers.deleted'), 'success');
    }
    router.push({ name: 'Customers' });
  } catch {
    showToast(t('page.customers.delete_error'), 'error');
  } finally {
    deleting.value = false;
    deleteOpen.value = false;
  }
}

onMounted(fetchCustomer);
</script>
