<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import Attachments from '@/components/lists/Attachments.vue'
import PrintDoc from '@/components/print/PrintDoc.vue'
import { Ask, Button, Page, Panel, Status, Table } from '@/components/ui'
import { money, qtyText, rupees, toast, useAction, useApp, useCompanyApi, useDate } from '@/lib'
import { DOCS, refLabel, stateOf } from '@/lib/papers.js'
import { TAX_CODES } from '@/shared/calc.js'

const { paper } = defineProps(['paper', 'files'])
const { allowed, company } = useApp()
const call = useCompanyApi()
const d = useDate()
const ask = ref(null)
const slip = ref(null) // set while the small receipt is printed instead of the full page
const [go, busy] = useAction()
const D = computed(() => DOCS[paper.type])
const write = computed(() => allowed(D.value.side + '.write'))
const live = computed(() => paper.status === 'approved')
const post = (path, body = {}) => call(`/documents/${paper.id}${path}`, { method: 'POST', body })
const canPay = computed(() => live.value && ['invoice', 'bill', 'expense'].includes(paper.type) && paper.due > 0 && allowed('accounting.write'))
const print = receipt =>
  go(async () => {
    slip.value = receipt ? await call(`/pos/receipt/${paper.id}`) : null
    await post('/printed')
    setTimeout(() => window.print(), 400)
  })
const columns = [
  { key: 'description', label: 'Item' },
  { key: 'qty', label: 'Quantity', type: 'qty' },
  { key: 'rate', label: 'Rate', type: 'money' },
  { key: 'disc_bp', label: 'Less', type: 'num' },
  { key: 'tax', label: 'VAT' },
  { key: 'net', label: 'Before VAT', type: 'money' },
  ...(paper.costs.length ? [{ key: 'extra', label: 'Additional cost', type: 'money' }, { key: 'each', label: 'Cost each', type: 'money', value: l => Math.round(((l.net + l.extra) * 1000) / l.qty) }] : [])
]
const owed = computed(() => paper.costs.filter(x => !x.account_id).reduce((s, x) => s + x.amount, 0))
const columns2 = [
  { key: 'name', label: 'Account' },
  { key: 'number', label: 'Entry' },
  { key: 'debit', label: 'Debit', type: 'money' },
  { key: 'credit', label: 'Credit', type: 'money' }
]
const remove = async () => {
  await call(`/documents/${paper.id}`, { method: 'DELETE' })
  toast('Draft deleted')
}
const cancel = async reason => {
  await post('/void', { reason })
  ask.value = null
  toast('Cancelled')
}
</script>

<template>
  <Page :title="paper.number || `${D.one} draft`">
    <template #sub>{{ D.one }} <Status :of="stateOf(paper)" /></template>
    <template #actions>
      <template v-if="paper.status === 'draft' && write">
        <Button icon="bin" @click="ask = 'delete'">Delete draft</Button>
        <Button icon="edit" :to="`/paper/${paper.id}/edit`">Edit</Button>
      </template>
      <Button
        v-if="paper.status === 'draft' && allowed('approve')"
        kind="primary"
        icon="check"
        :busy="busy"
        @click="go(() => post('/approve'), 'Approved')"
      >Approve</Button>
      <Button v-if="paper.status !== 'draft' && paper.status !== 'void' && allowed('approve') && paper.status !== 'converted'" @click="ask = 'void'">Cancel {{ D.one.toLowerCase() }}</Button>
      <Button v-if="live && D.note && allowed(D.side + '.write')" :to="`/paper/new/${D.note}?against=${paper.id}`">{{ DOCS[D.note].one }}</Button>
      <template v-if="live && write">
        <Button v-for="n in D.next" :key="n" :to="`/paper/new/${n}?from=${paper.id}`">Make {{ DOCS[n].one.toLowerCase() }}</Button>
      </template>
      <Button v-if="paper.type === 'invoice' && live" icon="print" :busy="busy" @click="print(true)">Receipt</Button>
      <Button icon="print" :busy="busy" @click="print(false)">Print or PDF</Button>
      <Button v-if="canPay" kind="primary" :to="`/money/${D.side === 'sales' ? 'receipt' : 'payment'}/new?contact=${paper.contact_id}&doc=${paper.id}`">{{ D.side === 'sales' ? 'Receive money' : 'Pay supplier' }}</Button>
    </template>
    <p v-if="paper.void_reason" class="note bad">Cancelled: {{ paper.void_reason }}</p>
    <div class="cols wide-left">
      <div class="stack">
        <Panel>
          <dl class="facts">
            <div>
              <dt>{{ D.side === 'sales' ? 'Customer' : 'Supplier' }}</dt>
              <dd><Link v-if="paper.contact" :href="`/contact/${paper.contact_id}`">{{ paper.contact.name }}</Link></dd>
            </div>
            <div><dt>Date</dt><dd>{{ d(paper.date, true) }}</dd></div>
            <div v-if="paper.due_date && D.posts"><dt>Due</dt><dd>{{ d(paper.due_date, true) }}</dd></div>
            <div v-if="paper.reference"><dt>{{ refLabel(paper.type) }}</dt><dd>{{ paper.reference }}</dd></div>
            <div v-if="paper.ref">
              <dt>Against</dt>
              <dd><Link :href="`/paper/${paper.ref.id}`">{{ paper.ref.number }}</Link></dd>
            </div>
            <div v-if="paper.reason"><dt>Reason</dt><dd>{{ paper.reason }}</dd></div>
            <div v-if="paper.is_import || paper.is_export"><dt>{{ paper.is_import ? 'Import from' : 'Export to' }}</dt><dd>{{ paper.trade_country || 'Country not given' }}</dd></div>
            <div v-if="paper.customs_no"><dt>Customs document no.</dt><dd>{{ paper.customs_no }}</dd></div>
            <div v-if="paper.customs_date"><dt>Customs document date</dt><dd>{{ d(paper.customs_date, true) }}</dd></div>
          </dl>
          <Table :rows="paper.lines" :columns="columns">
            <template #description="{ row: l }">{{ l.product_name || l.account_name }}<small v-if="l.description !== (l.product_name || l.account_name)" class="block">{{ l.description }}</small></template>
            <template #qty="{ row: l }">{{ `${qtyText(l.qty)} ${l.unit || ''}` }}</template>
            <template #disc_bp="{ row: l }">{{ l.disc_bp ? l.disc_bp / 100 + '%' : '–' }}</template>
            <template #each="{ row: l }">{{ money(Math.round(((l.net + l.extra) * 1000) / l.qty)) }}</template>
            <template #tax="{ row: l }">{{ TAX_CODES[l.tax].label }}</template>
          </Table>
          <dl class="sum-list">
            <template v-if="paper.discount > 0">
              <dt>Discount</dt>
              <dd>{{ money(paper.discount) }}</dd>
            </template>
            <dt>Before VAT</dt>
            <dd>{{ money(paper.net) }}</dd>
            <dt>VAT</dt>
            <dd>{{ money(paper.vat) }}</dd>
            <dt class="grand">Total</dt>
            <dd class="grand">{{ rupees(paper.total) }}</dd>
            <template v-if="paper.tds > 0">
              <dt>TDS deducted</dt>
              <dd>{{ money(paper.tds) }}</dd>
            </template>
            <template v-if="owed > 0">
              <dt>Additional cost from supplier</dt>
              <dd>{{ money(owed) }}</dd>
            </template>
            <template v-if="canPay || paper.payments.length">
              <dt>Left to pay</dt>
              <dd>{{ money(paper.due) || '0.00' }}</dd>
            </template>
          </dl>
          <template v-if="paper.costs.length">
            <h3>Additional cost</h3>
            <Table
              :rows="paper.costs"
              :columns="[{ key: 'name', label: 'Cost' }, { key: 'account_name', label: 'Charged by or paid from' }, { key: 'amount', label: 'Amount', type: 'money' }]"
              :totals="{ amount: paper.costs.reduce((s, x) => s + x.amount, 0) }"
            >
              <template #account_name="{ row: x }">{{ x.account_name || paper.contact?.name }}</template>
            </Table>
          </template>
          <p v-if="paper.notes" class="note">{{ paper.notes }}</p>
        </Panel>
        <Panel v-if="paper.journal.length > 0" title="In the ledger">
          <Table
            :rows="paper.journal"
            :columns="columns2"
            :totals="{ debit: paper.journal.reduce((s, l) => s + l.debit, 0), credit: paper.journal.reduce((s, l) => s + l.credit, 0) }"
          >
            <template #name="{ row: l }">{{ `${l.code} ${l.name}` }}</template>
          </Table>
        </Panel>
      </div>
      <div class="stack">
        <Panel v-if="paper.payments.length > 0 || paper.notes_against.length > 0" title="Payments and returns">
          <ul class="rows">
            <li v-for="x in paper.payments" :key="'p' + x.id">
              <Link :href="`/payment/${x.id}`">{{ x.number }}<small>{{ d(x.date) }}</small></Link>
              <b>{{ money(x.amount) }}</b>
            </li>
            <li v-for="x in paper.notes_against" :key="'n' + x.id">
              <Link :href="`/paper/${x.id}`">{{ x.number }}<small>{{ x.status === 'void' ? 'Cancelled' : d(x.date) }}</small></Link>
              <b>{{ money(x.payable) }}</b>
            </li>
          </ul>
        </Panel>
        <Panel title="History">
          <ul class="rows">
            <li><span>Made by</span><b>{{ paper.created_by_name }}</b></li>
            <li v-if="paper.approved_by_name"><span>Approved by</span><b>{{ paper.approved_by_name }}</b></li>
            <li><span>Printed</span><b>{{ paper.print_count }} {{ paper.print_count === 1 ? 'time' : 'times' }}</b></li>
          </ul>
        </Panel>
        <Attachments v-if="allowed('books.read')" :document-id="paper.id" :files="files" />
      </div>
    </div>
    <Ask
      v-if="ask === 'delete'"
      title="Delete this draft?"
      text="It has no number and is not in the ledger, so nothing else changes."
      danger
      action="Delete draft"
      :yes="remove"
      @close="ask = null"
    />
    <Ask
      v-if="ask === 'void'"
      :title="`Cancel ${paper.number}?`"
      :text="D.posts ? 'The number stays used, and an opposite entry is written so the ledger returns to where it was. This cannot be undone.' : 'It stays in the list, marked as cancelled.'"
      reason
      danger
      :action="`Cancel ${D.one.toLowerCase()}`"
      :yes="cancel"
      @close="ask = null"
    />
  </Page>
  <PrintDoc :p="paper" :r="slip" :small="!!slip" :company="company" />
</template>
