<script setup>
import Icon from './Icon.vue'

defineProps({ name: String, label: String })
</script>

<template>
  <button type="button" class="icon-btn" :aria-label="label" :title="label"><Icon :name="name" /></button>
</template>
