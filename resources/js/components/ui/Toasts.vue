<script setup>
import { nextTick, useTemplateRef, watch } from 'vue'
import { toasts } from '@/lib'

const box = useTemplateRef('box')
// Opened again for every message, so that it lies above any dialog.
watch(toasts, async list => {
  await nextTick()
  if (box.value.matches(':popover-open')) box.value.hidePopover()
  if (list.length) box.value.showPopover()
})
</script>

<template>
  <div ref="box" class="toasts" popover="manual" aria-live="polite">
    <div v-for="t in toasts" :key="t.id" class="toast" :class="{ bad: t.bad }">{{ t.text }}</div>
  </div>
</template>
