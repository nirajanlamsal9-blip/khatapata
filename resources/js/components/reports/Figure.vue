<script setup>
import { computed } from 'vue'
import { Cell } from '@/components/ui'
import { money, qtyText } from '@/lib'

/** Accounting style: nothing is a dash and a negative sits in brackets. */
const { type } = defineProps({ type: String, v: null })
const show = computed(() => ({ money, qty: qtyText, pct: n => n.toFixed(1) + '%' })[type])
</script>

<template>
  <Cell v-if="!show" :column="{ key: 'v', type }" :row="{ v }" />
  <span v-else-if="v < 0" class="minus">({{ show(-v) }})</span>
  <template v-else>{{ v == null ? '' : v ? show(v) : '–' }}</template>
</template>
