<script setup>
import { computed, ref } from 'vue'
import Label from '@/components/making/Label.vue'
import { Button, Check, Field, IconButton, Page, Panel, Picker } from '@/components/ui'
import { toast, useAction, useApp, useCompanyApi } from '@/lib'
import { codeOf } from '@/lib/making.js'
import { lineKey } from '@/lib/papers.js'
import { encode } from '@/shared/barcode.js'

const { products } = defineProps(['products'])
const { allowed } = useApp()
const call = useCompanyApi()
const [go, busy] = useAction()
const lines = ref([{ k: lineKey(), id: null, n: 1 }])
const o = ref({ size: 'a4', name: true, price: true })
const byId = computed(() => new Map(products.rows.map(p => [p.id, p])))
const set = (k, x) => (lines.value = lines.value.map(y => (y.k === k ? { ...y, ...x } : y)))
const picked = computed(() => lines.value.filter(l => byId.value.get(l.id) && l.n > 0))
const total = computed(() => picked.value.reduce((s, l) => s + l.n, 0))
const without = computed(() => products.rows.filter(p => !p.barcode).length)
const first = computed(() => byId.value.get(picked.value[0]?.id))
const bad = computed(() => picked.value.map(l => byId.value.get(l.id)).find(p => !encode(codeOf(p))))
const print = () => window.print()
const fill = () => go(async () => toast(`${(await call('/barcodes/fill', { method: 'POST' })).count} barcodes made`))
</script>

<template>
  <Page title="Barcode labels" sub="Print stickers for your items, then scan them in POS or in any search box.">
    <template #actions>
      <Button kind="primary" icon="print" :disabled="!total || !!bad || total > 1000" @click="print">Print {{ total || '' }} {{ total === 1 ? 'label' : 'labels' }}</Button>
    </template>
    <Panel v-if="without > 0 && allowed('inventory.write')" :title="`${without} ${without === 1 ? 'item has' : 'items have'} no barcode`">
      <p>If the packet already has a factory barcode, scan it into the item’s Barcode box. For the rest, the app can make a number for use inside your shop.</p>
      <Button :busy="busy" @click="fill">Make barcodes for them</Button>
    </Panel>
    <div class="cols wide-left">
      <Panel title="What to print">
        <div class="lines label-rows">
          <div class="line head">
            <span>Item</span>
            <span>Barcode</span>
            <span class="r">Labels</span>
            <span />
          </div>
          <div v-for="(l, i) in lines" :key="l.k" class="line">
            <Picker v-model="l.id" :label="`Line ${i + 1} item`" :options="products.rows.map(x => ({ id: x.id, label: x.name, sub: x.sku }))" />
            <output>{{ byId.get(l.id) ? codeOf(byId.get(l.id)) : '–' }}</output>
            <input
              type="number"
              min="0"
              max="1000"
              class="num"
              :aria-label="`Line ${i + 1} labels`"
              :value="l.n"
              @input="set(l.k, { n: Math.max(0, Math.min(1000, parseInt($event.target.value) || 0)) })"
            />
            <IconButton name="x" :label="`Remove line ${i + 1}`" @click="lines = lines.length > 1 ? lines.filter(y => y.k !== l.k) : lines" />
          </div>
          <Button kind="quiet" icon="plus" @click="lines = [...lines, { k: lineKey(), id: null, n: 1 }]">Add item</Button>
        </div>
        <p v-if="bad" class="note bad">The code of {{ bad.name }} has letters a barcode cannot hold. Give the item a barcode first.</p>
        <p v-if="total > 1000" class="note bad">Print up to 1,000 labels at a time.</p>
      </Panel>
      <Panel title="Label">
        <Field label="Paper">
          <select v-model="o.size"><option value="a4">A4 sheet, 4 across</option><option value="roll">Label roll, 50 × 25 mm</option></select>
        </Field>
        <Check v-model="o.name" label="Item name" />
        <Check v-model="o.price" label="Price" hint="The selling rate on the item, before any VAT added at billing." />
        <div v-if="first" class="label-look"><Label :p="first" :o="o" /></div>
      </Panel>
    </div>
  </Page>
  <article class="print labels" :class="o.size">
    <template v-for="l in picked" :key="l.k">
      <Label v-for="i in Math.min(l.n, 1000)" :key="i" :p="byId.get(l.id)" :o="o" />
    </template>
  </article>
</template>
