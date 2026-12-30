<script setup>
import { computed, ref } from 'vue'
import { money, short } from '@/lib'

/** Sales and purchases for the twelve BS months, side by side on one scale. */
const { data } = defineProps(['data'])
const at = ref(null)
const W = 720
const H = 220
const L = 52
const B = 26
const max = computed(() => Math.max(1, ...data.flatMap(d => [d.sales, d.purchase])))
const mag = computed(() => 10 ** Math.floor(Math.log10(max.value)))
const step = computed(() => [1, 2, 2.5, 5, 10].map(m => (m * mag.value) / 2).find(s => s * 4 >= max.value) || max.value / 4)
const top = computed(() => Math.ceil(max.value / step.value) * step.value)
const y = v => 8 + (H - B - 8) * (1 - Math.max(0, v) / top.value)
const bw = (W - L) / 12
const cur = computed(() => (at.value != null ? data[at.value] : null))
</script>

<template>
  <figure class="chart">
    <figcaption>
      <span><i class="c1" />Sales</span>
      <span><i class="c2" />Purchases and expenses</span>
      <output>
        <template v-if="cur"><strong>{{ cur.label }}</strong> Sales {{ money(cur.sales) || 0 }}, purchases {{ money(cur.purchase) || 0 }}</template>
        <template v-else>With VAT, less returns</template>
      </output>
    </figcaption>
    <svg :viewBox="`0 0 ${W} ${H}`" role="img" aria-label="Sales and purchases by month">
      <g v-for="(_, i) in Math.round(top / step) + 1" :key="i">
        <line :x1="L" :x2="W" :y1="y(i * step)" :y2="y(i * step)" />
        <text :x="L - 8" :y="y(i * step) + 4" text-anchor="end">{{ short(i * step) }}</text>
      </g>
      <g
        v-for="(d, i) in data"
        :key="d.key"
        :tabindex="d.future ? undefined : 0"
        :aria-label="`${d.label}: sales ${money(d.sales)}, purchases ${money(d.purchase)}`"
        :class="{ at: at === i }"
        @pointerenter="at = i"
        @pointerleave="at = null"
        @focus="at = i"
        @blur="at = null"
      >
        <rect class="hit" :x="L + i * bw" y="0" :width="bw" :height="H - B" />
        <path
          v-if="y(0) - y(d.sales) > 0"
          :class="'c1'"
          :d="`M${L + i * bw + bw / 2 - 13} ${y(0)}v${-(y(0) - y(d.sales) - Math.min(4, y(0) - y(d.sales)))}q0 ${-Math.min(4, y(0) - y(d.sales))} ${Math.min(4, y(0) - y(d.sales))} ${-Math.min(4, y(0) - y(d.sales))}h${12 - 2 * Math.min(4, y(0) - y(d.sales))}q${Math.min(4, y(0) - y(d.sales))} 0 ${Math.min(4, y(0) - y(d.sales))} ${Math.min(4, y(0) - y(d.sales))}v${y(0) - y(d.sales) - Math.min(4, y(0) - y(d.sales))}z`"
        />
        <path
          v-if="y(0) - y(d.purchase) > 0"
          :class="'c2'"
          :d="`M${L + i * bw + bw / 2 + 1} ${y(0)}v${-(y(0) - y(d.purchase) - Math.min(4, y(0) - y(d.purchase)))}q0 ${-Math.min(4, y(0) - y(d.purchase))} ${Math.min(4, y(0) - y(d.purchase))} ${-Math.min(4, y(0) - y(d.purchase))}h${12 - 2 * Math.min(4, y(0) - y(d.purchase))}q${Math.min(4, y(0) - y(d.purchase))} 0 ${Math.min(4, y(0) - y(d.purchase))} ${Math.min(4, y(0) - y(d.purchase))}v${y(0) - y(d.purchase) - Math.min(4, y(0) - y(d.purchase))}z`"
        />
        <text :class="{ dim: d.future }" :x="L + i * bw + bw / 2" :y="H - 8" text-anchor="middle">{{ d.label }}</text>
      </g>
    </svg>
  </figure>
</template>
