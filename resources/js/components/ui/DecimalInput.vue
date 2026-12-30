<script setup>
import { computed, ref } from 'vue'
import { parseDecimal } from '@/lib'

/** Text on screen, a whole number of the smallest unit (paisa, thousandths) in the model. */
const { digits, show, signed } = defineProps({ digits: Number, show: Function, signed: Boolean })
const value = defineModel({ type: Number })
const typing = ref(null) // the text while typing, null while the stored number shows
const text = computed(() => typing.value ?? (value.value ? show(value.value).replace('−', '-') : ''))
const read = t => {
  const n = parseDecimal(t, digits)
  return n !== null && (signed || n >= 0) ? n : null
}
const bad = computed(() => typing.value !== null && read(typing.value) === null)
function type(t) {
  typing.value = t
  const n = read(t)
  if (n !== null) value.value = n
}
</script>

<template>
  <input type="text" inputmode="decimal" class="num" placeholder="0" autocomplete="off" :value="text" :aria-invalid="bad || undefined" @focus="$event.target.select()" @input="type($event.target.value)" @blur="typing = null" />
</template>
