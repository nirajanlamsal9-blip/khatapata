<script setup>
import { onBeforeUnmount, onMounted, useTemplateRef } from 'vue'

/** Panel that floats above everything, dialogs included, next to its anchor. */
const { anchor, width, align } = defineProps({ anchor: Object, width: [Number, String], align: { type: String, default: 'left' } })
const emit = defineEmits(['close'])
const pop = useTemplateRef('pop')

function place() {
  const el = pop.value
  if (!el || !anchor) return
  const r = anchor.getBoundingClientRect(), h = el.offsetHeight
  if (width !== 'auto') el.style.width = (width || Math.max(r.width, 220)) + 'px'
  const below = innerHeight - r.bottom > h + 12 || r.top < h
  el.style.top = Math.max(8, Math.min(below ? r.bottom + 6 : r.top - h - 6, innerHeight - h - 8)) + 'px'
  el.style.left = Math.max(8, Math.min(align === 'right' ? r.right - el.offsetWidth : r.left, innerWidth - el.offsetWidth - 8)) + 'px'
}
const away = e => !pop.value.contains(e.target) && !anchor.contains(e.target) && emit('close')
const close = () => emit('close')
function scroll(e) {
  if (pop.value.contains(e.target)) return
  const r = anchor.getBoundingClientRect()
  if (r.bottom < 0 || r.top > innerHeight) emit('close')
  else place()
}

let watcher
onMounted(() => {
  pop.value.showPopover()
  place()
  watcher = new ResizeObserver(place)
  watcher.observe(pop.value)
  document.addEventListener('pointerdown', away, true)
  addEventListener('scroll', scroll, true)
  addEventListener('resize', close)
})
onBeforeUnmount(() => {
  watcher.disconnect()
  document.removeEventListener('pointerdown', away, true)
  removeEventListener('scroll', scroll, true)
  removeEventListener('resize', close)
})
</script>

<template>
  <div ref="pop" popover="manual" class="pop"><slot /></div>
</template>
