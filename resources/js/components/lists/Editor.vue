<script setup>
import { computed, reactive, ref } from 'vue'
import RefPicker from '@/components/lists/RefPicker.vue'
import TeamPicker from '@/components/lists/TeamPicker.vue'
import { Ask, Button, Check, DateInput, Field, Modal, MoneyInput, QtyInput, VatPicker } from '@/components/ui'
import { toast, todayAd, useAction, useCompanyApi, useLoad } from '@/lib'
import { GROUPS, L, SUB } from '@/lib/lists.js'

/** The form of any list in lib/lists.js. "saved" gives the id and what was typed; nothing after a delete. */
const { name, row, init } = defineProps({ name: String, row: Object, init: Object })
const emit = defineEmits(['close', 'saved'])
const S = computed(() => L[name])
const call = useCompanyApi()
const [go, busy] = useAction()
const ask = ref(false)
const whs = reactive(useLoad('/warehouses?all=1', () => name !== 'products' || !!row))
const open = ref({ qty: 0, rate: 0, date: todayAd() })
const f = ref(
  (() => {
    const s = row || { ...S.value.def, ...init }
    return Object.fromEntries(Object.keys(S.value.def).map(k => [k, typeof S.value.def[k] === 'boolean' ? !!s[k] : (s[k] ?? S.value.def[k])]))
  })()
)
const put = (k, v) => (f.value = { ...f.value, [k]: v, ...(k === 'type' && name === 'accounts' ? { subtype: GROUPS[v][0] } : {}) })
const save = () => {
  go(
    async () => {
      const body = { ...f.value, ...(name === 'products' && !row && open.value.qty ? { opening: { ...open.value, warehouse_id: whs.data.rows[0].id } } : {}) }
      if (row && name === 'products') body.variant_group = row.variant_group
      const r = await call(`/${name}${row ? '/' + row.id : ''}`, { method: row ? 'PUT' : 'POST', body })
      emit('saved', r.id, f.value)
    },
    `${S.value.one[0].toUpperCase()}${S.value.one.slice(1)} saved`
  )
}
const fields = computed(() => S.value.fields.filter(([, , , o]) => !o?.when || o.when(f.value)))
const locked = computed(() => row?.system_key)
const remove = async () => {
  await call(`/${name}/${row.id}`, { method: 'DELETE' })
  toast('Deleted')
  emit('saved')
}
</script>

<template>
  <Modal :title="row ? `Edit ${S.one}` : `New ${S.one}`" @close="emit('close')">
    <form @submit.prevent.stop="save">
      <div class="grid">
        <template v-for="([k, label, kind, o = {}], i) in fields" :key="k">
          <Check v-if="kind === 'check'" :model-value="f[k]" :label="label" :hint="o.hint" @update:model-value="put(k, $event)" />
          <div v-else-if="kind === 'date'" class="field">
            <span>{{ label }}</span>
            <DateInput :model-value="f[k]" :label="label" clearable @update:model-value="put(k, $event)" />
          </div>
          <div v-else-if="kind.startsWith('ref:')" class="field">
            <span>{{ label }}</span>
            <RefPicker :label="label" :list="kind.slice(4)" :model-value="f[k]" @update:model-value="put(k, $event)" />
          </div>
          <Field v-else :label="label" :hint="(!row && o.auto) || o.hint" :class="{ w2: o.w === 2 || kind === 'area' }">
            <textarea v-if="kind === 'area'" rows="3" maxlength="2000" :value="f[k]" @input="put(k, $event.target.value)" />
            <MoneyInput v-else-if="kind === 'money'" :model-value="f[k]" @update:model-value="put(k, $event)" />
            <QtyInput v-else-if="kind === 'qty'" :model-value="f[k]" @update:model-value="put(k, $event)" />
            <input v-else-if="kind === 'int'" type="number" min="0" max="3650" :value="f[k]" @input="put(k, Math.max(0, parseInt($event.target.value) || 0))" />
            <VatPicker v-else-if="k === 'tax'" :model-value="f[k]" @update:model-value="put(k, $event)" />
            <select v-else-if="kind === 'select'" :value="f[k]" :disabled="!!locked && k === 'type'" @change="put(k, $event.target.value)">
              <option v-for="[v, t] in Object.entries(o)" :key="v" :value="v">{{ t }}</option>
            </select>
            <select v-else-if="kind === 'subtype'" :value="f[k]" :disabled="!!locked" @change="put(k, $event.target.value)">
              <option v-for="v in locked ? [f[k]] : GROUPS[f.type]" :key="v" :value="v">{{ SUB[v] }}</option>
            </select>
            <TeamPicker v-else-if="kind === 'team'" :model-value="f[k]" @update:model-value="put(k, $event)" />
            <input
              v-else
              v-focus="i === 0"
              :required="o.required && (!!row || !o.auto)"
              :pattern="o.pattern"
              :title="o.title"
              :maxlength="o.maxLength || 160"
              :value="f[k]"
              @input="put(k, $event.target.value)"
            />
          </Field>
        </template>
      </div>
      <fieldset v-if="name === 'products' && !row && f.track_stock">
        <legend>Opening stock</legend>
        <div class="grid">
          <Field label="Quantity"><QtyInput v-model="open.qty" /></Field>
          <Field label="Cost for each"><MoneyInput v-model="open.rate" /></Field>
          <div class="field"><span>As of</span><DateInput v-model="open.date" label="As of" /></div>
        </div>
      </fieldset>
      <footer>
        <Button v-if="row && !locked" icon="bin" @click="ask = true">Delete</Button>
        <Button @click="emit('close')">Discard</Button>
        <Button type="submit" kind="primary" :busy="busy">Save {{ S.one }}</Button>
      </footer>
    </form>
    <Ask
      v-if="ask"
      :title="`Delete this ${S.one}?`"
      text="Anything already used in the books cannot be deleted."
      danger
      action="Delete"
      :yes="remove"
      @close="ask = false"
    />
  </Modal>
</template>
