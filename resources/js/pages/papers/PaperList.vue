<script setup>
import { computed } from 'vue'
import ExportButton from '@/components/reports/ExportButton.vue'
import { Button, DateInput, Empty, Page, Pager, Panel, SearchBox, STATUS, Status, Table, Tabs } from '@/components/ui'
import { money, qs, useApp, useFilters } from '@/lib'
import { DOCS, stateOf } from '@/lib/papers.js'

const { type, list } = defineProps(['type', 'list'])
const D = computed(() => DOCS[type])
const overdue = new URLSearchParams(location.search).get('overdue') // the link on Home
const { allowed } = useApp()
const { f } = useFilters({ q: '', tab: 'all', from: null, to: null, offset: 0 }, ['list'])
if (overdue) f.value.tab = 'overdue'
const put = x => (f.value = { ...f.value, offset: 0, ...x })
const canPay = computed(() => ['invoice', 'bill', 'expense'].includes(type))
const tabs = computed(() => [
  ['all', 'All'],
  ...(D.value?.posts ? [['draft', 'Waiting for approval']] : []),
  ...(canPay.value
    ? [
        ['unpaid', 'Unpaid'],
        ['overdue', 'Overdue']
      ]
    : []),
  ...(D.value && !D.value.posts
    ? [
        ['approved', 'Open'],
        ['converted', 'Converted']
      ]
    : []),
  ['void', 'Cancelled']
])
const path = computed(
  () =>
    '/documents' +
    qs({
      type,
      q: f.value.q,
      from: f.value.from,
      to: f.value.to,
      offset: f.value.offset,
      status: ['draft', 'approved', 'converted', 'void'].includes(f.value.tab) ? f.value.tab : null,
      unpaid: f.value.tab === 'unpaid' ? 1 : null,
      overdue: f.value.tab === 'overdue' ? 1 : null
    })
)
const cols = computed(() => [
  { key: 'number', label: 'Number', text: r => r.number || 'Draft' },
  { key: 'date', label: 'Date', type: 'date' },
  { key: 'contact', label: D.value.side === 'sales' ? 'Customer' : 'Supplier' },
  ...(D.value.side === 'purchase' && canPay.value ? [{ key: 'reference', label: type === 'bill' ? 'Supplier Invoice Ref. No' : 'Their bill no.' }] : []),
  ...(canPay.value ? [{ key: 'due_date', label: 'Due', type: 'date' }] : []),
  { key: 'total', label: 'Total', type: 'money' },
  ...(canPay.value ? [{ key: 'due', label: 'Left to pay', type: 'money', value: r => (r.status === 'approved' ? r.due : 0), text: r => (r.status === 'approved' && r.due ? money(r.due) : '–') }] : []),
  { key: 'status', label: 'Status', text: r => STATUS[stateOf(r)][0] }
])
const add = computed(() => allowed(D.value.side + '.write'))
</script>

<template>
  <Page :title="D.many">
    <template #actions>
      <ExportButton :name="D.many" :columns="cols" :rows="list.rows" :path="path" :total="list.total" />
      <Button v-if="add" kind="primary" icon="plus" :to="`/paper/new/${type}`">New {{ D.one.toLowerCase() }}</Button>
    </template>
    <template #tabs>
      <Tabs :model-value="f.tab" :items="tabs" @update:model-value="put({ tab: $event })" />
    </template>
    <Panel>
      <div class="filters">
        <SearchBox :model-value="f.q" placeholder="Number, party or bill no." @update:model-value="put({ q: $event })" />
        <DateInput :model-value="f.from" label="From date" clearable @update:model-value="put({ from: $event })" />
        <span>to</span>
        <DateInput :model-value="f.to" label="To date" clearable @update:model-value="put({ to: $event })" />
      </div>
      <Table :columns="cols" :rows="list.rows" :link="r => `/paper/${r.id}`">
        <template #status="{ row: r }">
          <Status :of="stateOf(r)" />
        </template>
        <template #empty>
          <Empty :title="f.q || f.tab !== 'all' ? 'Nothing matches' : `No ${D.many.toLowerCase()} yet`">
            <template v-if="add && !f.q && f.tab === 'all'" #action>
              <Button kind="primary" :to="`/paper/new/${type}`">New {{ D.one.toLowerCase() }}</Button>
            </template>
          </Empty>
        </template>
      </Table>
      <Pager v-model:offset="f.offset" :total="list.total" :limit="50" />
    </Panel>
  </Page>
</template>
