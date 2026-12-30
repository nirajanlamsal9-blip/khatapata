<script setup>
import { computed, reactive, ref, watch } from 'vue'
import DrCr from '@/components/money/DrCr.vue'
import SheetFilters from '@/components/money/SheetFilters.vue'
import { Button, DateInput, Empty, Pager, Panel, Table } from '@/components/ui'
import { money, presets, useAction, useApp, useCompanyApi } from '@/lib'
import { GROUP, useSheet } from '@/lib/money.js'

const { accounts, contacts, opening, stock } = defineProps(['accounts', 'contacts', 'opening', 'stock'])
const call = useCompanyApi()
const { allowed, company } = useApp()
const [go, busy] = useAction()
const date = ref(null)
const v = ref({})
const type = ref('')
const rows = computed(() => {
  const id = k => accounts.rows.find(a => a.system_key === k)?.id
  const list = accounts.rows
    .filter(a => !['ar', 'ap', 'inventory', 'opening_equity'].includes(a.system_key))
    .map(a => ({
      k: `${a.id}:`,
      name: a.name,
      code: a.code,
      type: 'Normal',
      group: GROUP[a.subtype] ?? a.subtype,
      natural: ['asset', 'expense'].includes(a.type) ? 1 : -1,
      active: a.active
    }))
  for (const c of contacts.rows) {
    if (c.kind !== 'supplier')
      list.push({
        k: `${id('ar')}:${c.id}`,
        name: c.name,
        code: c.pan ?? '',
        type: 'Customer',
        group: 'Accounts receivable',
        natural: 1,
        active: c.active && c.kind !== 'lead'
      })
    if (['supplier', 'both'].includes(c.kind))
      list.push({ k: `${id('ap')}:${c.id}`, name: c.name, code: c.pan ?? '', type: 'Supplier', group: 'Accounts payable', natural: -1, active: c.active })
  }
  return list.sort((a, b) => a.name.localeCompare(b.name))
})
const sheet = reactive(useSheet(() => rows.value.map(r => ({ ...r, filled: !!v.value[r.k] })), r => !type.value || r.type === type.value))
const dr = computed(() => Object.values(v.value).reduce((s, n) => s + Math.max(n, 0), 0))
const cr = computed(() => Object.values(v.value).reduce((s, n) => s + Math.max(-n, 0), 0))
const goods = computed(() => stock.rows.reduce((s, r) => s + r.value, 0))
const gap = computed(() => dr.value + goods.value - cr.value)
const save = () =>
  go(async () => {
    await call('/opening', {
      method: 'PUT',
      body: {
        date: date.value,
        lines: Object.entries(v.value)
          .filter(([, n]) => n)
          .map(([k, n]) => {
            const [a, c] = k.split(':')
            return { account_id: +a, contact_id: c ? +c : null, debit: Math.max(n, 0), credit: Math.max(-n, 0) }
          })
      }
    })
  }, 'Opening balances saved')
const columns = [
  { key: 'name', label: 'Name' },
  { key: 'type', label: 'Account type' },
  { key: 'group', label: 'Parent group' },
  { key: 'x', label: 'Opening', type: 'num' }
]
// Shows what is saved, now and again after every save.
watch(() => opening, saved => {
  date.value = saved.date || company.value.start_date || presets()[0].from
  v.value = Object.fromEntries(saved.lines.map(l => [`${l.account_id}:${l.contact_id ?? ''}`, l.debit - l.credit]))
}, { immediate: true })
</script>

<template>
  <Panel class="sheet">
    <div class="filters">
      <SheetFilters :sheet="sheet">
        <select v-model="type" aria-label="Account type" class="short">
          <option value="">All types</option>
          <option>Normal</option>
          <option>Customer</option>
          <option>Supplier</option>
        </select>
      </SheetFilters>
      <span class="push">Starting date</span>
      <DateInput v-model="date" label="Starting date" />
    </div>
    <Table :rows="sheet.page" :columns="columns">
      <template #name="{ row: r }">{{ r.name }}<small v-if="r.code"> ({{ r.code }})</small></template>
      <template #x="{ row: r }">
        <DrCr :key="r.k" :label="r.name" :natural="r.natural" :value="v[r.k] || 0" @change="v = { ...v, [r.k]: $event }" />
      </template>
      <template #empty>
        <Empty title="Nothing matches" />
      </template>
    </Table>
    <Pager v-model:offset="sheet.offset" :total="sheet.total" :limit="sheet.limit" />
  </Panel>
  <div class="sticky-save panel">
    <dl>
      <div><dt>Debit</dt><dd>{{ money(dr) }}</dd></div>
      <div><dt>Opening stock</dt><dd>{{ money(goods) }}</dd></div>
      <div><dt>Credit</dt><dd>{{ money(cr) }}</dd></div>
      <div>
        <dt>Difference</dt>
        <dd :class="gap ? 'neg' : 'pos'">{{ money(Math.abs(gap)) || '0.00' }}{{ gap ? gap > 0 ? ' more debit' : ' more credit' : '' }}</dd>
      </div>
    </dl>
    <Button kind="primary" :busy="busy" :disabled="!allowed('approve')" @click="save">Save opening balances</Button>
  </div>
  <p v-if="gap !== 0" class="note">Both sides should agree, usually by filling in the owner’s capital. If you save now, the difference waits in “Opening balance difference”.</p>
</template>
