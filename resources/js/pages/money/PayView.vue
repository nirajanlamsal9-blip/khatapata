<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import MatchTable from '@/components/money/MatchTable.vue'
import { Ask, Button, Page, Panel, Status, Table } from '@/components/ui'
import { rupees, toast, useAction, useApp, useCompanyApi, useDate } from '@/lib'
import { PAY, method, toAlloc, useOpenDocs } from '@/lib/money.js'
import { DOCS } from '@/lib/papers.js'

const { payment } = defineProps(['payment'])
const call = useCompanyApi()
const { allowed } = useApp()
const d = useDate()
const ask = ref(false)
const match = ref(null)
const [go, busy] = useAction()
const D = computed(() => PAY[payment.type])
const open = useOpenDocs(D.value.docs, () => (match.value ? payment.contact_id : null))
const total = computed(() => payment.amount + payment.tds)
const used = computed(() => payment.allocations.reduce((s, a) => s + a.amount, 0))
const docs = computed(() =>
  match.value
    ? [
        ...payment.allocations.map(a => ({
          id: a.document_id,
          number: a.number,
          date: a.date,
          payable: a.payable,
          due: a.amount + (open.value.find(o => o.id === a.document_id)?.due ?? 0)
        })),
        ...open.value.filter(o => !payment.allocations.some(a => a.document_id === o.id))
      ]
    : []
)
const sum = computed(() => (match.value ? Object.values(match.value).reduce((a, b) => a + b, 0) : 0))
const columns = [
  { key: 'number', label: 'Bill' },
  { key: 'type', label: 'Type' },
  { key: 'date', label: 'Date', type: 'date' },
  { key: 'amount', label: 'Matched', type: 'money' }
]
async function saveMatching() {
  await call(`/payments/${payment.id}/allocations`, { method: 'PUT', body: { allocations: toAlloc(match.value) } })
  match.value = null
}
const confirmed = async reason => {
  await call(`/payments/${payment.id}/void`, { method: 'POST', body: { reason } })
  ask.value = false
  toast('Payment cancelled')
}
</script>

<template>
  <Page :title="payment.number">
    <template #sub>{{ D.one }} <Status :of="payment.status === 'void' ? 'void' : payment.cheque_status || 'approved'" /></template>
    <template v-if="payment.status === 'approved'" #actions>
      <Button v-if="allowed('approve')" @click="ask = true">Cancel payment</Button>
      <Button v-if="allowed('accounting.write') && !match" kind="primary" @click="match = Object.fromEntries(payment.allocations.map(a => [a.document_id, a.amount]))">{{ used ? 'Change matching' : 'Match to bills' }}</Button>
    </template>
    <p v-if="payment.void_reason" class="note bad">Cancelled: {{ payment.void_reason }}</p>
    <Panel>
      <dl class="facts">
        <div>
          <dt>{{ D.who }}</dt>
          <dd><Link :href="`/contact/${payment.contact_id}`">{{ payment.contact.name }}</Link></dd>
        </div>
        <div><dt>Date</dt><dd>{{ d(payment.date, true) }}</dd></div>
        <div><dt>Amount</dt><dd>{{ rupees(payment.amount) }}</dd></div>
        <div v-if="payment.tds > 0"><dt>TDS</dt><dd>{{ rupees(payment.tds) }}</dd></div>
        <div><dt>{{ payment.type === 'receipt' ? 'Into' : 'From' }}</dt><dd>{{ payment.account }}</dd></div>
        <div>
          <dt>How</dt>
          <dd>{{ method(payment.method) }}<template v-if="payment.cheque_no">{{ ` ${payment.cheque_no}, dated ${d(payment.cheque_date)}` }}</template><template v-if="payment.cheque_bank">{{ `, ${payment.cheque_bank}` }}</template></dd>
        </div>
        <div v-if="payment.notes"><dt>Notes</dt><dd>{{ payment.notes }}</dd></div>
      </dl>
    </Panel>
    <Panel v-if="match" title="Match to bills">
      <MatchTable v-model="match" :docs="docs" />
      <p class="note" :class="{ bad: sum > total }">Matched {{ rupees(sum) }} of {{ rupees(total) }}</p>
      <div class="save-bar">
        <Button @click="match = null">Discard</Button>
        <Button
          kind="primary"
          :busy="busy"
          :disabled="sum > total"
          @click="go(saveMatching, 'Matching saved')"
        >Save matching</Button>
      </div>
    </Panel>
    <Panel v-else-if="payment.status === 'approved'" title="Matched to">
      <Table :rows="payment.allocations.map(a => ({ ...a, id: a.document_id }))" :link="a => `/paper/${a.document_id}`" :columns="columns">
        <template #type="{ row: a }">{{ DOCS[a.type].one }}</template>
        <template #empty>
          <p class="quiet">Not matched to any bill. It counts as an advance.</p>
        </template>
      </Table>
      <p v-if="used > 0 && used < total" class="note">{{ rupees(total - used) }} is not matched yet.</p>
    </Panel>
    <Ask
      v-if="ask"
      :title="`Cancel ${payment.number}?`"
      text="An opposite entry is written, and the bills it paid become unpaid again."
      reason
      danger
      action="Cancel payment"
      :yes="confirmed"
      @close="ask = false"
    />
  </Page>
</template>
