<script setup>
defineProps(['v', 'k'])
</script>

<template>
  <span class="fx-meter" :class="k || ''"><i :style="{ width: v + '%' }" /></span>
</template>
