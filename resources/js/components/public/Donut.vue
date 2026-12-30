<script setup>
import { computed } from 'vue'
import { WAYS, all } from '@/lib/pos-land.js'

const { ways } = defineProps(['ways'])
const total = computed(() => all(Object.values(ways)))
const R = 42
const C = 2 * Math.PI * R
const pc = computed(() => WAYS.map(([k]) => (ways[k] / total.value) * 100))
const whole = computed(() => pc.value.map(Math.floor))
const order = computed(() =>
  pc.value
    .map((v, i) => [v % 1, i])
    .sort((a, b) => b[0] - a[0])
    .map(x => x[1])
)
const shown = computed(() => whole.value.map((v, i) => v + (order.value.indexOf(i) < 100 - all(whole.value) ? 1 : 0)))
const part = i => (ways[WAYS[i][0]] / total.value) * C
const before = i => WAYS.slice(0, i).reduce((s, _, j) => s + part(j), 0)
</script>

<template>
  <div class="pl-donut">
    <svg viewBox="0 0 116 116" aria-hidden="true">
      <circle cx="58" cy="58" :r="R" fill="none" stroke="#fff" stroke-opacity=".08" stroke-width="15" />
      <circle
        v-for="([k,, c], i) in WAYS"
        :key="k"
        cx="58"
        cy="58"
        :r="R"
        fill="none"
        :stroke="c"
        stroke-width="15"
        :stroke-dasharray="`${Math.max(0, part(i) - 3)} ${C}`"
        :stroke-dashoffset="-before(i)"
        transform="rotate(-90 58 58)"
      />
    </svg>
    <ul>
      <li v-for="([k, l, c], i) in WAYS" :key="k"><i :style="{ background: c }" />{{ l }}<b>{{ shown[i] }}%</b></li>
    </ul>
  </div>
</template>
