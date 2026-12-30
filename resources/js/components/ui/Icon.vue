<script setup>
import { ICONS } from './icons.js'

defineProps({ name: String, size: { type: Number, default: 20 } })
</script>

<template>
  <svg class="icon" :width="size" :height="size" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path :d="ICONS[name]" /></svg>
</template>
