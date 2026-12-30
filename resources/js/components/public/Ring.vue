<script setup>
const { parts } = defineProps(['parts'])
const before = i => parts.slice(0, i).reduce((s, x) => s + x[1], 0)
</script>

<template>
  <svg class="fx-ring" viewBox="0 0 42 42">
    <circle
      v-for="([c, p], i) in parts"
      :key="c"
      cx="21"
      cy="21"
      r="15.915"
      fill="none"
      :stroke="c"
      stroke-width="6.500"
      :stroke-dasharray="`${p - 1} ${101 - p}`"
      :stroke-dashoffset="25 - before(i)"
    />
  </svg>
</template>
