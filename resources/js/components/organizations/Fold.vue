<script setup>
import { Icon } from '@/components/ui'

defineProps(['title'])
</script>

<template>
  <details class="fold">
    <summary>{{ title }}<Icon name="down" :size="18" /></summary>
    <div><slot /></div>
  </details>
</template>
