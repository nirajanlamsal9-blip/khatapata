<script setup>
import { Icon } from '@/components/ui'

defineProps(['v'])
</script>

<template>
  <template v-if="v === 'Y'">
    <Icon name="check" :size="20" />
    <span class="sr">Yes</span>
  </template>
  <span v-else-if="v === 'N'" class="no">No</span>
  <span v-else-if="v === '?'" class="no">Not found</span>
  <template v-else>{{ v }}</template>
</template>
