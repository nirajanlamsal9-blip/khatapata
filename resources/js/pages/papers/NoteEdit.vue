<script setup>
import { computed, ref } from 'vue'
import { Button, Check, DateInput, Field, Loading, Page, Panel, Picker, QtyInput, Table } from '@/components/ui'
import { nav, rupees, todayAd, useAction, useApp, useCompanyApi, useDate, useLoad } from '@/lib'
import { DOCS } from '@/lib/papers.js'

const { type, source, editing, bills } = defineProps(['type', 'source', 'editing', 'bills'])
// source is the draft being changed, or the bill the goods come back from
const old = editing ? source : null, start = editing ? null : source
const D = computed(() => DOCS[type])
const sales = computed(() => D.value.side === 'sales')
const { allowed } = useApp()
const call = useCompanyApi()
const [go, busy] = useAction()
const d = useDate()
const original = ref(old?.ref_doc_id ?? start?.id ?? null)
const { data: bill } = useLoad(() => `/documents/${original.value}`, () => !original.value)
const f = ref({ date: old?.date || todayAd(), reason: old?.reason || '', restock: old ? !!old.restock : true, notes: old?.notes || '' })
const q = ref(Object.fromEntries((old?.lines ?? []).map(l => [l.ref_line_id, l.qty])))
const put = x => (f.value = { ...f.value, ...x })
const lines = computed(() => (bill.value && bill.value.id === original.value ? bill.value.lines : []))
const options = computed(() => {
  const list = bills.map(b => ({ id: b.id, label: `${b.number}${b.reference ? ` (${b.reference})` : ''}`, sub: `${b.contact}, ${d(b.date)}, ${rupees(b.total)}` }))
  return start && !list.some(o => o.id === start.id) ? [{ id: start.id, label: start.number, sub: start.contact?.name }, ...list] : list
})
const est = computed(() => lines.value.reduce((s, l) => s + ((q.value[l.id] || 0) / l.qty) * (l.net + l.vat), 0))
const save = approve =>
  go(
    async () => {
      const body = {
        ...f.value,
        ref_doc_id: original.value,
        approve,
        lines: Object.entries(q.value)
          .filter(([, v]) => v > 0)
          .map(([k, v]) => ({ ref_line_id: +k, qty: v }))
      }
      await call(old ? `/documents/${old.id}` : `/documents/${type}`, { method: old ? 'PUT' : 'POST', body })
    },
    approve ? 'Approved' : 'Saved for approval'
  )
const canApprove = computed(() => allowed('approve'))
const columns = [
  { key: 'description', label: 'Item' },
  { key: 'qty', label: 'Billed', type: 'qty' },
  { key: 'returned', label: 'Already returned', type: 'qty' },
  { key: 'net', label: 'Amount before VAT', type: 'money' },
  { key: 'x', label: 'Return now', type: 'num' }
]
</script>

<template>
  <Page
    :title="old ? `Edit ${D.one.toLowerCase()} draft` : `New ${D.one.toLowerCase()}`"
    :sub="sales ? 'Goods a customer sent back, or money you gave back on an invoice' : 'Goods you sent back to a supplier, or a price they reduced'"
  >
    <form class="stack" @submit.prevent="save(canApprove)">
      <Panel>
        <div class="grid">
          <div class="field w2">
            <span>{{ sales ? 'Original invoice' : 'Original bill' }}</span>
            <Picker :model-value="original" label="Original" :options="options" :disabled="!!old" @update:model-value="original = $event; q = {}" />
          </div>
          <div class="field"><span>Date</span><DateInput v-model="f.date" label="Date" /></div>
          <Field label="Reason" class="w2"><input v-model="f.reason" required maxlength="300" /></Field>
        </div>
        <Check v-model="f.restock" :label="sales ? 'Goods are back in stock' : 'Goods left our stock'" hint="Turn this off for damaged goods or a price reduction." />
      </Panel>
      <template v-if="original">
        <Loading v-if="!lines.length" />
        <Panel v-else title="What is being returned">
          <Table :rows="lines" :columns="columns">
            <template #x="{ row: l }">
              <QtyInput
                :model-value="q[l.id] || 0"
                :aria-label="`Return quantity of ${l.description}`"
                :disabled="l.returned >= l.qty"
                @update:model-value="q = { ...q, [l.id]: $event }"
              />
            </template>
          </Table>
          <p class="note r">About {{ rupees(Math.round(est)) }} with VAT</p>
        </Panel>
      </template>
      <div class="save-bar">
        <Button @click="nav(-1)">Discard</Button>
        <Button v-if="canApprove" :busy="busy" @click="save(false)">Save as draft</Button>
        <Button type="submit" kind="primary" :busy="busy" :disabled="!est">{{ canApprove ? 'Approve' : 'Send for approval' }}</Button>
      </div>
    </form>
  </Page>
</template>
