<script setup>
import { computed } from 'vue'
import { encode } from '@/shared/barcode.js'

const { text } = defineProps({ text: String })
const d = computed(() => {
  const b = encode(text)
  if (!b) return null
  let p = ''
  for (const m of b.matchAll(/1+/g)) p += `M${m.index + 10} 0h${m[0].length}v40h-${m[0].length}z`
  return { w: b.length + 20, p }
})
</script>

<template>
  <svg v-if="d" :viewBox="`0 0 ${d.w} 40`" preserveAspectRatio="none" shape-rendering="crispEdges" role="img" :aria-label="`Barcode ${text}`">
    <rect :width="d.w" height="40" fill="#fff" />
    <path :d="d.p" fill="#000" />
  </svg>
</template>
