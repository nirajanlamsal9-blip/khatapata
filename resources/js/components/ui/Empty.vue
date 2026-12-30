<script setup>
defineProps({ title: String })
</script>

<template>
  <div class="empty">
    <svg width="92" height="58" viewBox="0 0 92 58" fill="none" aria-hidden="true"><path class="e1" d="M6 10h80M46 10v44" /><path class="e2" d="M16 24h18M16 36h12M58 24h18" /></svg>
    <strong>{{ title }}</strong>
    <p v-if="$slots.default"><slot /></p>
    <slot name="action" />
  </div>
</template>
