<script setup>
import { Picker } from '@/components/ui'
import { useAll } from '@/lib'
import { NEED, SRC } from '@/lib/reports.js'

/** The customer, supplier, item or account a report is about. */
const { need } = defineProps({ need: String, optional: Boolean, ids: Object })
const emit = defineEmits(['change'])
const [list, extra, label] = SRC[need], param = NEED[need]
const { rows } = useAll(list, extra)
</script>

<template>
  <div class="many need">
    <span>{{ label }}</span>
    <Picker
      :model-value="Number(ids[param]) || (need === 'account' ? rows.find(r => r.system_key === 'cash')?.id : null) || null"
      :label="label"
      :clearable="optional"
      :placeholder="optional ? 'All' : `Pick ${label.toLowerCase()}`"
      :options="rows.map(r => ({ id: r.id, label: r.name, sub: r.code || r.sku || r.pan }))"
      @update:model-value="emit('change', { [param]: $event ? String($event) : undefined })"
    />
  </div>
</template>
