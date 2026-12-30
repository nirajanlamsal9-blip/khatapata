<script setup>
import { computed, ref, watch } from 'vue'
import MatchTable from '@/components/money/MatchTable.vue'
import { Button, DateInput, Field, MoneyInput, Page, Panel, Picker } from '@/components/ui'
import { nav, rupees, todayAd, useAction, useCompanyApi } from '@/lib'
import { PAY, spread, toAlloc, useOpenDocs } from '@/lib/money.js'
import { BANK_OPTIONS } from '@/shared/banks.js'
import { METHODS } from '@/lib/papers.js'

const { type, accounts } = defineProps(['type', 'contacts', 'accounts'])
const D = computed(() => PAY[type])
const asked = new URLSearchParams(location.search)
const call = useCompanyApi()
const [go, busy] = useAction()
const cash = computed(() => accounts.rows.filter(a => ['cash', 'bank'].includes(a.subtype)))
const wanted = Number(asked.get('doc')) || null
const f = ref({
  contact_id: Number(asked.get('contact')) || null,
  account_id: null,
  date: todayAd(),
  amount: 0,
  tds: 0,
  method: asked.get('method') === 'cheque' ? 'cheque' : 'cash',
  cheque_no: '',
  cheque_bank: null,
  cheque_date: null,
  notes: ''
})
const put = x => (f.value = { ...f.value, ...x })
const docs = useOpenDocs(D.value.docs, () => f.value.contact_id)
const match = ref({})
const touched = ref(false)
const total = computed(() => f.value.amount + f.value.tds)
const used = computed(() => Object.values(match.value).reduce((a, b) => a + b, 0))
const account_id = computed(() => f.value.account_id ?? cash.value[0]?.id)
const save = () =>
  go(
    async () => {
      if (!f.value.contact_id) throw new Error(`Pick a ${D.value.kind}`)
      if (!f.value.amount) throw new Error('Enter the amount')
      await call('/payments', {
        method: 'POST',
        body: {
          type,
          ...f.value,
          account_id: account_id.value,
          cheque_no: f.value.cheque_no || null,
          cheque_bank: f.value.cheque_bank || null,
          allocations: toAlloc(match.value)
        }
      })
    },
    type === 'receipt' ? 'Payment received' : 'Payment recorded'
  )
function pickContact(contact_id) {
  put({ contact_id })
  match.value = {}
  touched.value = false
}

// Opened from a bill: that bill is filled in and matched. Otherwise the money goes to the oldest bills first.
watch(docs, list => {
  const bill = list.find(x => x.id === wanted)
  if (!bill || f.value.amount) return
  put({ amount: bill.due })
  match.value = { [bill.id]: bill.due }
  touched.value = true
}, { immediate: true })
watch([docs, total, touched], () => {
  if (!touched.value) match.value = spread(docs.value, total.value)
}, { immediate: true })
</script>

<template>
  <Page :title="type === 'receipt' ? 'Receive money' : 'Pay supplier'">
    <form class="stack" @submit.prevent="save()">
      <Panel>
        <div class="grid">
          <div class="field w2">
            <span>{{ D.who }}</span>
            <Picker
              :model-value="f.contact_id"
              :label="D.who"
              :options="contacts.rows.map(c => ({ id: c.id, label: c.name, sub: type === 'receipt' ? `Receivable ${rupees(c.receivable || 0)}` : `Payable ${rupees(c.payable || 0)}` }))"
              @update:model-value="pickContact"
            />
          </div>
          <div class="field"><span>Date</span><DateInput v-model="f.date" label="Date" /></div>
          <Field label="Amount"><MoneyInput v-model="f.amount" /></Field>
          <Field :label="type === 'receipt' ? 'Into' : 'From'">
            <select :value="account_id ?? ''" @change="put({ account_id: +$event.target.value })">
              <option v-for="a in cash" :key="a.id" :value="a.id">{{ a.name }}</option>
            </select>
          </Field>
          <Field label="How">
            <select v-model="f.method"><option v-for="[k, v] in METHODS" :key="k" :value="k">{{ v }}</option></select>
          </Field>
          <template v-if="f.method === 'cheque'">
            <Field label="Cheque no."><input v-model="f.cheque_no" required maxlength="40" /></Field>
            <div class="field"><span>Cheque date</span><DateInput v-model="f.cheque_date" label="Cheque date" clearable /></div>
            <div v-if="type === 'receipt'" class="field">
              <span>Cheque of bank</span>
              <Picker v-model="f.cheque_bank" label="Cheque of bank" clearable :options="BANK_OPTIONS" />
            </div>
          </template>
          <Field
            :label="type === 'receipt' ? 'TDS they deducted' : 'TDS you deduct now'"
            :hint="type === 'payment' ? 'Leave empty if the bill already has TDS.' : undefined"
          >
            <MoneyInput v-model="f.tds" />
          </Field>
          <Field label="Notes" class="w2"><input v-model="f.notes" maxlength="1000" /></Field>
        </div>
      </Panel>
      <Panel v-if="f.contact_id" title="Match to bills">
        <template #action>
          <Button kind="quiet" @click="match = spread(docs, total); touched = false">Oldest first</Button>
        </template>
        <MatchTable :model-value="match" :docs="docs" @update:model-value="touched = true; match = $event" />
        <p class="note" :class="{ bad: used > total }">{{ used > total ? `${rupees(used - total)} too much is matched` : `Matched ${rupees(used)}, leaving ${rupees(total - used)} as an advance` }}</p>
      </Panel>
      <div class="save-bar">
        <Button @click="nav(-1)">Discard</Button>
        <Button type="submit" kind="primary" :busy="busy" :disabled="used > total">{{ type === 'receipt' ? 'Record receipt' : 'Record payment' }}</Button>
      </div>
    </form>
  </Page>
</template>
