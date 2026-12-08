<template>
  <div class="relative w-full" :class="hasData ? 'min-h-[240px]' : 'min-h-[140px]'">
    <canvas v-show="hasData" ref="chartRef"></canvas>
    <div v-if="!hasData" class="absolute inset-0 flex items-center justify-center rounded-xl bg-surface-secondary/30 border border-dashed border-border/60">
      <p class="text-sm text-text-tertiary">{{ $t('common.no_data') }}</p>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch, nextTick } from 'vue'
import { useI18n } from 'vue-i18n'
import { useTheme } from '../composables/useTheme'
import { Chart, registerables } from 'chart.js'
Chart.register(...registerables)

const { t: $t } = useI18n()
const { isDark } = useTheme()
const props = defineProps({
  data: { type: Array, default: () => [] },        // legacy: [{ month, revenue }]
  chart: { type: Array, default: null },           // [{ month, sales, purchases }]
})
const chartRef = ref(null)
let chart = null

const hasData = computed(() => (props.chart?.length || props.data?.length) > 0)

function formatXOF(v) {
  return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF', maximumFractionDigits: 0 }).format(v)
}

function renderChart() {
  if (!chartRef.value || !hasData.value) return
  if (chart) { chart.destroy(); chart = null }
  const ctx = chartRef.value.getContext('2d')
  const dark = isDark.value
  const useTwo = Array.isArray(props.chart) && props.chart.length > 0
  const labels = useTwo ? props.chart.map(d => d.month) : props.data.map(d => d.month)

  const datasets = useTwo ? [
    {
      label: 'Ventes',
      data: props.chart.map(d => d.sales),
      borderColor: '#4A6FD4',
      backgroundColor: (ctx2) => {
        const g = ctx2.chart.ctx.createLinearGradient(0, 0, 0, ctx2.chart.height || 220)
        g.addColorStop(0, 'rgba(74,111,212,0.3)')
        g.addColorStop(1, 'rgba(74,111,212,0)')
        return g
      },
      fill: true,
      tension: 0.42,
      pointRadius: 3,
      pointHoverRadius: 6,
      pointBackgroundColor: dark ? '#141414' : '#fff',
      pointBorderColor: '#4A6FD4',
      pointBorderWidth: 2,
      borderWidth: 2.5,
    },
    {
      label: 'Achats/Dépenses',
      data: props.chart.map(d => d.purchases),
      borderColor: '#F4A9B8',
      backgroundColor: (ctx2) => {
        const g = ctx2.chart.ctx.createLinearGradient(0, 0, 0, ctx2.chart.height || 220)
        g.addColorStop(0, 'rgba(244,169,184,0.35)')
        g.addColorStop(1, 'rgba(244,169,184,0)')
        return g
      },
      fill: true,
      tension: 0.42,
      pointRadius: 3,
      pointHoverRadius: 6,
      pointBackgroundColor: dark ? '#141414' : '#fff',
      pointBorderColor: '#F4A9B8',
      pointBorderWidth: 2,
      borderWidth: 2,
      borderDash: [5, 4],
    },
  ] : [{
    label: $t('component.revenue_chart.title'),
    data: props.data.map(d => d.revenue),
    borderColor: '#10b981',
    backgroundColor: (ctx2) => {
      const g = ctx2.chart.ctx.createLinearGradient(0, 0, 0, ctx2.chart.height || 220)
      g.addColorStop(0, dark ? 'rgba(16,185,129,0.35)' : 'rgba(16,185,129,0.18)')
      g.addColorStop(1, 'rgba(16,185,129,0)')
      return g
    },
    fill: true,
    tension: 0.42,
    pointRadius: 4,
    pointHoverRadius: 7,
    pointBackgroundColor: dark ? '#141414' : '#fff',
    pointBorderColor: '#10b981',
    pointBorderWidth: 2.5,
    borderWidth: 2.5,
  }]

  chart = new Chart(ctx, {
    type: 'line',
    data: { labels, datasets },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      aspectRatio: 2.2,
      resizeDelay: 100,
      interaction: { intersect: false, mode: 'index' },
      plugins: {
        legend: { display: useTwo, labels: { color: dark ? '#94a3b8' : '#64748b', boxWidth: 12, usePointStyle: true } },
        tooltip: {
          backgroundColor: dark ? '#1e1e1e' : '#fff',
          titleColor: dark ? '#f0f0f0' : '#171717',
          bodyColor: dark ? '#e2e8f0' : '#334155',
          borderColor: dark ? '#2a2a2a' : '#e5e5e5',
          borderWidth: 1,
          padding: 12,
          cornerRadius: 12,
          callbacks: { label: (ctx2) => `${ctx2.dataset.label}: ${formatXOF(ctx2.parsed.y)}` },
        },
      },
      scales: {
        x: { grid: { display: false }, ticks: { color: dark ? '#6b7280' : '#9ca3af', font: { size: 11 } } },
        y: { beginAtZero: true, grid: { color: dark ? 'rgba(255,255,255,0.04)' : 'rgba(0,0,0,0.04)' }, ticks: { color: dark ? '#6b7280' : '#9ca3af', font: { size: 11 }, callback: (v) => formatXOF(v) } },
      },
      animation: { duration: 900, easing: 'easeOutQuart' },
    },
  })
}

onMounted(() => { nextTick(renderChart) })
watch([() => props.data, () => props.chart], () => { nextTick(renderChart) }, { deep: true })
watch(isDark, () => { nextTick(renderChart) })
</script>
