<script setup>
defineProps({ label: String, hint: null })
</script>

<template>
  <label class="field">
    <span><slot name="label">{{ label }}</slot></span>
    <slot />
    <small v-if="hint || $slots.hint"><slot name="hint">{{ hint }}</slot></small>
  </label>
</template>
