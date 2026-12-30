<script setup>
import { onMounted, onUnmounted, useTemplateRef } from 'vue'
import IconButton from './IconButton.vue'

defineProps({ title: String, wide: Boolean })
const emit = defineEmits(['close'])
const dialog = useTemplateRef('dialog')

let opened
onMounted(() => {
  opened = dialog.value
  opened.showModal()
  opened.querySelector('form .field > input, form .reveal > input')?.focus()
})
// After it has left the page: closing it earlier would put the cursor back in the box behind it.
onUnmounted(() => opened.close())
</script>

<template>
  <dialog ref="dialog" class="modal" :class="{ wide }" :aria-label="title" @cancel.self.prevent="emit('close')">
    <header>
      <h2>{{ title }}</h2>
      <IconButton name="x" label="Close" @click="emit('close')" />
    </header>
    <slot />
  </dialog>
</template>
