<template>
  <AdminLayout>
    <div class="space-y-4">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between print:hidden">
        <div>
          <nav class="flex items-center gap-1.5 text-sm text-text-tertiary mb-2">
            <router-link :to="{ name: 'Payroll' }" class="hover:text-text-primary transition-colors">{{ $t('payroll.title') }}</router-link>
            <ChevronRightIcon class="w-4 h-4 text-text-tertiary/70" />
            <span class="text-text-secondary">{{ run?.period || '—' }}</span>
            <ChevronRightIcon class="w-4 h-4 text-text-tertiary/70" />
            <span class="font-medium text-text-primary truncate">{{ slip?.employee?.first_name }} {{ slip?.employee?.last_name }}</span>
          </nav>
          <p class="text-sm text-text-tertiary">{{ $t('payroll.payslip_title') }}</p>
        </div>
        <div class="flex items-center gap-2">
          <BaseButton variant="secondary" size="sm" :to="{ name: 'Payroll' }">
            <ArrowLeftIcon class="w-4 h-4" />{{ $t('common.back') }}
          </BaseButton>
          <BaseButton variant="primary" size="sm" @click="printPage">
            <PrinterIcon class="w-4 h-4" />{{ $t('payroll.print_payslip') }}
          </BaseButton>
        </div>
      </div>

      <div v-if="loading" class="space-y-4">
        <div v-for="n in 4" :key="n" class="h-16 bg-surface-tertiary rounded-xl animate-pulse"></div>
      </div>

      <div v-else-if="slip && run" class="bg-white text-slate-900 rounded-2xl border border-border print:border-0 print:shadow-none shadow-sm p-6 sm:p-8 max-w-4xl mx-auto">
        <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-4 mb-5">
          <div>
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $t('payroll.payslip') }}</p>
            <h1 class="text-2xl font-black text-slate-900 mt-1">{{ $t('payroll.payslip_title') }}</h1>
            <p class="text-sm text-slate-600 mt-1">{{ $t('payroll.period') }} : <span class="font-semibold">{{ run.period }}</span></p>
            <p class="text-sm text-slate-600">{{ formatDate(run.period_start) }} → {{ formatDate(run.period_end) }}</p>
          </div>
          <div class="text-right text-sm">
            <p class="font-bold text-slate-900">{{ companyName || '—' }}</p>
            <p class="text-slate-500">{{ $t('payroll.run_status.' + (run.status || 'draft')) }}</p>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6 text-sm">
          <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-2">{{ $t('payroll.employee') }}</p>
            <p class="font-bold text-slate-900">{{ slip.employee?.first_name }} {{ slip.employee?.last_name }}</p>
            <p class="text-slate-600">{{ slip.employee?.position || '—' }}</p>
            <p class="text-slate-600">{{ slip.employee?.department || '' }}</p>
          </div>
          <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-2">{{ $t('payroll.contract') }}</p>
            <p class="text-slate-700">{{ $t('payroll.contract_types.' + (slip.employee?.contract_type || 'cdi')) }}</p>
            <p class="text-slate-700">{{ $t('payroll.payment_method') }} : {{ paymentLabel(slip.employee?.payment_method) }}</p>
          </div>
        </div>

        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 flex gap-2 items-start mb-5">
          <span aria-hidden="true" class="mt-0.5">⚠️</span>
          <p>{{ $t('payroll.simulation_notice') }}</p>
        </div>

        <div class="space-y-5">
          <section>
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500 mb-2">{{ $t('payroll.employee_deductions_section') }}</p>
            <div class="overflow-x-auto rounded-xl border border-slate-200">
              <table class="w-full min-w-[420px] text-sm">
                <thead class="bg-slate-100">
                  <tr>
                    <th class="px-4 py-2.5 text-left font-bold text-slate-600">{{ $t('payroll.line') }}</th>
                    <th class="px-4 py-2.5 text-right font-bold text-slate-600 whitespace-nowrap">{{ $t('payroll.rate') }}</th>
                    <th class="px-4 py-2.5 text-right font-bold text-slate-600 whitespace-nowrap">{{ $t('payroll.amount_xof') }}</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                  <tr v-for="(line, idx) in earningAndEmployeeLines" :key="`e-${idx}`">
                    <td class="px-4 py-2.5 text-slate-800">{{ lineLabel(line) }}</td>
                    <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap text-slate-600">{{ line.rate ? formatRate(line.rate) : '—' }}</td>
                    <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap font-medium" :class="line.type === 'deduction' ? 'text-rose-700' : 'text-slate-900'">
                      {{ line.type === 'deduction' ? '−' : '' }}{{ formatAmount(line.amount_xof ?? line.amount ?? 0) }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>

          <section>
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500 mb-2">{{ $t('payroll.employer_contributions_section') }}</p>
            <div class="overflow-x-auto rounded-xl border border-slate-200">
              <table class="w-full min-w-[420px] text-sm">
                <thead class="bg-slate-100">
                  <tr>
                    <th class="px-4 py-2.5 text-left font-bold text-slate-600">{{ $t('payroll.line') }}</th>
                    <th class="px-4 py-2.5 text-right font-bold text-slate-600 whitespace-nowrap">{{ $t('payroll.rate') }}</th>
                    <th class="px-4 py-2.5 text-right font-bold text-slate-600 whitespace-nowrap">{{ $t('payroll.amount_xof') }}</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                  <tr v-for="(line, idx) in employerLines" :key="`p-${idx}`">
                    <td class="px-4 py-2.5 text-slate-800">{{ lineLabel(line) }}</td>
                    <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap text-slate-600">{{ line.rate ? formatRate(line.rate) : '—' }}</td>
                    <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap font-medium text-slate-900">{{ formatAmount(line.amount_xof ?? line.amount ?? 0) }}</td>
                  </tr>
                  <tr class="bg-slate-50 font-semibold">
                    <td class="px-4 py-2.5 text-slate-800" colspan="2">{{ $t('payroll.employer_contributions_total') }}</td>
                    <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap text-slate-900">{{ formatAmount(employerTotal) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>
        </div>

        <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="text-xs text-slate-500 space-y-1">
            <p>{{ $t('payroll.gross') }} : <span class="font-semibold text-slate-700">{{ formatAmount(slip.gross_salary_xof) }} XOF</span></p>
            <p>{{ $t('payroll.deductions') }} : <span class="font-semibold text-slate-700">{{ formatAmount(slip.deductions_xof) }} XOF</span></p>
            <p>{{ $t('payroll.employer_contributions_total') }} : <span class="font-semibold text-slate-700">{{ formatAmount(employerTotal) }} XOF</span></p>
          </div>
          <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2 text-sm">
            <div class="flex justify-between gap-3"><span class="text-slate-600">{{ $t('payroll.gross') }}</span><span class="font-semibold tabular-nums whitespace-nowrap">{{ formatAmount(slip.gross_salary_xof) }} XOF</span></div>
            <div class="flex justify-between gap-3"><span class="text-slate-600">{{ $t('payroll.deductions') }}</span><span class="font-semibold tabular-nums whitespace-nowrap">− {{ formatAmount(slip.deductions_xof) }} XOF</span></div>
            <div class="flex justify-between gap-3 pt-2 border-t border-slate-200 font-black text-base">
              <span class="text-slate-900">{{ $t('payroll.net_to_pay') }}</span>
              <span class="tabular-nums whitespace-nowrap text-[var(--dash-accent)]">{{ formatAmount(slip.net_salary_xof) }} XOF</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import axios from 'axios'
import AdminLayout from '../../Components/AdminLayout.vue'
import BaseButton from '../../Components/ui/BaseButton.vue'
import { ArrowLeftIcon, PrinterIcon, ChevronRightIcon } from '@heroicons/vue/24/outline'

const { t, locale } = useI18n()
const route = useRoute()
const router = useRouter()
const loading = ref(true)
const run = ref(null)
const slip = ref(null)
const companyName = ref('')

const earningAndEmployeeLines = computed(() => (slip.value?.lines || []).filter((l) => l.side !== 'employer'))
const employerLines = computed(() => (slip.value?.lines || []).filter((l) => l.side === 'employer' && l.type === 'contribution'))
const employerTotal = computed(() => employerLines.value.reduce((s, l) => s + (Number(l.amount_xof ?? l.amount ?? 0) || 0), 0))

function formatAmount(v) { return new Intl.NumberFormat(locale.value, { maximumFractionDigits: 0 }).format(Number(v) || 0) }
function formatDate(v) { return v ? new Date(v).toLocaleDateString(locale.value) : '—' }
function formatRate(rate) { return `${new Intl.NumberFormat(locale.value, { maximumFractionDigits: 2 }).format((Number(rate) || 0) * 100)} %` }
function paymentLabel(v) { return ({ cash: t('payroll.payment_methods.cash'), mobile_money: t('payroll.payment_methods.mobile_money'), bank: t('payroll.payment_methods.bank'), orange_money: 'Orange Money', moov_money: 'Moov Money' }[v] || v || '—') }
function lineLabel(line) {
  const key = line?.key
  const map = { base_salary: t('payroll.base_salary'), inps_retraite: 'INPS retraite', amo: 'AMO', inps_invalidite_survivants: 'INPS invalidité/survivants', prestations_familiales: 'Prestations familiales', anpe: 'ANPE', atmp: 'ATMP', its: 'ITS' }
  return map[key] || line?.label || key || '—'
}

function printPage() { window.print() }

onMounted(async () => {
  try {
    const { data } = await axios.get(`/payroll-runs/${route.params.runId}`)
    run.value = data.data
    slip.value = (run.value?.payslips || []).find((s) => String(s.id) === String(route.params.payslipId)) || null
    try {
      const me = await axios.get('/me')
      companyName.value = me.data?.data?.company?.name || me.data?.company?.name || ''
    } catch {}
    if (!slip.value) router.push({ name: 'Payroll' })
  } catch {
    router.push({ name: 'Payroll' })
  } finally {
    loading.value = false
  }
})
</script>
