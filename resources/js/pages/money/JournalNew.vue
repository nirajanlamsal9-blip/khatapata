<script setup>
import { computed, ref } from 'vue'
import QuickAdd from '@/components/lists/QuickAdd.vue'
import { Button, DateInput, Field, IconButton, MoneyInput, Page, Panel, Picker } from '@/components/ui'
import { money, nav, rupees, todayAd, useAction, useApp, useCompanyApi } from '@/lib'
import { KIND, jl } from '@/lib/money.js'

const { kind, accounts, contacts } = defineProps(['kind', 'accounts', 'contacts'])
const K = computed(() => KIND[kind])
const { allowed } = useApp()
const mayAdd = computed(() => allowed('accounting.write'))
const call = useCompanyApi()
const [go, busy] = useAction()
const f = ref({ date: todayAd(), narration: '', from: null, to: null, amount: 0 })
const put = x => (f.value = { ...f.value, ...x })
const lines = ref([jl(), jl()])
const set = (k, x) => (lines.value = lines.value.map(y => (y.k === k ? { ...y, ...x } : y)))
const opt = l => l.map(a => ({ id: a.id, label: a.name, sub: a.code }))
const cash = computed(() => opt(accounts.rows.filter(a => ['cash', 'bank'].includes(a.subtype))))
const other = computed(() => opt(accounts.rows.filter(a => a.system_key !== 'inventory' && (kind === 'journal' || !['cash', 'bank'].includes(a.subtype)))))
const who = computed(() => contacts.rows.map(c => ({ id: c.id, label: c.name, sub: c.pan })))
const needs = id => ['ar', 'ap'].includes(accounts.rows.find(a => a.id === id)?.system_key)
const quick = computed(() => kind.startsWith('quick'))
const out = computed(() => kind === 'quick_payment')
const d = computed(() => lines.value.reduce((s, l) => s + l.debit, 0))
const c = computed(() => lines.value.reduce((s, l) => s + l.credit, 0))
const side = computed(() => (out.value ? 'debit' : 'credit'))
const sum = computed(() => (out.value ? d.value : c.value))
// a new account, made without leaving this page
const adding = ref(null)
const isCash = a => ['cash', 'bank'].includes(a.subtype)
const addAccount = (line, name = '') =>
  (adding.value = {
    name: 'accounts',
    init: { name, ...(kind === 'quick_receipt' ? { type: 'income', subtype: 'income' } : {}) },
    done: (id, a) => {
      if (kind !== 'journal' && isCash(a)) return put({ from: id })
      const k = line?.k ?? lines.value.find(l => !l.account_id)?.k
      if (k) set(k, { account_id: id })
      else lines.value.push({ ...jl(), account_id: id })
    }
  })
const addCash = (field, name) => (adding.value = { name: 'accounts', init: { name, type: 'asset', subtype: 'bank' }, done: (id, a) => isCash(a) && put({ [field]: id }) })
const save = () =>
  go(async () => {
    let L
    if (kind === 'transfer') {
      if (!f.value.from || !f.value.to) throw new Error('Pick both accounts')
      L = [
        { account_id: f.value.to, debit: f.value.amount },
        { account_id: f.value.from, credit: f.value.amount }
      ]
    } else {
      L = lines.value.filter(l => l.account_id || l.debit || l.credit)
      if (L.some(l => !l.account_id)) throw new Error('Pick an account on every line')
      if (quick.value) {
        if (!f.value.from) throw new Error('Pick the bank or cash account')
        L = [...L, { account_id: f.value.from, [out.value ? 'credit' : 'debit']: sum.value }]
      }
    }
    await call('/journals', {
      method: 'POST',
      body: { kind, date: f.value.date, narration: f.value.narration, lines: L.map(({ k, ...l }) => ({ ...l, note: l.note || null })) }
    })
  }, `${K.value[0]} saved`)
</script>

<template>
  <Page
    :title="`New ${K[0].toLowerCase()}`"
    :sub="{ quick_payment: 'Money out for something without a supplier bill: salary, tea, loan instalment', quick_receipt: 'Money in that is not from an invoice: interest, capital, a loan', transfer: 'Move money between your own cash and bank accounts' }[kind]"
  >
    <form class="stack" @submit.prevent="save()">
      <Panel>
        <div class="grid">
          <div class="field"><span>Date</span><DateInput v-model="f.date" label="Date" /></div>
          <div v-if="quick || kind === 'transfer'" class="field">
            <span>{{ kind === 'quick_receipt' ? 'Into' : 'From' }}</span>
            <Picker v-model="f.from" label="Account" :options="cash" :new-label="mayAdd ? 'Add an account' : undefined" @new="addCash('from', $event)" />
          </div>
          <template v-if="kind === 'transfer'">
            <div class="field"><span>To</span><Picker v-model="f.to" label="To account" :options="cash.filter(a => a.id !== f.from)" :new-label="mayAdd ? 'Add an account' : undefined" @new="addCash('to', $event)" /></div>
            <Field label="Amount"><MoneyInput v-model="f.amount" /></Field>
          </template>
          <Field label="Description" class="w2"><input v-model="f.narration" required maxlength="500" /></Field>
        </div>
      </Panel>
      <Panel v-if="kind !== 'transfer'" :title="quick ? out ? 'What it was for' : 'Where it came from' : 'Debit and credit'">
        <template v-if="mayAdd" #action><Button icon="plus" kind="small" @click="addAccount()">Add account</Button></template>
        <div class="lines jv" :class="{ 'quick-jv': quick }">
          <div class="line head">
            <span>Account</span>
            <span>Party</span>
            <span v-if="quick" class="r">Amount</span>
            <template v-else>
              <span class="r">Debit</span>
              <span class="r">Credit</span>
            </template>
            <span />
          </div>
          <div v-for="(l, i) in lines" :key="l.k" class="line">
            <Picker v-model="l.account_id" :label="`Line ${i + 1} account`" :options="other" :new-label="mayAdd ? 'Add an account' : undefined" @new="addAccount(l, $event)" />
            <Picker v-model="l.contact_id" :label="`Line ${i + 1} party`" clearable :options="who" :placeholder="needs(l.account_id) ? 'Pick the party' : 'Optional'" />
            <MoneyInput v-if="quick" :model-value="l[side]" :aria-label="`Line ${i + 1} amount`" @update:model-value="set(l.k, { [side]: $event })" />
            <template v-else>
              <MoneyInput
                :model-value="l.debit"
                :aria-label="`Line ${i + 1} debit`"
                @update:model-value="set(l.k, { debit: $event, credit: $event ? 0 : l.credit })"
              />
              <MoneyInput :model-value="l.credit" :aria-label="`Line ${i + 1} credit`" @update:model-value="set(l.k, { credit: $event, debit: $event ? 0 : l.debit })" />
            </template>
            <IconButton name="x" :label="`Remove line ${i + 1}`" @click="lines = lines.length > (quick ? 1 : 2) ? lines.filter(y => y.k !== l.k) : lines" />
          </div>
          <div class="line total">
            <Button icon="plus" kind="quiet" @click="lines = [...lines, { ...jl(), ...(quick ? {} : d > c ? { credit: d - c } : { debit: c - d }) }]">Add a line</Button>
            <span />
            <b v-if="quick" class="r">{{ money(sum) }}</b>
            <template v-else>
              <b class="r">{{ money(d) }}</b>
              <b class="r">{{ money(c) }}</b>
            </template>
            <span />
          </div>
        </div>
        <p v-if="!quick" class="note" :class="{ ok: d === c && d }">{{ d === c ? d ? 'Both sides agree' : 'Enter the amounts' : `${rupees(Math.abs(d - c))} more on the ${d > c ? 'debit' : 'credit'} side` }}</p>
      </Panel>
      <div class="save-bar">
        <Button @click="nav(-1)">Discard</Button>
        <Button type="submit" kind="primary" :busy="busy" :disabled="kind === 'journal' ? !d || d !== c : kind === 'transfer' ? !f.amount : !sum">Save {{ K[0].toLowerCase() }}</Button>
      </div>
    </form>
    <QuickAdd v-if="adding" v-bind="adding" @close="adding = null" />
  </Page>
</template>
