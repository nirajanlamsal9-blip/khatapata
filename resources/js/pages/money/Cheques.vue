<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import ChequeSide from '@/components/money/ChequeSide.vue'
import ExportButton from '@/components/reports/ExportButton.vue'
import { Ask, Button, Empty, Field, Page, Pager, Panel, Picker, STATUS, Status, Table, Tabs } from '@/components/ui'
import { qs, rupees, toast, todayAd, useAction, useApp, useCompanyApi, useFilters } from '@/lib'
import { chequePeriods, method } from '@/lib/money.js'

const { list } = defineProps(['contacts', 'list'])
const { f } = useFilters({ tab: 'home', period: 'all', from: null, to: null, contact_id: null, status: '', offset: 0 }, ['list'])
const put = x => (f.value = { ...f.value, offset: 0, ...x })
const ask = ref(null)
const [go, busy] = useAction()
const call = useCompanyApi()
const { allowed } = useApp()
const write = computed(() => allowed('accounting.write'))
const periods = chequePeriods()
const path = computed(
  () =>
    '/cheques' +
    qs({
      from: f.value.from,
      to: f.value.to,
      contact_id: f.value.contact_id,
      status: f.value.status,
      offset: f.value.offset,
      type: { in: 'receipt', out: 'payment' }[f.value.tab]
    })
)
const mark = (r, status) => call(`/payments/${r.id}/cheque`, { method: 'POST', body: { status } })
const today = todayAd()
const stateOf = r => (r.status === 'void' && r.cheque_status !== 'bounced' ? 'void' : r.cheque_status === 'pending' && r.cheque_date > today ? 'postdated' : r.cheque_status)
const cols = computed(() => [
  { key: 'cheque_date', label: 'Cheque date', type: 'date' },
  { key: 'cheque_no', label: 'Cheque no.' },
  ...(f.value.tab === 'home' ? [{ key: 'type', label: 'Type', text: r => (r.type === 'receipt' ? 'Received' : 'Issued') }] : []),
  { key: 'contact', label: 'Customer or supplier' },
  { key: 'cheque_bank', label: 'Bank' },
  { key: 'account', label: 'Our account' },
  { key: 'amount', label: 'Amount', type: 'money' },
  { key: 'cheque_status', label: 'Status', text: r => STATUS[stateOf(r)][0] },
  { key: 'x', label: '' }
])
function pickPeriod(key) {
  const [period, , from, to] = periods.find(x => x[0] === key)
  put({ period, from, to })
}
const confirmed = async () => {
  await mark(ask.value, 'bounced')
  ask.value = null
  toast('Cheque marked as bounced')
}
</script>

<template>
  <Page title="Cheque register">
    <template #actions>
      <ExportButton name="Cheque register" :columns="cols.filter(x => x.key !== 'x')" :rows="list.rows" :path="path" :total="list.total" />
      <template v-if="write">
        <Button icon="plus" to="/money/receipt/new?method=cheque">Cheque received</Button>
        <Button kind="primary" icon="plus" to="/money/payment/new?method=cheque">Cheque issued</Button>
      </template>
    </template>
    <template #tabs>
      <Tabs :model-value="f.tab" :items="[['home', 'Dashboard'], ['in', 'Cheques received'], ['out', 'Cheques issued']]" @update:model-value="put({ tab: $event })" />
    </template>
    <Panel>
      <div class="grid">
        <Field label="Cheque date">
          <select :value="f.period" @change="pickPeriod($event.target.value)"><option v-for="p in periods" :key="p[0]" :value="p[0]">{{ p[1] }}</option></select>
        </Field>
        <div class="field">
          <span>Customer or supplier</span>
          <Picker
            :model-value="f.contact_id"
            label="Customer or supplier"
            clearable
            placeholder="All"
            :options="contacts.rows.map(x => ({ id: x.id, label: x.name, sub: x.pan }))"
            @update:model-value="put({ contact_id: $event })"
          />
        </div>
        <Field label="Status">
          <select :value="f.status" @change="put({ status: $event.target.value })">
            <option value="">All</option>
            <option value="pending">Pending</option>
            <option value="cleared">Cleared</option>
            <option value="bounced">Bounced</option>
          </select>
        </Field>
      </div>
    </Panel>
    <div v-if="f.tab === 'home'" class="cols">
      <ChequeSide title="cheques received" :sum="list.received" type="receipt" @open="put({ tab: 'in' })" />
      <ChequeSide title="cheques issued" :sum="list.issued" type="payment" @open="put({ tab: 'out' })" />
    </div>
    <Panel title="Cheque list">
      <Table :rows="list.rows" :columns="cols">
        <template #cheque_no="{ row: r }">
          <Link :href="`/payment/${r.id}`">{{ r.cheque_no }}</Link>
        </template>
        <template #cheque_status="{ row: r }">
          <Status :of="stateOf(r)" />
        </template>
        <template #x="{ row: r }">
          <span v-if="r.cheque_status === 'pending' && r.status === 'approved' && write" class="inline">
            <Button kind="small" :busy="busy" @click="go(() => mark(r, 'cleared'), 'Cheque cleared')">Cleared</Button>
            <Button kind="small" @click="ask = r">Bounced</Button>
          </span>
        </template>
        <template #empty>
          <Empty title="No cheques here">Cheques appear when you receive or pay by cheque.</Empty>
        </template>
      </Table>
      <Pager v-model:offset="f.offset" :total="list.total" :limit="50" />
    </Panel>
    <Ask
      v-if="ask"
      :title="`Cheque ${ask.cheque_no} bounced?`"
      :text="`${rupees(ask.amount)} goes back to being owed ${ask.type === 'receipt' ? 'by' : 'to'} ${ask.contact}, and the bills it paid become unpaid.`"
      danger
      action="Mark as bounced"
      :yes="confirmed"
      @close="ask = null"
    />
  </Page>
</template>
