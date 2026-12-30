<script setup>
import { computed, ref } from 'vue'
import Make from '@/components/making/Make.vue'
import WorkEdit from '@/components/making/WorkEdit.vue'
import { Ask, Button, Empty, IconButton, Page, Pager, Panel, Status, Table, Tabs } from '@/components/ui'
import { qtyText, toast, todayAd, useAction, useApp, useCompanyApi, useDate, useFilters } from '@/lib'
import { TABS, lacks } from '@/lib/making.js'

const { recipes } = defineProps(['list', 'recipes', 'products'])
const { allowed, company } = useApp()
const { f } = useFilters({ status: 'open', offset: 0 }, ['list'])
const call = useCompanyApi()
const d = useDate()
const [go, busy] = useAction()
const win = ref(null) // what is open over the page: { edit }, { finish } or { cancel }
const card = ref(null) // the job card being printed
const write = computed(() => allowed('inventory.write'))
const close = () => (win.value = null)
const today = todayAd()
const print = w => {
  card.value = w
  setTimeout(() => window.print(), 300)
}
const noBom = computed(() => !recipes.rows.length)
const columns = [
  { key: 'number', label: 'Number' },
  { key: 'name', label: 'Item' },
  { key: 'qty', label: 'To make', type: 'qty' },
  { key: 'due_date', label: 'Needed by' },
  { key: 'status', label: 'Status' },
  { key: 'parts', label: 'Parts' },
  { key: 'x', label: '' }
]
const cancel = async () => {
  await call(`/work-orders/${win.value.cancel.id}/cancel`, { method: 'POST', body: {} })
  toast('Cancelled')
  close()
}
</script>

<template>
  <Page title="Work orders" sub="Plan what to make. Stock changes only when you finish the work.">
    <template v-if="write && !noBom" #actions>
      <Button kind="primary" icon="plus" @click="win = { edit: {} }">New work order</Button>
    </template>
    <template #tabs>
      <Tabs :model-value="f.status" :items="TABS" @update:model-value="f = { status: $event, offset: 0 }" />
    </template>
    <Panel>
      <Table :rows="list.rows" :columns="columns">
        <template #name="{ row: w }">{{ w.name }}<small class="block">{{ [w.person, w.notes].filter(Boolean).join(', ') }}</small></template>
        <template #qty="{ row: w }">{{ `${qtyText(w.qty)} ${w.unit ?? ''}` }}</template>
        <template #due_date="{ row: w }">
          <span v-if="w.due_date" :class="{ neg: w.due_date < today && ['planned', 'started'].includes(w.status) }">{{ d(w.due_date) }}</span>
        </template>
        <template #status="{ row: w }">
          <Status :of="w.status" />
        </template>
        <template #parts="{ row: w }">
          <template v-if="['planned', 'started'].includes(w.status)">
            <span v-if="lacks(w).length" class="neg">Short of {{ lacks(w).map(l => l.name).join(', ') }}</span>
            <template v-else>All in stock</template>
          </template>
          <template v-else>{{ w.batch }}</template>
        </template>
        <template #x="{ row: w }">
          <span v-if="['planned', 'started'].includes(w.status)" class="inline">
            <template v-if="write">
              <Button
                v-if="w.status === 'planned'"
                kind="small"
                :busy="busy"
                @click="go(() => call(`/work-orders/${w.id}/start`, { method: 'POST' }), 'Work started')"
              >Start</Button>
              <Button v-else kind="small primary" @click="win = { finish: w }">Finish</Button>
            </template>
            <IconButton name="print" :label="`Print job card for ${w.number}`" @click="print(w)" />
            <IconButton v-if="write && w.status === 'planned'" name="edit" :label="`Edit ${w.number}`" @click="win = { edit: w }" />
            <IconButton v-if="write" name="x" :label="`Cancel ${w.number}`" @click="win = { cancel: w }" />
          </span>
        </template>
        <template #empty>
          <Empty v-if="noBom" title="Write a recipe first"><template #action>
            <Button kind="primary" to="/production">Recipes</Button>
          </template>A work order is made from a recipe.</Empty>
          <Empty v-else :title="f.status === 'open' ? 'No open work' : 'Nothing here'" />
        </template>
      </Table>
      <Pager v-model:offset="f.offset" :total="list.total" :limit="50" />
    </Panel>
    <WorkEdit v-if="win?.edit" :w="win.edit.id ? win.edit : null" :boms="recipes.rows" @close="close" @done="close" />
    <Make v-if="win?.finish" :work="win.finish" :b="recipes.rows.find(b => b.id === win.finish.bom_id)" :products="products.rows" @close="close" @done="close" />
    <Ask
      v-if="win?.cancel"
      :title="`Cancel ${win.cancel.number}?`"
      text="No stock was used yet, so nothing else changes."
      danger
      action="Cancel work order"
      :yes="cancel"
      @close="close"
    />
  </Page>
  <article v-if="card" class="print">
    <div class="billpaper t-boxed">
      <div class="s-head">
        <div class="s-us">
          <div><h1>{{ company.name }}</h1></div>
        </div>
        <div class="s-title"><h2>Job card</h2><p>{{ card.number }}</p></div>
      </div>
      <div class="s-who">
        <div>
          <h3>Make</h3>
          <p><strong>{{ qtyText(card.qty) }} {{ card.unit }} {{ card.name }}</strong></p>
          <p>{{ card.notes }}</p>
        </div>
        <dl>
          <dt>Needed by</dt>
          <dd>{{ card.due_date ? d(card.due_date, true) : 'No date' }}</dd>
          <dt>Who</dt>
          <dd>{{ card.person || '' }}</dd>
          <dt>Warehouse</dt>
          <dd>{{ card.warehouse }}</dd>
        </dl>
      </div>
      <table class="s-items">
        <thead>
          <tr>
            <th class="sn">S.N.</th>
            <th class="it">Part</th>
            <th class="r">Take out</th>
            <th class="r">Really used</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(l, i) in card.lines" :key="l.product_id">
            <td class="sn">{{ i + 1 }}</td>
            <td>{{ l.name }}<small>{{ l.sku }}</small></td>
            <td class="r">{{ qtyText(l.qty) }} {{ l.unit }}</td>
            <td />
          </tr>
        </tbody>
      </table>
      <div class="s-foot">
        <div><p>Good pieces: ______________</p><p>Rejected: ______________</p><p>Batch number: ______________</p></div>
      </div>
      <div class="s-sign"><p>Made by</p><p>Checked by</p></div>
    </div>
  </article>
</template>
