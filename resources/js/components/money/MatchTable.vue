<script setup>
import { MoneyInput, Table } from '@/components/ui'

/** Bills of one party that still need money, with an amount box on each. */
defineProps({ docs: Array })
const match = defineModel({ type: Object })
const columns = [
  { key: 'number', label: 'Bill' },
  { key: 'date', label: 'Date', type: 'date' },
  { key: 'payable', label: 'Billed', type: 'money' },
  { key: 'due', label: 'Left to pay', type: 'money' },
  { key: 'x', label: 'Match', type: 'num' }
]
</script>

<template>
  <Table :rows="docs" :columns="columns">
    <template #number="{ row: d }">{{ d.number }}<small v-if="d.reference" class="block">{{ d.reference }}</small></template>
    <template #x="{ row: d }">
      <MoneyInput :model-value="match[d.id] || 0" :aria-label="`Match to ${d.number}`" @update:model-value="match = { ...match, [d.id]: Math.min($event, d.due) }" />
    </template>
    <template #empty>
      <p class="quiet">No unpaid bills. The money will wait as an advance.</p>
    </template>
  </Table>
</template>
