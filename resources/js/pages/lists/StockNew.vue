<script setup>
import { computed, ref } from 'vue'
import { Button, DateInput, Empty, Field, IconButton, Page, Panel, Picker, QtyInput } from '@/components/ui'
import { nav, qtyText, todayAd, useAction, useCompanyApi } from '@/lib'
import { lineKey } from '@/lib/papers.js'

const { kind, products, warehouses } = defineProps(['kind', 'products', 'warehouses'])
const T = computed(() => kind === 'transfer')
const call = useCompanyApi()
const [go, busy] = useAction()
const f = ref({ date: todayAd(), reason: '', from_id: null, to_id: null })
const put = x => (f.value = { ...f.value, ...x })
const blank = () => ({ k: lineKey(), product_id: null, qty: 0, rate: null })
const lines = ref([blank()])
const set = (k, x) => (lines.value = lines.value.map(y => (y.k === k ? { ...y, ...x } : y)))
const from_id = computed(() => f.value.from_id ?? warehouses.rows[0]?.id)
const to_id = computed(() => f.value.to_id ?? warehouses.rows.find(w => w.id !== from_id.value)?.id)
const stock = computed(() => products.rows.filter(p => p.track_stock).map(p => ({ id: p.id, label: p.name, sub: `${qtyText(p.qty) || 0} in stock` })))
const save = () =>
  go(
    async () => {
      const L = lines.value.filter(l => l.product_id && l.qty)
      if (!L.length) throw new Error('Pick an item and a quantity')
      await call(T.value ? '/stock/transfer' : '/stock/adjust', {
        method: 'POST',
        body: T.value
          ? {
              date: f.value.date,
              reason: f.value.reason,
              from_id: from_id.value,
              to_id: to_id.value,
              lines: L.map(l => ({ product_id: l.product_id, qty: l.qty }))
            }
          : {
              date: f.value.date,
              reason: f.value.reason,
              lines: L.map(l => ({ product_id: l.product_id, qty: l.qty, rate: l.rate, warehouse_id: from_id.value }))
            }
      })
    },
    T.value ? 'Stock moved' : 'Stock adjusted'
  )
</script>

<template>
  <Page v-if="T && warehouses.rows.length < 2" title="New warehouse transfer">
    <Panel>
      <Empty title="You have one warehouse">
        <template #action>
          <Button kind="primary" to="/list/warehouses?new=1">New warehouse</Button>
        </template>
        Add a second one to move stock between them.
      </Empty>
    </Panel>
  </Page>
  <Page
    v-else
    :title="T ? 'New warehouse transfer' : 'New stock adjustment'"
    :sub="T ? undefined : 'Use a minus sign for stock that is lost, damaged or used. Added stock comes in at average cost.'"
  >
    <form class="stack" @submit.prevent="save()">
      <Panel>
        <div class="grid">
          <div class="field"><span>Date</span><DateInput v-model="f.date" label="Date" /></div>
          <Field :label="T ? 'From' : 'Warehouse'">
            <select :value="from_id ?? ''" @change="put({ from_id: +$event.target.value })">
              <option v-for="w in warehouses.rows" :key="w.id" :value="w.id">{{ w.name }}</option>
            </select>
          </Field>
          <Field v-if="T" label="To">
            <select :value="to_id ?? ''" @change="put({ to_id: +$event.target.value })">
              <option v-for="w in warehouses.rows" :key="w.id" :value="w.id">{{ w.name }}</option>
            </select>
          </Field>
          <Field label="Reason" class="w2"><input v-model="f.reason" :required="!T" maxlength="300" /></Field>
        </div>
      </Panel>
      <Panel title="Items">
        <div class="lines st">
          <div class="line head"><span>Item</span><span class="r">{{ T ? 'Quantity' : 'Change by' }}</span><span /></div>
          <div v-for="(l, i) in lines" :key="l.k" class="line">
            <Picker v-model="l.product_id" :label="`Line ${i + 1} item`" :options="stock" />
            <QtyInput v-model="l.qty" :signed="!T" :aria-label="`Line ${i + 1} quantity`" />
            <IconButton name="x" :label="`Remove line ${i + 1}`" @click="lines = lines.length > 1 ? lines.filter(y => y.k !== l.k) : lines" />
          </div>
          <Button kind="quiet" icon="plus" @click="lines = [...lines, blank()]">Add item</Button>
        </div>
      </Panel>
      <div class="save-bar">
        <Button @click="nav(-1)">Discard</Button>
        <Button type="submit" kind="primary" :busy="busy">{{ T ? 'Move stock' : 'Save adjustment' }}</Button>
      </div>
    </form>
  </Page>
</template>
