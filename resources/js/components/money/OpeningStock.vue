<script setup>
import { computed, reactive, ref, watch } from 'vue'
import SheetFilters from '@/components/money/SheetFilters.vue'
import { Button, DateInput, Empty, MoneyInput, Pager, Panel, QtyInput, Table } from '@/components/ui'
import { money, presets, useAction, useApp, useCompanyApi } from '@/lib'
import { useSheet } from '@/lib/money.js'
import { mulDiv } from '@/shared/calc.js'

const { stock } = defineProps(['stock'])
const call = useCompanyApi()
const { allowed, company } = useApp()
const [go, busy] = useAction()
const date = ref(company.value.start_date || presets()[0].from)
const v = ref({})
const base = computed(() => new Map(stock.rows.map(r => [r.id, { qty: r.qty, rate: r.qty ? Math.round((r.value * 1000) / r.qty) : r.purchase_rate }])))
const sheet = reactive(useSheet(() => stock.rows.map(r => ({ ...r, code: r.sku, filled: !!r.qty }))))
const entry = id => v.value[id] ?? base.value.get(id)
const changed = computed(() =>
  Object.entries(v.value).filter(([id, x]) => {
    const b = base.value.get(+id)
    return b && (b.qty !== x.qty || (x.qty && b.rate !== x.rate))
  })
)
const worth = r => (v.value[r.id] ? mulDiv(v.value[r.id].qty, v.value[r.id].rate, 1000) : r.value)
const put = (id, x) => (v.value = { ...v.value, [id]: { ...entry(id), ...x } })
const columns = [
  { key: 'name', label: 'Item' },
  { key: 'unit', label: 'Unit' },
  { key: 'q', label: 'Quantity', type: 'num' },
  { key: 'r', label: 'Cost for each', type: 'num' },
  { key: 'v', label: 'Value', type: 'money' }
]
const save = () => call('/opening-stock', { method: 'PUT', body: { date: date.value, lines: changed.value.map(([id, x]) => ({ product_id: +id, ...x })) } })
// Shows what is saved, now and again after every save.
watch(() => stock, saved => {
  date.value = saved.rows.map(r => r.date).filter(Boolean).sort()[0] ?? date.value
  v.value = {}
}, { immediate: true })
</script>

<template>
  <Panel>
    <div class="filters">
      <SheetFilters :sheet="sheet" />
      <span class="push">Starting date</span>
      <DateInput v-model="date" label="Starting date" />
    </div>
    <Table :rows="sheet.page" :columns="columns">
    <template #name="{ row: r }">{{ r.name }} <small>({{ r.sku }})</small></template>
    <template #q="{ row: r }">
      <QtyInput :model-value="entry(r.id).qty" :aria-label="`Opening quantity of ${r.name}`" @update:model-value="put(r.id, { qty: $event })" />
    </template>
    <template #r="{ row: r }">
      <MoneyInput :model-value="entry(r.id).rate" :aria-label="`Opening cost of ${r.name}`" @update:model-value="put(r.id, { rate: $event })" />
    </template>
    <template #v="{ row: r }">{{ money(worth(r)) || '–' }}</template>
    <template #empty>
      <Empty title="No items that keep stock">
        <template #action>
          <Button to="/inventory/products?new=1">New item</Button>
        </template>
      </Empty>
    </template>
    </Table>
    <Pager v-model:offset="sheet.offset" :total="sheet.total" :limit="sheet.limit" />
  </Panel>
  <div class="sticky-save panel">
    <dl>
      <div><dt>Total opening stock</dt><dd>{{ money(stock.rows.reduce((s, r) => s + worth(r), 0)) || '0.00' }}</dd></div>
      <div><dt>Changed items</dt><dd>{{ changed.length }}</dd></div>
    </dl>
    <Button
      kind="primary"
      :busy="busy"
      :disabled="!changed.length || !allowed('approve')"
      @click="go(save, 'Opening stock saved')"
    >Save opening stock</Button>
  </div>
</template>
