<script setup>
import { computed } from 'vue'
import { Button, Empty, Page, Pager, Panel, Table } from '@/components/ui'
import { useApp, useFilters } from '@/lib'

const { kind } = defineProps(['kind', 'list'])
const T = computed(() => kind === 'transfer')
const { allowed } = useApp()
const { f } = useFilters({ offset: 0 }, ['list'])
const one = computed(() => (T.value ? 'warehouse transfer' : 'stock adjustment'))
const columns = [
  { key: 'number', label: 'Number' },
  { key: 'date', label: 'Date', type: 'date' },
  { key: 'reason', label: 'Reason' },
  { key: 'items', label: 'Lines', type: 'num' },
  { key: 'value', label: 'Value', type: 'money' },
  { key: 'user', label: 'Entered by' }
]
</script>

<template>
  <Page :title="T ? 'Warehouse transfers' : 'Stock adjustments'">
    <template v-if="allowed('inventory.write')" #actions>
      <Button kind="primary" icon="plus" :to="`/stock/${kind}/new`">New {{ one }}</Button>
    </template>
    <Panel>
      <Table :rows="list.rows" :columns="columns">
        <template #empty>
          <Empty :title="`No ${one}s yet`" />
        </template>
      </Table>
      <Pager v-model:offset="f.offset" :total="list.total" :limit="50" />
    </Panel>
  </Page>
</template>
