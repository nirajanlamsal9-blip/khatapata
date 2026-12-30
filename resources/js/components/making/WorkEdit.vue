<script setup>
import { computed, reactive, ref } from 'vue'
import { Button, DateInput, Field, Modal, Picker, QtyInput } from '@/components/ui'
import { qtyText, useAction, useAll, useCompanyApi } from '@/lib'

const { w, boms } = defineProps(['w', 'boms'])
const emit = defineEmits(['close', 'done'])
const call = useCompanyApi()
const whs = reactive(useAll('warehouses'))
const [go, busy] = useAction()
const live = computed(() => boms.filter(b => b.active || b.id === w?.bom_id))
const f = ref({
  bom_id: w?.bom_id ?? null,
  warehouse_id: w?.warehouse_id ?? null,
  qty: w?.qty ?? 0,
  due_date: w?.due_date ?? null,
  person: w?.person ?? '',
  notes: w?.notes ?? ''
})
const put = x => (f.value = { ...f.value, ...x })
const b = computed(() => boms.find(x => x.id === f.value.bom_id))
const pick = id => put({ bom_id: id, qty: f.value.qty || boms.find(x => x.id === id)?.qty || 0 })
async function save() {
  if (!b.value) throw new Error('Pick what to make')
  await call(w ? `/work-orders/${w.id}` : '/work-orders', { method: w ? 'PUT' : 'POST', body: { ...f.value, warehouse_id: f.value.warehouse_id ?? whs.rows[0].id } })
  emit('done')
}
</script>

<template>
  <Modal :title="w ? `Edit ${w.number}` : 'New work order'" @close="emit('close')">
    <form @submit.prevent="go(save, 'Work order saved')">
      <div class="grid">
        <div class="field w2">
          <span>What to make</span>
          <Picker
            :model-value="f.bom_id"
            label="What to make"
            :options="live.map(x => ({ id: x.id, label: x.name, sub: x.notes || x.sku }))"
            @update:model-value="pick"
          />
        </div>
        <Field :label="`How many${b?.unit ? ` (${b.unit})` : ''}`" :hint="b && f.qty > b.can ? `Parts in stock are enough for ${qtyText(b.can) || 0}` : undefined">
          <QtyInput v-model="f.qty" />
        </Field>
        <div class="field"><span>Needed by</span><DateInput v-model="f.due_date" label="Needed by" clearable /></div>
        <Field label="Who makes it"><input v-model="f.person" maxlength="120" /></Field>
        <Field v-if="whs.rows.length > 1" label="Warehouse">
          <select :value="f.warehouse_id ?? whs.rows[0].id" @change="put({ warehouse_id: +$event.target.value })">
            <option v-for="x in whs.rows" :key="x.id" :value="x.id">{{ x.name }}</option>
          </select>
        </Field>
        <Field label="Notes" class="w2"><input v-model="f.notes" maxlength="500" /></Field>
      </div>
      <footer>
        <Button @click="emit('close')">Discard</Button>
        <Button type="submit" kind="primary" :busy="busy" :disabled="!f.qty">Save work order</Button>
      </footer>
    </form>
  </Modal>
</template>
