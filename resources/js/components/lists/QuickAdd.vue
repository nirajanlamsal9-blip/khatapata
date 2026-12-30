<script setup>
import Editor from '@/components/lists/Editor.vue'

/** Adds a customer, supplier, item or account without leaving a form. */
const { done } = defineProps({ name: String, init: Object, done: Function })
const emit = defineEmits(['close'])
function saved(id, f) {
  emit('close')
  if (id) done(id, f)
}
</script>

<template>
  <Editor :name="name" :init="init" @close="emit('close')" @saved="saved" />
</template>
