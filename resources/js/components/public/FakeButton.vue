<script setup>
defineProps({ soft: Boolean })
</script>

<template>
  <span class="fx-btn" :class="{ soft }"><slot /></span>
</template>
