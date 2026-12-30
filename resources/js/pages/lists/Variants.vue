<script setup>
import { computed, ref } from 'vue'
import RefPicker from '@/components/lists/RefPicker.vue'
import { Button, Field, MoneyInput, Page, Panel } from '@/components/ui'
import { useAction, useCompanyApi } from '@/lib'
import { L, taxOpts } from '@/lib/lists.js'

const call = useCompanyApi()
const [go, busy] = useAction()
const b = ref({ ...L.products.def })
const attributes = ref([{ name: 'Size', values: '' }])
const opts = computed(() =>
  attributes.value
    .map(x => ({
      name: x.name.trim(),
      values: [
        ...new Set(
          x.values
            .split(',')
            .map(v => v.trim())
            .filter(Boolean)
        )
      ]
    }))
    .filter(x => x.values.length)
)
const count = computed(() => (opts.value.length ? opts.value.reduce((a, x) => a * x.values.length, 1) : 0))
const create = () => call('/products/variants', { method: 'POST', body: { base: b.value, options: opts.value } })
</script>

<template>
  <Page title="Variant items" sub="Make one item for each size, colour or weight in a single step. Each gets its own stock count.">
    <form class="stack" @submit.prevent="go(create, `${count} items created`)">
      <Panel title="Shared details">
        <div class="grid">
          <Field label="Name" class="w2"><input required maxlength="120" v-model="b.name" /></Field>
          <Field label="Item code" hint="Variants get -1, -2 and so on">
            <input required maxlength="50" v-model="b.sku" />
          </Field>
          <div class="field">
            <span>Category</span>
            <RefPicker label="Category" list="categories" v-model="b.category_id" />
          </div>
          <div class="field"><span>Unit</span><RefPicker label="Unit" list="units" v-model="b.unit_id" /></div>
          <Field label="Selling rate"><MoneyInput v-model="b.sale_rate" /></Field>
          <Field label="Buying rate"><MoneyInput v-model="b.purchase_rate" /></Field>
          <Field label="VAT">
            <select v-model="b.tax">
              <option v-for="[k, v] in Object.entries(taxOpts)" :key="k" :value="k">{{ v }}</option>
            </select>
          </Field>
        </div>
      </Panel>
      <Panel title="Attributes">
        <div v-for="(x, i) in attributes" :key="i" class="grid">
          <Field label="Attribute">
            <input maxlength="40" required v-model="x.name" />
          </Field>
          <Field label="Values" hint="Separate with commas: Small, Medium, Large" class="w2">
            <input required v-model="x.values" />
          </Field>
        </div>
        <Button v-if="attributes.length < 3" kind="quiet" icon="plus" @click="attributes.push({ name: '', values: '' })">Add an attribute</Button>
      </Panel>
      <div class="save-bar"><Button type="submit" kind="primary" :busy="busy" :disabled="!count">Create {{ count || '' }} items</Button></div>
    </form>
  </Page>
</template>
