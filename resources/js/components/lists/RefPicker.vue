<script setup>
import { Picker } from '@/components/ui'
import { useAll } from '@/lib'

/** Picks a record of another list, such as a category. */
const { list } = defineProps({ list: String, label: String })
const id = defineModel()
const { rows } = useAll(list)
</script>

<template>
  <Picker
    v-model="id"
    :label="label"
    clearable
    :options="rows.map(r => ({ id: r.id, label: r.name, sub: r.symbol }))"
    placeholder="None"
  />
</template>
