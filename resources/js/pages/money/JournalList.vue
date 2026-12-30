<script setup>
import { computed } from 'vue'
import ExportButton from '@/components/reports/ExportButton.vue'
import { Button, Empty, Page, Pager, Panel, SearchBox, Status, Table } from '@/components/ui'
import { qs, useApp, useFilters } from '@/lib'
import { KIND } from '@/lib/money.js'

const { kind, list } = defineProps(['kind', 'list'])
const K = computed(() => KIND[kind])
const { allowed } = useApp()
const { f } = useFilters({ q: '', offset: 0 }, ['list'])
const path = computed(() => '/journals' + qs({ kind, ...f.value }))
const cols = [
  { key: 'number', label: 'Number' },
  { key: 'date', label: 'Date', type: 'date' },
  { key: 'narration', label: 'Description' },
  { key: 'amount', label: 'Amount', type: 'money' },
  { key: 'cancelled', label: 'Status', text: r => (r.cancelled ? 'Cancelled' : 'Approved') }
]
</script>

<template>
  <Page :title="K[1]">
    <template #actions>
      <ExportButton :name="K[1]" :columns="cols" :rows="list.rows" :path="path" :total="list.total" />
      <Button v-if="allowed('accounting.write')" kind="primary" icon="plus" :to="`/journals/${kind}/new`">New {{ K[0].toLowerCase() }}</Button>
    </template>
    <Panel>
      <div class="filters"><SearchBox :model-value="f.q" @update:model-value="f = { q: $event, offset: 0 }" /></div>
      <Table :columns="cols" :rows="list.rows" :link="r => `/journal/${r.id}`">
        <template #cancelled="{ row: r }">
          <Status :of="r.cancelled ? 'void' : 'approved'" />
        </template>
        <template #empty>
          <Empty :title="`No ${K[1].toLowerCase()} yet`">
            <template #action>
              <Button v-if="allowed('accounting.write')" kind="primary" icon="plus" :to="`/journals/${kind}/new`">New {{ K[0].toLowerCase() }}</Button>
            </template>
          </Empty>
        </template>
      </Table>
      <Pager v-model:offset="f.offset" :total="list.total" :limit="50" />
    </Panel>
  </Page>
</template>
