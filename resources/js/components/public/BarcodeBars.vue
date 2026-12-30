<script setup>
import { CODE } from '@/lib/features.js'

const { h = 34 } = defineProps(['h'])
</script>

<template>
  <svg class="fx-code" viewBox="0 0 40 1" preserveAspectRatio="none" :height="h"><path :d="CODE" /></svg>
</template>
