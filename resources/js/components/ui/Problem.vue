<script setup>
import Button from './Button.vue'

defineProps({ error: Object, retry: Function })
</script>

<template>
  <div class="empty">
    <strong>{{ error.message }}</strong>
    <Button v-if="retry" @click="retry">Try again</Button>
  </div>
</template>
