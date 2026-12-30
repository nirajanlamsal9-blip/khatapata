<script setup>
import { ref } from 'vue'
import MonthPick from '@/components/staff/MonthPick.vue'
import { Button, Empty, Page, Panel, Status, Table } from '@/components/ui'
import { useAction, useCompanyApi } from '@/lib'
import { label, months, stateOf } from '@/lib/staff.js'

defineProps(['list'])
const call = useCompanyApi()
const period = ref(months()[0])
const [go, busy] = useAction()
const columns = [
  { key: 'period', label: 'Month' },
  { key: 'number', label: 'Number' },
  { key: 'people', label: 'People', type: 'num' },
  { key: 'gross', label: 'Salaries', type: 'money' },
  { key: 'ssf', label: 'SSF, both shares', type: 'money' },
  { key: 'tax', label: 'Tax', type: 'money' },
  { key: 'net', label: 'To pay staff', type: 'money' },
  { key: 'status', label: 'Status' }
]
</script>

<template>
  <Page title="Payroll">
    <template #actions>
      <div class="months">
        <MonthPick v-model="period" />
        <Button kind="primary" :busy="busy" @click="go(() => call('/payroll', { method: 'POST', body: { period } }))">Prepare salaries</Button>
      </div>
    </template>
    <Panel>
      <Table :rows="list.rows" :link="r => `/payroll/${r.id}`" :columns="columns">
        <template #period="{ row: r }">{{ label(r.period) }}</template>
        <template #status="{ row: r }">
          <Status :of="stateOf(r)" />
        </template>
        <template #empty>
          <Empty title="No payroll yet">
            <template #action>
              <Button to="/list/employees">Employees</Button>
            </template>
            Add your employees, then pick a month and prepare salaries.
          </Empty>
        </template>
      </Table>
    </Panel>
  </Page>
</template>
