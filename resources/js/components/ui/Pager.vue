<script setup>
import IconButton from './IconButton.vue'

defineProps({ total: Number, limit: Number })
const offset = defineModel('offset', { type: Number })
</script>

<template>
  <p v-if="total > 0 && total <= limit" class="pager">{{ total }} {{ total === 1 ? 'record' : 'records' }}</p>
  <div v-else-if="total > limit" class="pager">
    <span>{{ offset + 1 }}–{{ Math.min(offset + limit, total) }} of {{ total }}</span>
    <IconButton name="left" label="Previous page" :disabled="!offset" @click="offset = Math.max(0, offset - limit)" />
    <IconButton name="right" label="Next page" :disabled="offset + limit >= total" @click="offset += limit" />
  </div>
</template>
