<script setup>
import { computed } from 'vue'
import ExportButton from '@/components/reports/ExportButton.vue'
import { Button, Empty, Page, Pager, Panel, SearchBox, STATUS, Status, Table } from '@/components/ui'
import { money, qs, useApp, useFilters } from '@/lib'
import { PAY, method } from '@/lib/money.js'

const { type, unmatched } = defineProps(['type', 'unmatched', 'list'])
const D = computed(() => PAY[type])
const { allowed } = useApp()
const { f } = useFilters({ q: '', offset: 0 }, ['list'])
const path = computed(() => '/payments' + qs({ type, unmatched: unmatched ? 1 : null, ...f.value }))
const stateOf = r => (r.status === 'void' ? 'void' : r.cheque_status || 'approved')
const cols = computed(() => [
  { key: 'number', label: 'Number' },
  { key: 'date', label: 'Date', type: 'date' },
  { key: 'contact', label: D.value.who },
  { key: 'account', label: type === 'receipt' ? 'Into' : 'From' },
  { key: 'method', label: 'How', text: r => method(r.method) + (r.cheque_no ? ` ${r.cheque_no}` : '') },
  { key: 'amount', label: 'Amount', type: 'money' },
  { key: 'left', label: 'Not matched', type: 'money', value: r => (r.status === 'approved' ? Math.max(0, r.amount + r.tds - r.matched) : 0), text: r => (r.status === 'approved' && r.amount + r.tds > r.matched ? money(r.amount + r.tds - r.matched) : '–') },
  { key: 'status', label: 'Status', text: r => STATUS[stateOf(r)][0] }
])
</script>

<template>
  <Page :title="unmatched ? `Match ${D.many.toLowerCase()}` : D.many" :sub="unmatched ? 'Payments that are not yet tied to a bill. Open one to match it.' : undefined">
    <template #actions>
      <ExportButton :name="D.many" :columns="cols" :rows="list.rows" :path="path" :total="list.total" />
      <Button v-if="allowed('accounting.write')" kind="primary" icon="plus" :to="`/money/${type}/new`">New {{ D.one.toLowerCase() }}</Button>
    </template>
    <Panel>
      <div class="filters">
        <SearchBox :model-value="f.q" placeholder="Number, party or cheque" @update:model-value="f = { q: $event, offset: 0 }" />
      </div>
      <Table :columns="cols" :rows="list.rows" :link="r => `/payment/${r.id}`">
        <template #status="{ row: r }">
          <Status :of="stateOf(r)" />
        </template>
        <template #empty>
          <Empty :title="unmatched ? 'Every payment is matched' : `No ${D.many.toLowerCase()} yet`" />
        </template>
      </Table>
      <Pager v-model:offset="f.offset" :total="list.total" :limit="50" />
    </Panel>
  </Page>
</template>
