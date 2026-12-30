<script setup>
import { computed } from 'vue'

const { hours } = defineProps(['hours'])
const W = 300
const H = 176
const top = computed(() => Math.max(...hours) * 1.12)
const p = computed(() => hours.map((v, i) => [6 + (i * (W - 16)) / (hours.length - 1), H - 4 - (v / top.value) * (H - 16)]))
const xsAll = computed(() => p.value.at(-1))
const x = computed(() => xsAll.value[0])
const y = computed(() => xsAll.value[1])
const line = computed(() =>
  p.value.reduce((d, [a, b], i) => {
    if (!i) return `M${a} ${b}`
    const [c, e] = p.value[i - 1],
      m = (a + c) / 2
    return `${d}C${m} ${e} ${m} ${b} ${a} ${b}`
  }, '')
)
</script>

<template>
  <svg class="pl-area" :viewBox="`0 0 ${W} ${H + 18}`" role="img" aria-label="Sales by hour, from 8 am to 5 pm">
    <defs>
      <linearGradient id="pl-fill" x1="0" y1="0" x2="0" y2="1">
        <stop stop-color="#d79be4" stop-opacity=".6" />
        <stop offset="1" stop-color="#d79be4" stop-opacity="0" />
      </linearGradient>
      <linearGradient id="pl-line" x1="0" y1="0" x2="1" y2="0"><stop stop-color="#a565b6" /><stop offset="1" stop-color="#ffd98a" /></linearGradient>
    </defs>
    <path v-for="f in [0.25, 0.5, 0.75]" :key="f" :d="`M0 ${H * f}h${W}`" stroke="#fff" stroke-opacity=".08" />
    <path :d="`${line}V${H}H6z`" fill="url(#pl-fill)" />
    <path :d="line" fill="none" stroke="url(#pl-line)" stroke-width="3.500" stroke-linecap="round" />
    <circle class="pl-pulse" :cx="x" :cy="y" r="6" fill="#ffd98a" />
    <circle :cx="x" :cy="y" r="5" fill="#ffd98a" stroke="#2a1034" stroke-width="2" />
    <text v-for="[t, a, k] in [['8 am', 6, 'start'], ['12', 6 + 4 * (W - 16) / 9, 'middle'], ['Now', W - 2, 'end']]" :key="t" :x="a" :y="H + 15" :text-anchor="k">{{ t }}</text>
  </svg>
</template>
