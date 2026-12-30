<script setup>
import { computed } from 'vue'
import { presets } from '@/lib'
import DateInput from './DateInput.vue'

/** Two dates { from, to } with the usual periods to pick from, or only the last one with "as-of". */
defineProps({ asOf: Boolean })
const value = defineModel({ type: Object })
const list = presets()
const key = computed(() => list.find(p => p.from === value.value.from && p.to === value.value.to)?.key ?? 'custom')

function pick(name) {
  const p = list.find(x => x.key === name)
  if (p) value.value = { from: p.from, to: p.to }
}
const setFrom = from => (value.value = { from, to: value.value.to < from ? from : value.value.to })
const setTo = to => (value.value = { from: value.value.from > to ? to : value.value.from, to })
</script>

<template>
  <div class="period">
    <span v-if="asOf">As of</span>
    <template v-else>
      <select aria-label="Period" :value="key" @change="pick($event.target.value)">
        <option v-for="p in list" :key="p.key" :value="p.key">{{ p.label }}</option>
        <option value="custom">Custom dates</option>
      </select>
      <DateInput label="From" :model-value="value.from" @update:model-value="setFrom" />
      <span>to</span>
    </template>
    <DateInput label="To" :model-value="value.to" @update:model-value="setTo" />
  </div>
</template>
