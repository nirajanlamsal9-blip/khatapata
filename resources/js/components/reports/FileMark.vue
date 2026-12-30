<script setup>
defineProps(['kind'])
</script>

<template>
  <svg class="file-mark" :class="kind" width="26" height="30" viewBox="0 0 26 30" aria-hidden="true">
    <path class="leaf" d="M4 1h12l8 8v17a3 3 0 0 1-3 3H4a3 3 0 0 1-3-3V4a3 3 0 0 1 3-3z" />
    <path class="fold" d="M16 1l8 8h-6a2 2 0 0 1-2-2z" />
    <path v-if="kind === 'pdf'" class="mark-ink" d="M7 14h11M7 18.500h11M7 23h7" />
    <path v-else class="mark-ink" d="M6.500 13.500h13v11h-13zM6.500 17.200h13M6.500 20.900h13M11.500 13.500v11" />
  </svg>
</template>
