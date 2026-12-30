<script setup>
import { computed, ref, useId, useTemplateRef } from 'vue'
import { taxChoices } from '@/shared/calc.js'
import Icon from './Icon.vue'
import Pop from './Pop.vue'

/** The VAT box: 13% VAT, 0 VAT or No VAT. */
defineProps({ disabled: Boolean, label: { type: String, default: 'VAT' } })
const value = defineModel({ type: String })
const box = useTemplateRef('box'), id = useId()
const open = ref(false), at = ref(0)
const list = computed(() => taxChoices(value.value))
const here = computed(() => list.value.findIndex(([k]) => k === value.value))

function show() {
  at.value = here.value
  open.value = true
}
function pick(i) {
  value.value = list.value[i][0]
  open.value = false
}
function key(e) {
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
    e.preventDefault()
    if (open.value) at.value = (at.value + (e.key === 'ArrowDown' ? 1 : -1) + list.value.length) % list.value.length
    else show()
  } else if ((e.key === 'Enter' || e.key === ' ') && open.value) {
    e.preventDefault()
    pick(at.value)
  } else if (e.key === 'Escape' && open.value) {
    e.preventDefault()
    e.stopPropagation()
    open.value = false
  } else if (e.key === 'Tab') open.value = false
}
</script>

<template>
  <button ref="box" type="button" role="combobox" class="vat" :class="{ none: !list[here][1].bp }" :disabled="disabled" :aria-label="label" aria-haspopup="listbox" :aria-expanded="open" :aria-controls="id" :aria-activedescendant="open ? `${id}-${at}` : undefined" @click="open ? (open = false) : show()" @keydown="key">{{ list[here][1].label }}<Icon name="down" :size="16" /></button>
  <Pop v-if="open" :anchor="box" :width="150" align="right" class="vat-pop" @close="open = false">
    <ul :id="id" role="listbox" :aria-label="label">
      <li v-for="([k, v], i) in list" :id="`${id}-${i}`" :key="k" role="option" :aria-selected="k === value" :class="{ at: i === at }" @pointerenter="at = i" @pointerdown.prevent="pick(i)">{{ v.label }}</li>
    </ul>
  </Pop>
</template>
