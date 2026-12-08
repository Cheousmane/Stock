<template>
  <svg :width="width" :height="height" :viewBox="`0 0 ${width} ${height}`" fill="none" class="overflow-visible">
    <defs>
      <linearGradient :id="gid" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" :stop-color="color" stop-opacity="0.28" />
        <stop offset="100%" :stop-color="color" stop-opacity="0" />
      </linearGradient>
    </defs>
    <path v-if="areaPath" :d="areaPath" :fill="`url(#${gid})`" />
    <path v-if="linePath" :d="linePath" :stroke="color" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-intro="sparkline-path" />
  </svg>
</template>
<script setup>
import { computed } from 'vue'
const props = defineProps({
  data: { type: Array, default: () => [] },
  width: { type: Number, default: 120 },
  height: { type: Number, default: 36 },
  color: { type: String, default: '#4A6FD4' },
})
const gid = `sp-${Math.random().toString(36).slice(2)}`
const points = computed(() => {
  const d = props.data.length ? props.data : [0,0]
  const max = Math.max(...d, 1)
  const min = Math.min(...d, 0)
  const range = max - min || 1
  return d.map((v, i) => {
    const x = (i / (d.length - 1 || 1)) * props.width
    const y = props.height - ((v - min) / range) * (props.height - 4) - 2
    return [x, y]
  })
})
const linePath = computed(() => points.value.map((p,i)=>`${i===0?'M':'L'}${p[0].toFixed(1)},${p[1].toFixed(1)}`).join(' '))
const areaPath = computed(() => {
  if (!points.value.length) return ''
  const ln = linePath.value
  const last = points.value[points.value.length-1]
  const first = points.value[0]
  return `${ln} L${last[0].toFixed(1)},${props.height} L${first[0].toFixed(1)},${props.height} Z`
})
</script>
