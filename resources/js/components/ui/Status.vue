<script setup>
import { STATUS } from './statuses.js'

defineProps({ of: String })
</script>

<template>
  <span class="status" :class="STATUS[of]?.[1]">{{ STATUS[of]?.[0] ?? of }}</span>
</template>
