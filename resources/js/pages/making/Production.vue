<script setup>
import { computed, ref } from 'vue'
import BomEdit from '@/components/making/BomEdit.vue'
import Make from '@/components/making/Make.vue'
import { Ask, Button, Empty, Page, Pager, Panel, Status, Table, Tabs } from '@/components/ui'
import { money, qtyText, toast, useApp, useCompanyApi, useDate, useFilters } from '@/lib'

defineProps(['recipes', 'products', 'batches'])
const { allowed } = useApp()
const tab = ref('recipes')
const { f } = useFilters({ offset: 0 }, ['batches'])
const call = useCompanyApi()
const d = useDate()
const edit = ref(null)
const make = ref(null)
const ask = ref(null)
const write = computed(() => allowed('inventory.write'))
const columns = [
  { key: 'name', label: 'Makes' },
  { key: 'lines', label: 'From' },
  { key: 'cost', label: 'Parts cost for each', type: 'money' },
  { key: 'sale_rate', label: 'Selling rate', type: 'money' },
  { key: 'can', label: 'Can make now', type: 'qty' },
  { key: 'x', label: '' }
]
const columns2 = [
  { key: 'number', label: 'Number' },
  { key: 'date', label: 'Date', type: 'date' },
  { key: 'name', label: 'Item' },
  { key: 'qty', label: 'Made', type: 'qty' },
  { key: 'batch_no', label: 'Batch' },
  { key: 'rejected', label: 'Rejected', type: 'qty' },
  { key: 'materials', label: 'Parts', type: 'money' },
  { key: 'overhead', label: 'Other costs', type: 'money' },
  { key: 'each', label: 'Cost for each', type: 'money' },
  { key: 'status', label: 'Status' },
  { key: 'x', label: '' }
]
const cancel = async reason => {
  await call(`/productions/${ask.value.id}/void`, { method: 'POST', body: { reason } })
  ask.value = null
  toast('Cancelled')
}
</script>

<template>
  <Page title="Recipes and batches" sub="A recipe says what goes into an item. Making a batch uses up the parts and adds the finished item at its real cost.">
    <template v-if="write" #actions>
      <Button kind="primary" icon="plus" @click="edit = {}">New recipe</Button>
    </template>
    <template #tabs>
      <Tabs v-model="tab" :items="[['recipes', 'Recipes'], ['made', 'What was made']]" />
    </template>
    <Panel>
      <Table v-if="tab === 'recipes'" :rows="recipes.rows" :columns="columns">
        <template #name="{ row: b }">{{ b.name }}<small class="block">{{ qtyText(b.qty) }} {{ b.unit }} each time{{ b.active ? '' : ', not in use' }}</small></template>
        <template #lines="{ row: b }">
          <span class="parts">
            <span v-for="l in b.lines" :key="l.product_id">{{ l.name }} <small>{{ qtyText(l.qty) }} {{ l.unit }}</small></span>
          </span>
        </template>
        <template #cost="{ row: b }">{{ money(Math.round(b.cost * 1000 / b.qty)) || '–' }}</template>
        <template #x="{ row: b }">
          <span v-if="write" class="inline">
            <Button kind="small primary" :disabled="!b.active" @click="make = b">Make</Button>
            <Button kind="small" @click="edit = b">Edit</Button>
          </span>
        </template>
        <template #empty>
          <Empty title="No recipes yet">
            <template v-if="write" #action>
              <Button kind="primary" @click="edit = {}">New recipe</Button>
            </template>
          </Empty>
        </template>
      </Table>
      <template v-else>
        <Table :rows="batches.rows" :columns="columns2">
          <template #qty="{ row: r }">{{ `${qtyText(r.qty)} ${r.unit ?? ''}` }}</template>
          <template #each="{ row: r }">{{ money(Math.round((r.materials + r.overhead - r.byproduct) * 1000 / r.qty)) }}</template>
          <template #status="{ row: r }">
            <Status :of="r.status" />
          </template>
          <template #x="{ row: r }">
            <Button v-if="r.status === 'approved' && allowed('approve')" kind="small" @click="ask = r">Cancel</Button>
          </template>
          <template #empty>
            <Empty title="Nothing made yet" />
          </template>
        </Table>
        <Pager v-model:offset="f.offset" :total="batches.total" :limit="50" />
      </template>
    </Panel>
    <BomEdit v-if="edit" :b="edit.id ? edit : null" :products="products.rows" @close="edit = null" @done="edit = null" />
    <Make v-if="make" :b="make" :products="products.rows" @close="make = null" @done="make = null" />
    <Ask
      v-if="ask"
      :title="`Cancel ${ask.number}?`"
      :text="`${qtyText(ask.qty)} ${ask.name} made on ${d(ask.date)} leave stock and the parts come back.`"
      reason
      danger
      action="Cancel production"
      :yes="cancel"
      @close="ask = null"
    />
  </Page>
</template>
