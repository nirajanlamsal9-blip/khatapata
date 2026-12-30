<script setup>
import { Toasts } from '@/components/ui'
</script>

<template>
  <div class="glow" aria-hidden="true" />
  <slot />
  <Toasts />
</template>
