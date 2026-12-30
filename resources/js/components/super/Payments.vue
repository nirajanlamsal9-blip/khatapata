<script setup>
import { computed } from 'vue'
import { Button, Table } from '@/components/ui'
import { WAYS } from '@/lib/subscriptions.js'
import { PLANS } from '@/shared/plans.js'

/** What one business has paid, with undo for the newest. */
const { c } = defineProps(['c'])
const emit = defineEmits(['cancel'])
const newest = computed(() => c.payments.find(p => !p.cancelled)?.id)
const columns = [
  { key: 'created_at', label: 'Entered', type: 'time' },
  { key: 'plan', label: 'Plan' },
  { key: 'from_date', label: 'From', type: 'date' },
  { key: 'to_date', label: 'To', type: 'date' },
  { key: 'method', label: 'Paid by' },
  { key: 'amount', label: 'Amount', type: 'money' },
  { key: 'x', label: '' }
]
</script>

<template>
  <Table :rows="c.payments" :columns="columns">
    <template #plan="{ row: p }">{{ PLANS[p.plan].label }}</template>
    <template #method="{ row: p }">{{ WAYS[p.method] }}<small v-if="p.note" class="block">{{ p.note }}</small></template>
    <template #x="{ row: p }">
      <span v-if="p.cancelled" class="status bad">Cancelled</span>
      <Button v-else-if="p.id === newest" kind="small" @click="emit('cancel', p)">Cancel</Button>
    </template>
    <template #empty>
      <p class="quiet">No payments yet.</p>
    </template>
  </Table>
</template>
