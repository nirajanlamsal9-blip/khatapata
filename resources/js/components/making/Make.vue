<script setup>
import { computed, reactive, ref } from 'vue'
import { Button, DateInput, Field, IconButton, Modal, MoneyInput, Picker, QtyInput, Table } from '@/components/ui'
import { money, qtyText, short, todayAd, useAction, useAll, useApp, useCompanyApi, useLoad } from '@/lib'
import { lineKey } from '@/lib/papers.js'
import { stockOptions } from '@/lib/making.js'

/** Records a batch: from a recipe, or to finish a work order. */
const { b, work } = defineProps(['b', 'work', 'products'])
const emit = defineEmits(['close', 'done'])
const { allowed } = useApp()
const call = useCompanyApi()
const whs = reactive(useAll('warehouses'))
const accounts = reactive(useLoad('/accounts?all=1&active=1&type=expense'))
const [go, busy] = useAction()
const start = computed(() => work?.qty ?? b.qty)
const f = ref({
  date: todayAd(),
  qty: start.value,
  rejected: 0,
  overhead: allowed('accounting.write') ? Math.round((b.labour * start.value) / b.qty) : 0,
  notes: '',
  batch_no: '',
  expiry_date: null,
  warehouse_id: null,
  account_id: null
})
const put = x => (f.value = { ...f.value, ...x })
const used = ref({})
const by = ref([])
const setOne = (k, x) => (by.value = by.value.map(y => (y.k === k ? { ...y, ...x } : y)))
const acc = computed(() => (accounts.data?.rows ?? []).filter(x => !['cogs', 'stock_adjust'].includes(x.system_key)))
const account_id = computed(() => f.value.account_id ?? acc.value.find(x => x.code === '5040')?.id ?? acc.value[0]?.id)
const parts = computed(() =>
  b.lines.map(l => {
    const plan = Math.round((l.qty * (f.value.qty + f.value.rejected)) / b.qty),
      n = used.value[l.product_id] ?? plan
    return { ...l, id: l.product_id, plan, n, cost: Math.round((l.cost * n) / l.qty) }
  })
)
const left = computed(() => by.value.filter(x => x.product_id && x.qty))
const back = computed(() => left.value.reduce((s, x) => s + x.value, 0))
const total = computed(() => parts.value.reduce((s, l) => s + l.cost, 0) + f.value.overhead - back.value)
const one = computed(() => (f.value.qty ? Math.round((total.value * 1000) / f.value.qty) : 0))
const low = computed(() => parts.value.find(l => l.n > l.stock))
const save = () => {
  go(
    async () => {
      const body = {
        ...f.value,
        account_id: f.value.overhead ? account_id.value : null,
        used: parts.value.filter(l => l.n > 0).map(l => ({ product_id: l.product_id, qty: l.n })),
        byproducts: left.value.map(({ product_id, qty, value }) => ({ product_id, qty, value }))
      }
      await call(work ? `/work-orders/${work.id}/finish` : '/productions', {
        method: 'POST',
        body: work ? body : { ...body, bom_id: b.id, warehouse_id: f.value.warehouse_id ?? whs.rows[0].id }
      })
      emit('done')
    },
    work ? 'Work finished' : 'Production recorded'
  )
}
const columns = [
  { key: 'name', label: 'Part' },
  { key: 'plan', label: 'By recipe', type: 'qty' },
  { key: 'n', label: 'Really used', type: 'num' },
  { key: 'stock', label: 'In stock', type: 'qty' },
  { key: 'cost', label: 'Cost', type: 'money' }
]
</script>

<template>
  <Modal wide :title="work ? `Finish ${work.number}: ${b.name}` : `Make ${b.name}`" @close="emit('close')">
    <form class="making" @submit.prevent="save">
      <div class="grid">
        <Field :label="`Good pieces${b.unit ? ` (${b.unit})` : ''}`"><QtyInput v-model="f.qty" /></Field>
        <Field label="Rejected" hint="Not added to stock. Good pieces carry the cost."><QtyInput v-model="f.rejected" /></Field>
        <div class="field"><span>Date</span><DateInput v-model="f.date" label="Date" /></div>
        <Field label="Batch number"><input v-model="f.batch_no" maxlength="60" /></Field>
        <div class="field"><span>Expires</span><DateInput v-model="f.expiry_date" label="Expires" clearable /></div>
        <Field v-if="!work && whs.rows.length > 1" label="Warehouse">
          <select :value="f.warehouse_id ?? whs.rows[0].id" @change="put({ warehouse_id: +$event.target.value })">
            <option v-for="w in whs.rows" :key="w.id" :value="w.id">{{ w.name }}</option>
          </select>
        </Field>
      </div>
      <Table :rows="parts" :columns="columns">
        <template #plan="{ row: l }">{{ `${qtyText(l.plan) || 0} ${l.unit ?? ''}` }}</template>
        <template #n="{ row: l }">
          <QtyInput :model-value="l.n" :aria-label="`${l.name} used`" @update:model-value="used = { ...used, [l.product_id]: $event }" />
        </template>
        <template #stock="{ row: l }">
          <span :class="{ neg: l.n > l.stock }">{{ qtyText(l.stock) || 0 }}</span>
        </template>
      </Table>
      <div v-if="by.length > 0" class="lines by">
        <div class="line head">
          <span>By-product or scrap</span>
          <span class="r">Quantity</span>
          <span class="r">Total value</span>
          <span />
        </div>
        <div v-for="(x, i) in by" :key="x.k" class="line">
          <Picker v-model="x.product_id" :label="`By-product ${i + 1}`" :options="stockOptions(products).filter(p => p.id !== b.product_id)" />
          <QtyInput v-model="x.qty" :aria-label="`By-product ${i + 1} quantity`" />
          <MoneyInput v-model="x.value" :aria-label="`By-product ${i + 1} value`" />
          <IconButton name="x" :label="`Remove by-product ${i + 1}`" @click="by = by.filter(y => y.k !== x.k)" />
        </div>
      </div>
      <Button kind="quiet" icon="plus" @click="by = [...by, { k: lineKey(), product_id: null, qty: 0, value: 0 }]">Add by-product or scrap</Button>
      <div v-if="allowed('accounting.write')" class="grid">
        <Field label="Labour and other costs" hint="Moves this much from the expense account into the cost of what you made.">
          <MoneyInput v-model="f.overhead" />
        </Field>
        <Field v-if="f.overhead > 0" label="Already booked under">
          <select :value="account_id ?? ''" @change="put({ account_id: +$event.target.value })">
            <option v-for="x in acc" :key="x.id" :value="x.id">{{ x.code }} {{ x.name }}</option>
          </select>
        </Field>
      </div>
      <div class="big-sum" :class="{ short: low || total < 0 }">
        <span>{{ low ? `Not enough ${low.name}` : total < 0 ? 'By-products are worth too much' : 'Cost of each good piece' }}</span>
        <strong>{{ money(Math.max(0, one)) || '0.00' }}</strong>
      </div>
      <footer>
        <Button @click="emit('close')">Discard</Button>
        <Button type="submit" kind="primary" :busy="busy" :disabled="!f.qty || !!low || total < 0">{{ work ? 'Finish work' : 'Record production' }}</Button>
      </footer>
    </form>
  </Modal>
</template>
