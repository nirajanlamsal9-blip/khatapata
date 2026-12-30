<script setup>
import { ref } from 'vue'
import { Button, DateInput, Empty, Loading, Modal, Problem, Status, Table } from '@/components/ui'
import { rupees, showTime, todayAd, useApp, useLoad } from '@/lib'
import { WAY } from '@/lib/print.js'

defineProps(['busy'])
const emit = defineEmits(['close', 'print'])
const date = ref(todayAd())
const { data, error } = useLoad(() => `/pos/sales?date=${date.value}`)
const { allowed } = useApp()
const columns = [
  { key: 'number', label: 'Bill' },
  { key: 'created_at', label: 'Time' },
  { key: 'contact', label: 'Customer' },
  { key: 'method', label: 'Paid by' },
  { key: 'total', label: 'Amount', type: 'money' },
  { key: 'user', label: 'Sold by' },
  { key: 'x', label: '' }
]
</script>

<template>
  <Modal wide title="POS sales" @close="emit('close')">
    <div class="day-sales">
      <div class="field"><span>Day</span><DateInput v-model="date" label="Day" /></div>
      <Problem v-if="error" :error="error" />
      <Loading v-else-if="!data" />
      <template v-else>
        <dl class="facts">
          <div><dt>Bills</dt><dd>{{ data.bills }}</dd></div>
          <div><dt>Sales</dt><dd>{{ rupees(data.total) }}</dd></div>
          <div v-for="[k, v] in Object.entries(data.ways)" :key="k"><dt>{{ WAY[k] }}</dt><dd>{{ rupees(v) }}</dd></div>
          <div><dt>Still on credit</dt><dd>{{ rupees(data.due) }}</dd></div>
        </dl>
        <Table :rows="data.rows" :link="r => `/paper/${r.id}`" :columns="columns">
          <template #created_at="{ row: r }">{{ showTime(r.created_at) }}</template>
          <template #method="{ row: r }">
            <Status v-if="r.status === 'void'" of="void" />
            <template v-else>{{ WAY[r.method] }}</template>
          </template>
          <template #x="{ row: r }">
            <span v-if="r.status === 'approved'" class="inline">
              <Button kind="small" icon="print" :busy="busy" @click="emit('print', r.id)">Print</Button>
              <Button v-if="allowed('sales.write')" kind="small" :to="`/paper/new/credit_note?against=${r.id}`">Return</Button>
            </span>
          </template>
          <template #empty>
            <Empty title="No sales that day" />
          </template>
        </Table>
      </template>
    </div>
  </Modal>
</template>
