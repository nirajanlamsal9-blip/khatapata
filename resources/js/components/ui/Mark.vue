<script setup>
defineProps({ size: { type: Number, default: 30 } })
</script>

<template>
  <img src="/icon.svg" :width="size" :height="size" alt="" class="mark" />
</template>
