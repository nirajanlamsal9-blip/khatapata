<script setup>
import ExportButton from '@/components/reports/ExportButton.vue'
import { Button, Empty, Page, Panel, Table } from '@/components/ui'
import { qtyText, useApp } from '@/lib'

defineProps(['list'])
const { allowed } = useApp()
const cols = [
  { key: 'name', label: 'Part' },
  { key: 'need', label: 'Needed', type: 'qty' },
  { key: 'stock', label: 'In stock', type: 'qty' },
  { key: 'ordered', label: 'On purchase order', type: 'qty' },
  { key: 'making', label: 'Being made', type: 'qty' },
  { key: 'short', label: 'Still to get', type: 'qty' },
  { key: 'cost', label: 'About', type: 'money' },
  { key: 'x', label: '' }
]
</script>

<template>
  <Page title="Materials to buy" sub="Everything open work orders need, less what you have, have ordered or are making.">
    <template #actions>
      <ExportButton v-if="list.rows.length > 0" name="Materials to buy" :columns="cols.slice(0, -1)" :rows="list.rows" />
      <Button v-if="allowed('purchase.write')" kind="primary" icon="plus" to="/paper/new/purchase_order">New purchase order</Button>
    </template>
    <Panel>
      <Table :rows="list.rows" :columns="cols" :totals="{ cost: list.rows.reduce((s, r) => s + r.cost, 0) }">
        <template #name="{ row: r }">{{ r.name }}<small class="block">{{ r.sku }}, for {{ r.orders }} {{ r.orders === 1 ? 'work order' : 'work orders' }}</small></template>
        <template #short="{ row: r }">
          <strong v-if="r.short" class="neg">{{ qtyText(r.short) }} {{ r.unit }}</strong>
          <template v-else>Enough</template>
        </template>
        <template #x="{ row: r }">{{ r.short && r.recipe ? 'You make this' : '' }}</template>
        <template #empty>
          <Empty title="Open work needs nothing">
            <template #action>
              <Button to="/work-orders">Work orders</Button>
            </template>
          </Empty>
        </template>
      </Table>
    </Panel>
  </Page>
</template>
