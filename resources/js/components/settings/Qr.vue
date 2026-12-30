<script setup>
import { computed } from 'vue'
import qrcode from 'qrcode-generator'

const { text } = defineProps({ text: String })
const code = computed(() => {
  const q = qrcode(0, 'M')
  q.addData(text)
  q.make()
  const n = q.getModuleCount()
  let d = ''
  for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) if (q.isDark(y, x)) d += `M${x + 4} ${y + 4}h1v1h-1z`
  return { n: n + 8, d }
})
</script>

<template>
  <svg class="qr" :viewBox="`0 0 ${code.n} ${code.n}`" role="img" aria-label="QR code for your authenticator app">
    <rect :width="code.n" :height="code.n" fill="#fff" />
    <path :d="code.d" fill="#000" />
  </svg>
</template>
