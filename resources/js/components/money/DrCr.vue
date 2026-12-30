<script setup>
import { computed, ref } from 'vue'
import { MoneyInput } from '@/components/ui'

/** Amount plus a Dr/Cr switch. The value is signed: debit is positive. */
const { value, natural } = defineProps(['value', 'natural', 'label'])
const emit = defineEmits(['change'])
const side = ref(natural)
const s = computed(() => (value ? Math.sign(value) : side.value))
function flip(n) {
  side.value = n
  emit('change', Math.abs(value) * n)
}
</script>

<template>
  <span class="drcr">
    <MoneyInput :model-value="Math.abs(value)" :aria-label="`Opening balance of ${label}`" @update:model-value="emit('change', $event * s)" />
    <select :aria-label="`Debit or credit for ${label}`" :value="s" @change="flip(+$event.target.value)">
      <option :value="1">Dr</option>
      <option :value="-1">Cr</option>
    </select>
  </span>
</template>
