<script setup>
import { computed, ref } from 'vue'
import { Ask, Button, Check, Field, IconButton, Modal, MoneyInput, Picker, QtyInput } from '@/components/ui'
import { toast, useAction, useCompanyApi } from '@/lib'
import { stockOptions } from '@/lib/making.js'
import { lineKey } from '@/lib/papers.js'

const { b, products } = defineProps(['b', 'products'])
const emit = defineEmits(['close', 'done'])
const call = useCompanyApi()
const [go, busy] = useAction()
const ask = ref(false)
const f = ref({ product_id: b?.product_id ?? null, qty: b?.qty ?? 1000, notes: b?.notes ?? '', labour: b?.labour ?? 0, active: b ? !!b.active : true })
const lines = ref((b?.lines ?? [{}]).map(l => ({ k: lineKey(), product_id: l.product_id ?? null, qty: l.qty ?? 0 })))
const set = (k, x) => (lines.value = lines.value.map(y => (y.k === k ? { ...y, ...x } : y)))
const options = computed(() => stockOptions(products))
const save = () => {
  go(async () => {
    const L = lines.value.filter(l => l.product_id && l.qty)
    if (!f.value.product_id) throw new Error('Pick the item you make')
    if (!L.length) throw new Error('Add at least one part and its quantity')
    await call(b ? `/boms/${b.id}` : '/boms', {
      method: b ? 'PUT' : 'POST',
      body: { ...f.value, lines: L.map(({ product_id, qty }) => ({ product_id, qty })) }
    })
    emit('done')
  }, 'Recipe saved')
}
const remove = async () => {
  await call(`/boms/${b.id}`, { method: 'DELETE' })
  toast('Recipe deleted')
  emit('done')
}
</script>

<template>
  <Modal :title="b ? 'Edit recipe' : 'New recipe'" @close="emit('close')">
    <form @submit.prevent="save">
      <div class="grid">
        <div class="field w2"><span>What you make</span><Picker v-model="f.product_id" label="What you make" :options="options" /></div>
        <Field label="This recipe makes"><QtyInput v-model="f.qty" /></Field>
        <Field label="Usual labour and other costs"><MoneyInput v-model="f.labour" /></Field>
      </div>
      <div class="lines st">
        <div class="line head"><span>What goes in</span><span class="r">Quantity</span><span /></div>
        <div v-for="(l, i) in lines" :key="l.k" class="line">
          <Picker v-model="l.product_id" :label="`Part ${i + 1}`" :options="options.filter(x => x.id !== f.product_id)" />
          <QtyInput v-model="l.qty" :aria-label="`Part ${i + 1} quantity`" />
          <IconButton name="x" :label="`Remove part ${i + 1}`" @click="lines = lines.length > 1 ? lines.filter(y => y.k !== l.k) : lines" />
        </div>
        <Button kind="quiet" icon="plus" @click="lines = [...lines, { k: lineKey(), product_id: null, qty: 0 }]">Add a part</Button>
      </div>
      <Field label="Notes"><input v-model="f.notes" maxlength="500" /></Field>
      <Check v-model="f.active" label="In use" />
      <footer>
        <Button v-if="b" icon="bin" @click="ask = true">Delete</Button>
        <Button @click="emit('close')">Discard</Button>
        <Button type="submit" kind="primary" :busy="busy">Save recipe</Button>
      </footer>
    </form>
    <Ask
      v-if="ask"
      title="Delete this recipe?"
      text="What you already made with it stays in the books."
      danger
      action="Delete recipe"
      :yes="remove"
      @close="ask = false"
    />
  </Modal>
</template>
