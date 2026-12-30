<script setup>
import { computed, nextTick, ref, useId, useTemplateRef, watch } from 'vue'
import Icon from './Icon.vue'
import Pop from './Pop.vue'

/** Type-to-find picker. options: [{ id, label, sub }]. "pick" also gives the whole option; "new" gives the typed text. */
const { options } = defineProps({ options: Array, placeholder: { type: String, default: 'Type to search' }, newLabel: String, clearable: Boolean, disabled: Boolean, label: String })
const value = defineModel()
const emit = defineEmits(['pick', 'new'])
const box = useTemplateRef('box'), list = useId()
const open = ref(false), q = ref(''), at = ref(0)
const current = computed(() => options.find(o => o.id === value.value))
const found = computed(() => {
  const words = q.value.trim().toLowerCase().split(/\s+/).filter(Boolean)
  return options.filter(o => words.every(w => `${o.label} ${o.sub ?? ''}`.toLowerCase().includes(w))).slice(0, 80)
})

function show() {
  open.value = true
  at.value = 0
}
function close() {
  open.value = false
  q.value = ''
}
function pick(option) {
  value.value = option ? option.id : null
  emit('pick', option)
  close()
}
function add() {
  const typed = q.value
  close()
  emit('new', typed)
}
function key(e) {
  if (e.key === 'ArrowDown') {
    e.preventDefault()
    if (open.value) at.value = Math.min(at.value + 1, found.value.length - 1)
    else open.value = true
  } else if (e.key === 'ArrowUp') {
    e.preventDefault()
    at.value = Math.max(at.value - 1, 0)
  } else if (e.key === 'Enter' && open.value) {
    e.preventDefault()
    if (found.value[at.value]) pick(found.value[at.value])
  } else if (e.key === 'Escape' && open.value) {
    e.preventDefault()
    e.stopPropagation()
    close()
  } else if (e.key === 'Tab') close()
}
watch(at, async i => {
  await nextTick()
  document.getElementById(`${list}-${i}`)?.scrollIntoView({ block: 'nearest' })
})
</script>

<template>
  <div ref="box" class="picker">
    <input type="text" role="combobox" autocomplete="off" :aria-expanded="open" :aria-controls="list" :aria-activedescendant="open && found[at] ? `${list}-${at}` : undefined" :aria-label="label" :disabled="disabled" :placeholder="current ? current.label : placeholder" :class="{ has: current && !open }" :value="open ? q : (current?.label ?? '')" @focus="show" @click="open = true" @input="((q = $event.target.value), show())" @keydown="key" />
    <button v-if="clearable && current && !open && !disabled" type="button" class="clear" aria-label="Clear" @click="pick(null)"><Icon name="x" :size="14" /></button>
    <Icon v-else name="down" :size="16" />
    <Pop v-if="open" :anchor="box" class="options" @close="close">
      <ul :id="list" role="listbox">
        <li v-for="(o, i) in found" :id="`${list}-${i}`" :key="o.id" role="option" :aria-selected="i === at" @pointerenter="at = i" @pointerdown.prevent="pick(o)"><span>{{ o.label }}</span><small v-if="o.sub">{{ o.sub }}</small></li>
        <li v-if="!found.length" class="none">Nothing matches</li>
      </ul>
      <button v-if="newLabel" type="button" class="new" @pointerdown.prevent="add"><Icon name="plus" :size="16" />{{ newLabel }}</button>
    </Pop>
  </div>
</template>
