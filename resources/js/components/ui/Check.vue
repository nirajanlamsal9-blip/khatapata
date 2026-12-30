<script setup>
defineProps({ label: String, hint: null })
const on = defineModel({ type: [Boolean, Number] })
</script>

<template>
  <label class="check">
    <input type="checkbox" :checked="!!on" @change="on = $event.target.checked" />
    <span><slot name="label">{{ label }}</slot><small v-if="hint">{{ hint }}</small></span>
  </label>
</template>
