<script setup>
import { router } from '@inertiajs/vue3'
import ExportButton from '@/components/reports/ExportButton.vue'
import { DateInput, Empty, Page, Panel, Table } from '@/components/ui'
import { money, qtyText, todayAd, useDate } from '@/lib'

const { period, report } = defineProps(['period', 'report'])
const show = dates => router.get('/making-report', { ...period, ...dates }, { only: ['period', 'report'], preserveState: true, preserveScroll: true, replace: true })
const d = useDate()
const today = todayAd()
const sum = k => report.rows.reduce((s, x) => s + x[k], 0)
const cols = [
  { key: 'name', label: 'Item' },
  { key: 'qty', label: 'Good', type: 'qty' },
  { key: 'rejected', label: 'Rejected', type: 'qty' },
  { key: 'standard', label: 'Parts by recipe', type: 'money' },
  { key: 'materials', label: 'Parts used', type: 'money' },
  { key: 'overhead', label: 'Labour, other', type: 'money' },
  { key: 'byproduct', label: 'By-products', type: 'money' },
  { key: 'each', label: 'Cost of each', type: 'money' },
  { key: 'sale_rate', label: 'Selling rate', type: 'money' }
]
const columns = [
  { key: 'name', label: 'Part' },
  { key: 'qty', label: 'Quantity', type: 'qty' },
  { key: 'value', label: 'Cost', type: 'money' }
]
const columns2 = [
  { key: 'name', label: 'Item' },
  { key: 'qty', label: 'Made', type: 'qty' },
  { key: 'expiry_date', label: 'Expires' }
]
</script>

<template>
  <Page title="Production report">
    <template v-if="report.rows.length > 0" #actions>
      <ExportButton name="Production report" :columns="cols" :rows="report.rows" />
    </template>
    <div class="filters"><DateInput :model-value="period.from" label="From" @update:model-value="show({ from: $event })" /><DateInput :model-value="period.to" label="To" @update:model-value="show({ to: $event })" /></div>
    <Panel title="What was made">
      <Table :rows="report.rows" :columns="cols" :totals="Object.fromEntries(['standard', 'materials', 'overhead', 'byproduct'].map(k => [k, sum(k)]))">
        <template #name="{ row: x }">{{ x.name }}<small class="block">{{ x.batches }} {{ x.batches === 1 ? 'batch' : 'batches' }}</small></template>
        <template #qty="{ row: x }">{{ `${qtyText(x.qty)} ${x.unit ?? ''}` }}</template>
        <template #rejected="{ row: x }">
          <span v-if="x.rejected" class="neg">{{ qtyText(x.rejected) }} ({{ (x.rejected * 100 / (x.qty + x.rejected)).toFixed(1) }}%)</span>
          <template v-else>–</template>
        </template>
        <template #each="{ row: x }">
          <strong>{{ money(x.each) }}</strong>
        </template>
        <template #empty>
          <Empty title="Nothing was made between these dates" />
        </template>
      </Table>
    </Panel>
    <div class="cols">
      <Panel title="Parts used">
        <Table :rows="report.used" :columns="columns">
          <template #qty="{ row: x }">{{ `${qtyText(x.qty)} ${x.unit ?? ''}` }}</template>
          <template #empty>
            <Empty title="No parts used" />
          </template>
        </Table>
      </Panel>
      <Panel title="Batches expiring within 90 days">
        <Table :rows="report.expiring" :columns="columns2">
          <template #name="{ row: x }">{{ x.name }}<small class="block">{{ x.batch_no || x.number }}</small></template>
          <template #expiry_date="{ row: x }">
            <span :class="{ neg: x.expiry_date <= today }">{{ d(x.expiry_date) }}</span>
          </template>
          <template #empty>
            <Empty title="None" />
          </template>
        </Table>
        <p v-if="report.expiring.length > 0" class="note">Shows how many were made, not how many are left.</p>
      </Panel>
    </div>
  </Page>
</template>
