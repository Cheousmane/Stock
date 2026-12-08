<template>
  <AdminLayout>
    <div class="space-y-4">
      <BasePageHeader :eyebrow="$t('payroll.hr')" :title="$t('payroll.title')" :subtitle="$t('payroll.description')">
        <template #actions>
          <BaseButton variant="ghost" size="sm" @click="refreshAll" :title="$t('common.refresh')" :aria-label="$t('common.refresh')">
            <ArrowPathIcon class="w-4 h-4" />
          </BaseButton>
        </template>
      </BasePageHeader>

      <!-- Tabs -->
      <div class="flex gap-6 border-b border-border" role="tablist">
        <button
          v-for="tab in tabs"
          :key="tab.key"
          type="button"
          role="tab"
          :aria-selected="activeTab === tab.key"
          class="pro-tab"
          :class="{ 'pro-tab--active': activeTab === tab.key }"
          @mousedown.prevent
          @click="activeTab = tab.key"
        >
          {{ tab.label }}
        </button>
      </div>

      <template v-if="loading">
        <BaseSkeleton :count="6" />
      </template>

      <!-- Employees tab -->
      <template v-else-if="activeTab === 'employees'">
        <div v-if="employees.length > 0" class="flex justify-end">
          <BaseButton variant="primary" size="sm" @click="openEmployeeModal()">
            <PlusIcon class="w-4 h-4" /> {{ $t('payroll.new_employee') }}
          </BaseButton>
        </div>

        <BaseEmptyState v-if="employees.length === 0" :title="$t('payroll.no_employees')" :description="$t('payroll.no_employees_description')">
          <BaseButton variant="primary" size="sm" class="mt-3" @click="openEmployeeModal()">
            <PlusIcon class="w-4 h-4" /> {{ $t('payroll.new_employee') }}
          </BaseButton>
        </BaseEmptyState>

        <div v-else class="rounded-xl border border-border overflow-hidden bg-surface">
          <table class="w-full text-sm">
            <thead class="bg-surface-secondary/60">
              <tr>
                <th class="px-4 py-3 text-left text-xs font-bold text-text-tertiary uppercase">{{ $t('payroll.name') }}</th>
                <th class="px-4 py-3 text-left text-xs font-bold text-text-tertiary uppercase">{{ $t('payroll.position') }}</th>
                <th class="px-4 py-3 text-left text-xs font-bold text-text-tertiary uppercase">{{ $t('payroll.contract') }}</th>
                <th class="px-4 py-3 text-right text-xs font-bold text-text-tertiary uppercase">{{ $t('payroll.base_salary') }}</th>
                <th class="px-4 py-3 text-center text-xs font-bold text-text-tertiary uppercase">{{ $t('common.status') }}</th>
                <th class="px-4 py-3 text-right text-xs font-bold text-text-tertiary uppercase">{{ $t('common.actions') }}</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border">
              <tr v-for="emp in employees" :key="emp.id" class="hover:bg-surface-secondary/40">
                <td class="px-4 py-3 font-semibold text-text-primary">{{ emp.first_name }} {{ emp.last_name }}</td>
                <td class="px-4 py-3 text-text-secondary">{{ emp.position || '—' }}</td>
                <td class="px-4 py-3 text-text-secondary">{{ contractLabel(emp.contract_type) }}</td>
                <td class="px-4 py-3 text-right tabular-nums font-bold text-text-primary">{{ formatPrice(emp.base_salary_xof) }}</td>
                <td class="px-4 py-3 text-center">
                  <BaseBadge :variant="emp.status === 'active' ? 'success' : 'default'" size="xs">{{ t(`payroll.status.${emp.status}`) }}</BaseBadge>
                </td>
                <td class="px-4 py-3 text-right">
                  <div class="flex justify-end gap-1.5">
                    <BaseButton variant="ghost" size="xs" @click="openEmployeeModal(emp)">{{ $t('common.edit') }}</BaseButton>
                    <BaseButton variant="danger-ghost" size="xs" @click="deleteEmployee(emp)">{{ $t('common.delete') }}</BaseButton>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>

      <!-- Payroll runs tab -->
      <template v-else>
        <div v-if="runs.length > 0" class="flex justify-end">
          <BaseButton variant="primary" size="sm" @click="openRunModal">
            <PlusIcon class="w-4 h-4" /> {{ $t('payroll.new_run') }}
          </BaseButton>
        </div>

        <BaseEmptyState v-if="runs.length === 0" :title="$t('payroll.no_runs')" :description="$t('payroll.no_runs_description')">
          <BaseButton variant="primary" size="sm" class="mt-3" @click="openRunModal">
            <PlusIcon class="w-4 h-4" /> {{ $t('payroll.new_run') }}
          </BaseButton>
        </BaseEmptyState>

        <div v-else class="space-y-3">
          <div
            v-for="run in runs"
            :key="run.id"
            class="rounded-xl border border-border bg-surface p-4"
          >
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <p class="text-sm font-extrabold text-text-primary">{{ $t('payroll.run_title', { period: run.period }) }}</p>
                <p class="text-xs text-text-tertiary">{{ formatDate(run.period_start) }} → {{ formatDate(run.period_end) }}</p>
                <p v-if="run.notes" class="mt-1 text-xs text-amber-700 dark:text-amber-400">{{ run.notes }}</p>
              </div>
              <div class="flex items-center gap-3 text-xs font-bold tabular-nums">
                <span class="text-text-secondary">{{ $t('payroll.gross') }}: {{ formatPrice(run.total_gross_xof) }}</span>
                <span class="text-text-secondary">{{ $t('payroll.net') }}: {{ formatPrice(run.total_net_xof) }}</span>
                <BaseBadge :variant="run.status === 'paid' ? 'success' : run.status === 'validated' ? 'info' : 'default'" size="xs">{{ t(`payroll.run_status.${run.status}`) }}</BaseBadge>
              </div>
              <div class="flex gap-1.5">
                <BaseButton v-if="run.status === 'draft'" variant="secondary" size="xs" @click="validateRun(run)">{{ $t('common.validate') }}</BaseButton>
                <BaseButton v-if="run.status !== 'paid'" variant="primary" size="xs" @click="payRun(run)">{{ $t('common.pay') }}</BaseButton>
                <BaseButton variant="ghost" size="xs" @click="viewRun(run)">{{ $t('common.details') }}</BaseButton>
                <BaseButton v-if="run.status !== 'paid'" variant="danger-ghost" size="xs" @click="deleteRun(run)">{{ $t('common.delete') }}</BaseButton>
              </div>
            </div>
          </div>
        </div>
      </template>
    </div>

    <!-- Employee modal -->
    <BaseModal v-model="employeeModalOpen" :title="editingEmployee ? $t('payroll.edit_employee') : $t('payroll.new_employee')" size="wide">
      <div class="space-y-5">
        <section class="space-y-3">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('payroll.section_identity') }}</p>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <BaseInput v-model="empForm.first_name" :label="$t('payroll.first_name')" required />
            <BaseInput v-model="empForm.last_name" :label="$t('payroll.name')" required />
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <BaseInput v-model="empForm.email" :label="$t('common.email')" type="email" placeholder="nom@exemple.com" />
            <BaseInput v-model="empForm.phone" :label="$t('common.phone')" placeholder="+223 00 00 00 00" />
          </div>
        </section>

        <section class="space-y-3">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('payroll.section_position') }}</p>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <BaseInput v-model="empForm.position" :label="$t('payroll.position')" />
            <BaseInput v-model="empForm.department" :label="$t('payroll.department')" />
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <BaseSelect v-model="empForm.contract_type" :label="$t('payroll.contract')" :options="contractOptions" />
            <BaseSelect v-model="empForm.status" :label="$t('common.status')" :options="statusOptions" />
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <BaseInput v-model="empForm.hire_date" :label="$t('payroll.hire_date')" type="date" />
            <BaseInput v-if="showEndDate" v-model="empForm.end_date" :label="$t('payroll.end_date')" type="date" :required="requiresEndDate" />
          </div>
        </section>

        <section class="space-y-3">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary">{{ $t('payroll.section_pay') }}</p>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <BaseInput v-model="empForm.base_salary_xof" :label="$t('payroll.base_salary_xof')" type="number" min="1" step="1" required placeholder="Ex : 150000" />
            <BaseSelect v-model="empForm.payment_method" :label="$t('payroll.payment_method')" :options="paymentOptions" />
          </div>
          <div v-if="showBankFields" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <BaseInput v-model="empForm.bank_name" :label="$t('payroll.bank')" />
            <BaseInput v-model="empForm.bank_account" :label="$t('payroll.bank_account')" />
          </div>
        </section>
      </div>
      <template #footer>
        <BaseButton variant="ghost" @click="employeeModalOpen = false">{{ $t('common.cancel') }}</BaseButton>
        <BaseButton variant="primary" :loading="saving" @click="saveEmployee">{{ $t('common.save') }}</BaseButton>
      </template>
    </BaseModal>

    <!-- New payroll run modal -->
    <BaseModal v-model="runModalOpen" :title="$t('payroll.new_period')">
      <div class="space-y-3">
        <BaseInput v-model="runMonth" :label="$t('payroll.period')" type="month" required />
        <div class="grid grid-cols-2 gap-3">
          <BaseInput v-model="runForm.period_start" :label="$t('payroll.start')" type="date" required />
          <BaseInput v-model="runForm.period_end" :label="$t('payroll.end')" type="date" required />
        </div>
        <BaseInput v-model="runForm.notes" :label="$t('common.notes')" />
        <div v-if="activeCount === 0" class="rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-3">
          <p class="text-xs font-semibold text-amber-700 dark:text-amber-400">
            {{ $t('payroll.no_active_employees') }}
          </p>
          <button type="button" class="mt-2 text-xs font-semibold text-[var(--dash-accent)] hover:underline" @click="goCreateEmployeeFromRun">
            {{ $t('payroll.add_employee_now') }}
          </button>
        </div>
        <p v-else class="text-xs text-text-tertiary">{{ $t('payroll.run_note') }}</p>
      </div>
      <template #footer>
        <BaseButton variant="ghost" @click="runModalOpen = false">{{ $t('common.cancel') }}</BaseButton>
        <BaseButton variant="primary" :loading="saving" :disabled="!canCreateRun" @click="createRun">{{ $t('common.create') }}</BaseButton>
      </template>
    </BaseModal>

    <!-- Run detail modal -->
    <BaseModal v-model="runDetailOpen" size="wide" :title="selectedRun ? $t('payroll.run_title', { period: selectedRun.period }) : $t('common.details')">
      <div v-if="selectedRun" class="space-y-3">
        <div v-if="selectedRun.notes" class="rounded-xl border border-border/70 bg-surface-secondary/30 p-3">
          <p class="text-[11px] font-bold uppercase tracking-wide text-text-tertiary mb-1">{{ $t('common.notes') }}</p>
          <p class="text-xs text-text-secondary">{{ selectedRun.notes }}</p>
        </div>

        <div class="rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-3">
          <p class="text-xs font-semibold text-amber-700 dark:text-amber-400">{{ $t('payroll.simulation_notice') }}</p>
        </div>
        <div class="grid grid-cols-3 gap-3 text-center">
          <div class="p-3 rounded-xl bg-surface-secondary/60">
            <p class="text-xs text-text-tertiary">{{ $t('payroll.gross') }}</p>
            <p class="text-sm font-bold tabular-nums">{{ formatAmount(selectedRun.total_gross_xof) }} <span class="text-[11px] font-semibold text-text-tertiary">XOF</span></p>
          </div>
          <div class="p-3 rounded-xl bg-surface-secondary/60">
            <p class="text-xs text-text-tertiary">{{ $t('payroll.deductions') }}</p>
            <p class="text-sm font-bold tabular-nums">
              <template v-if="Number(selectedRun.total_deductions_xof) > 0">{{ formatAmount(selectedRun.total_deductions_xof) }} <span class="text-[11px] font-semibold text-text-tertiary">XOF</span></template>
              <template v-else>{{ $t('payroll.deductions_not_calculated') }}</template>
            </p>
          </div>
          <div class="p-3 rounded-xl bg-surface-secondary/60">
            <p class="text-xs text-text-tertiary">{{ $t('payroll.net') }}</p>
            <p class="text-sm font-bold tabular-nums">{{ formatAmount(selectedRun.total_net_xof) }} <span class="text-[11px] font-semibold text-text-tertiary">XOF</span></p>
          </div>
        </div>
        <div class="rounded-xl border border-border overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full min-w-[560px] text-xs">
              <thead class="bg-surface-secondary/60">
                <tr>
                  <th class="px-3 py-2 text-left font-bold text-text-tertiary uppercase whitespace-nowrap">{{ $t('payroll.employee') }}</th>
                  <th class="px-3 py-2 text-right font-bold text-text-tertiary uppercase whitespace-nowrap">{{ $t('payroll.gross') }} (XOF)</th>
                  <th class="px-3 py-2 text-right font-bold text-text-tertiary uppercase whitespace-nowrap">{{ $t('payroll.deductions') }} (XOF)</th>
                  <th class="px-3 py-2 text-right font-bold text-text-tertiary uppercase whitespace-nowrap">{{ $t('payroll.net') }} (XOF)</th>
                  <th class="px-3 py-2 text-right font-bold text-text-tertiary uppercase whitespace-nowrap">{{ $t('payroll.payslip') }}</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border">
                <tr v-if="!(selectedRun.payslips || []).length">
                  <td colspan="5" class="px-3 py-6 text-center text-sm text-text-tertiary">{{ $t('payroll.no_payslips') }}</td>
                </tr>
                <tr v-for="slip in (selectedRun.payslips || [])" :key="slip.id">
                  <td class="px-3 py-2 text-text-primary font-semibold whitespace-nowrap">{{ slip.employee?.first_name }} {{ slip.employee?.last_name }}</td>
                  <td class="px-3 py-2 text-right tabular-nums whitespace-nowrap">{{ formatAmount(slip.gross_salary_xof) }}</td>
                  <td class="px-3 py-2 text-right tabular-nums whitespace-nowrap">{{ Number(slip.deductions_xof) > 0 ? formatAmount(slip.deductions_xof) : $t('payroll.deductions_not_calculated') }}</td>
                  <td class="px-3 py-2 text-right tabular-nums whitespace-nowrap font-bold">{{ formatAmount(slip.net_salary_xof) }}</td>
                  <td class="px-3 py-2 text-right whitespace-nowrap">
                    <router-link :to="{ name: 'PayrollPayslip', params: { runId: selectedRun.id, payslipId: slip.id } }" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--dash-accent)] hover:underline">
                      <PrinterIcon class="w-3.5 h-3.5" />{{ $t('payroll.print_payslip') }}
                    </router-link>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div v-for="slip in (selectedRun.payslips || [])" :key="`lines-${slip.id}`" class="rounded-xl border border-border/70 bg-surface-secondary/20 p-3">
          <p class="text-xs font-bold text-text-primary mb-2">
            {{ slip.employee?.first_name }} {{ slip.employee?.last_name }} — {{ $t('payroll.breakdown') }}
          </p>
          <div class="space-y-1.5">
            <div v-for="(line, idx) in (slip.lines || [])" :key="idx" class="flex items-center justify-between gap-3 text-xs">
              <span :class="line.type === 'deduction' ? 'text-rose-700 dark:text-rose-400' : (line.type === 'contribution' ? 'text-text-secondary' : 'text-text-secondary')">
                {{ lineLabel(line) }}
                <span v-if="line.rate" class="text-text-tertiary">({{ formatRate(line.rate) }})</span>
                <span v-if="line.side === 'employer'" class="text-text-tertiary">— {{ $t('payroll.employer_share') }}</span>
              </span>
              <span class="font-mono tabular-nums whitespace-nowrap" :class="line.type === 'deduction' ? 'text-rose-700 dark:text-rose-400' : 'text-text-primary'">
                {{ line.type === 'deduction' ? '−' : '' }}{{ formatAmount(line.amount_xof ?? line.amount ?? 0) }}
              </span>
            </div>

            <div class="flex items-center justify-between gap-3 text-xs pt-2 border-t border-border/60 font-bold">
              <span class="text-text-primary">{{ $t('payroll.net_to_pay') }}</span>
              <span class="font-mono tabular-nums whitespace-nowrap text-text-primary">{{ formatAmount(slip.net_salary_xof) }} XOF</span>
            </div>
            <div class="flex items-center justify-between gap-3 text-xs">
              <span class="text-text-secondary">{{ $t('payroll.employer_contributions_total') }}</span>
              <span class="font-mono tabular-nums whitespace-nowrap text-text-secondary">{{ formatAmount(slipEmployerContrib(slip)) }} XOF</span>
            </div>
          </div>
        </div>

        <div v-if="(selectedRun.payslips || []).length" class="rounded-xl border border-border/70 bg-surface p-4 space-y-2">
          <p class="text-xs font-bold uppercase tracking-wide text-text-tertiary">{{ $t('payroll.run_summary') }} (XOF)</p>
          <div class="flex items-center justify-between gap-3 text-sm">
            <span class="text-text-secondary">{{ $t('payroll.net_total_to_pay') }}</span>
            <span class="font-semibold font-mono tabular-nums whitespace-nowrap text-text-primary">{{ formatAmount(selectedRun.total_net_xof) }}</span>
          </div>
          <div class="flex items-center justify-between gap-3 text-sm">
            <span class="text-text-secondary">{{ $t('payroll.employee_deductions_total') }}</span>
            <span class="font-semibold font-mono tabular-nums whitespace-nowrap text-text-primary">{{ formatAmount(selectedRun.total_deductions_xof) }}</span>
          </div>
          <div class="flex items-center justify-between gap-3 text-sm">
            <span class="text-text-secondary">{{ $t('payroll.employer_contributions_total') }}</span>
            <span class="font-semibold font-mono tabular-nums whitespace-nowrap text-text-primary">{{ formatAmount(runEmployerContribTotal(selectedRun)) }}</span>
          </div>
          <div class="flex items-center justify-between gap-3 text-sm pt-2 border-t border-border/60 font-bold">
            <span class="text-text-primary">{{ $t('payroll.total_employer_cost') }}</span>
            <span class="font-mono tabular-nums whitespace-nowrap text-text-primary">{{ formatAmount(Number(selectedRun.total_gross_xof || 0) + runEmployerContribTotal(selectedRun)) }}</span>
          </div>
        </div>
      </div>
      <template #footer>
        <BaseButton variant="ghost" @click="runDetailOpen = false">{{ $t('common.close') }}</BaseButton>
      </template>
    </BaseModal>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import axios from 'axios'
import AdminLayout from '../../Components/AdminLayout.vue'
import BaseButton from '../../Components/ui/BaseButton.vue'
import BaseBadge from '../../Components/ui/BaseBadge.vue'
import BasePageHeader from '../../Components/ui/BasePageHeader.vue'
import BaseSkeleton from '../../Components/ui/BaseSkeleton.vue'
import BaseEmptyState from '../../Components/ui/BaseEmptyState.vue'
import BaseModal from '../../Components/ui/BaseModal.vue'
import BaseInput from '../../Components/ui/BaseInput.vue'
import BaseSelect from '../../Components/ui/BaseSelect.vue'
import { PlusIcon, ArrowPathIcon, PrinterIcon } from '@heroicons/vue/24/outline'

const { t, locale } = useI18n()
const activeTab = ref('employees')
const tabs = computed(() => [
  { key: 'employees', label: t('payroll.employees') },
  { key: 'runs', label: t('payroll.runs') },
])
const loading = ref(true)
const employees = ref([])
const runs = ref([])
const saving = ref(false)

const employeeModalOpen = ref(false)
const editingEmployee = ref(null)
const empForm = ref({})

const runModalOpen = ref(false)
const runForm = ref({ period: '', period_start: '', period_end: '', notes: '' })
const runMonth = ref('')
const activeCount = computed(() => employees.value.filter(e => e.status === 'active').length)

const pad = n => String(n).padStart(2, '0')
const toYmd = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`

// Le mois choisi remplit automatiquement période, début et fin (dates ensuite modifiables)
function applyMonth(ym) {
  if (!ym) return
  const [y, m] = ym.split('-').map(Number)
  runForm.value.period = ym
  runForm.value.period_start = toYmd(new Date(y, m - 1, 1))
  runForm.value.period_end = toYmd(new Date(y, m, 0))
}
watch(runMonth, applyMonth)

const canCreateRun = computed(() =>
  activeCount.value > 0
  && !!runForm.value.period
  && !!runForm.value.period_start
  && !!runForm.value.period_end
  && runForm.value.period_end >= runForm.value.period_start
)

const runDetailOpen = ref(false)
const selectedRun = ref(null)

const contractOptions = computed(() => ['cdi', 'cdd', 'stage', 'freelance'].map(value => ({ value, label: t(`payroll.contract_types.${value}`) })))
const statusOptions = computed(() => ['active', 'suspended', 'terminated'].map(value => ({ value, label: t(`payroll.status.${value}`) })))
const paymentOptions = computed(() => [
  { value: 'cash', label: t('payroll.payment_methods.cash') },
  { value: 'mobile_money', label: t('payroll.payment_methods.mobile_money') },
  { value: 'orange_money', label: 'Orange Money' },
  { value: 'moov_money', label: 'Moov Money' },
  { value: 'bank', label: t('payroll.payment_methods.bank') },
])

const showEndDate = computed(() => ['cdd', 'stage'].includes(empForm.value.contract_type))
const requiresEndDate = computed(() => ['cdd', 'stage'].includes(empForm.value.contract_type))
const showBankFields = computed(() => ['bank', 'bank_transfer'].includes(empForm.value.payment_method))

function contractLabel(v) { return v ? t(`payroll.contract_types.${v}`) : '—' }
function formatPrice(v) { return new Intl.NumberFormat(locale.value).format(v || 0) + ' XOF' }
function formatAmount(v) { return new Intl.NumberFormat(locale.value, { maximumFractionDigits: 0 }).format(Number(v) || 0) }
function formatDate(v) { return v ? new Date(v).toLocaleDateString(locale.value) : '—' }
function formatRate(rate) { return `${new Intl.NumberFormat(locale.value, { maximumFractionDigits: 2 }).format((Number(rate) || 0) * 100)} %` }
function lineLabel(line) {
  const key = line?.key
  const map = {
    base_salary: t('payroll.base_salary'),
    inps_retraite: 'INPS retraite',
    amo: 'AMO',
    inps_invalidite_survivants: 'INPS invalidité/survivants',
    prestations_familiales: 'Prestations familiales',
    anpe: 'ANPE',
    atmp: 'ATMP',
    its: 'ITS',
  }
  return map[key] || line?.label || key || '—'
}

function slipEmployerContrib(slip) {
  return (slip?.lines || [])
    .filter((l) => l?.side === 'employer' && l?.type === 'contribution')
    .reduce((sum, l) => sum + (Number(l.amount_xof ?? l.amount ?? 0) || 0), 0)
}

function runEmployerContribTotal(run) {
  return (run?.payslips || []).reduce((sum, slip) => sum + slipEmployerContrib(slip), 0)
}

async function refreshAll() {
  loading.value = true
  try {
    const [e, r] = await Promise.all([
      axios.get('/employees'),
      axios.get('/payroll-runs'),
    ])
    employees.value = e.data.data || []
    runs.value = r.data.data || []
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
}

function openEmployeeModal(emp = null) {
  editingEmployee.value = emp
  empForm.value = emp ? {
    ...emp,
    base_salary_xof: emp.base_salary_xof ?? '',
  } : {
    first_name: '', last_name: '', email: '', phone: '', position: '', department: '',
    contract_type: 'cdi', status: 'active', base_salary_xof: '', payment_method: 'cash',
    bank_name: '', bank_account: '', hire_date: '', end_date: '',
  }
  employeeModalOpen.value = true
}

async function saveEmployee() {
  if (!empForm.value.base_salary_xof || Number(empForm.value.base_salary_xof) <= 0) {
    alert(t('payroll.salary_required'))
    return
  }
  saving.value = true
  try {
    const payload = {
      ...empForm.value,
      base_salary_xof: Math.round(Number(empForm.value.base_salary_xof)),
      end_date: showEndDate.value ? (empForm.value.end_date || null) : null,
      bank_name: showBankFields.value ? empForm.value.bank_name : null,
      bank_account: showBankFields.value ? empForm.value.bank_account : null,
    }
    if (editingEmployee.value) {
      await axios.put(`/employees/${editingEmployee.value.id}`, payload)
    } else {
      await axios.post('/employees', payload)
    }
    employeeModalOpen.value = false
    await refreshAll()
  } catch (err) {
    console.error(err)
    alert(err.response?.data?.message || t('common.error'))
  } finally {
    saving.value = false
  }
}

async function deleteEmployee(emp) {
  if (!confirm(t('payroll.confirm_delete_employee', { name: `${emp.first_name} ${emp.last_name}` }))) return
  try {
    await axios.delete(`/employees/${emp.id}`)
    await refreshAll()
  } catch (err) { console.error(err) }
}

function openRunModal() {
  const now = new Date()
  runForm.value = { period: '', period_start: '', period_end: '', notes: '' }
  runMonth.value = `${now.getFullYear()}-${pad(now.getMonth() + 1)}`
  applyMonth(runMonth.value)
  runModalOpen.value = true
}

function goCreateEmployeeFromRun() {
  runModalOpen.value = false
  activeTab.value = 'employees'
  openEmployeeModal()
}

async function createRun() {
  saving.value = true
  try {
    await axios.post('/payroll-runs', runForm.value)
    runModalOpen.value = false
    await refreshAll()
  } catch (err) {
    console.error(err)
    const firstError = Object.values(err.response?.data?.errors || {})?.[0]?.[0]
    alert(firstError || err.response?.data?.message || t('common.error'))
  } finally {
    saving.value = false
  }
}

async function validateRun(run) {
  try {
    await axios.post(`/payroll-runs/${run.id}/validate`)
    await refreshAll()
  } catch (err) { console.error(err); alert(err.response?.data?.message || t('common.error')) }
}

async function payRun(run) {
  if (!confirm(t('payroll.confirm_pay_run'))) return
  try {
    await axios.post(`/payroll-runs/${run.id}/pay`)
    await refreshAll()
  } catch (err) { console.error(err); alert(err.response?.data?.message || t('common.error')) }
}

async function viewRun(run) {
  try {
    const { data } = await axios.get(`/payroll-runs/${run.id}`)
    selectedRun.value = data.data
    runDetailOpen.value = true
  } catch (err) { console.error(err) }
}

async function deleteRun(run) {
  if (!confirm(t('payroll.confirm_delete_run', { period: run.period }))) return
  try {
    await axios.delete(`/payroll-runs/${run.id}`)
    await refreshAll()
  } catch (err) {
    console.error(err)
    const firstError = Object.values(err.response?.data?.errors || {})?.[0]?.[0]
    alert(firstError || err.response?.data?.message || t('common.error'))
  }
}

onMounted(refreshAll)
</script>
