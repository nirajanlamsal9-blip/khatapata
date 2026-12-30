<script setup>
defineProps({ at: String, title: String })
</script>

<template>
  <div class="mini panel" :class="at">
    <header v-if="title"><strong>{{ title }}</strong><slot name="side" /></header>
    <slot />
  </div>
</template>
