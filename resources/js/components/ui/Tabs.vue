<script setup>
/** items: [[key, label]] */
defineProps({ items: Array })
const at = defineModel()
</script>

<template>
  <div class="tabs" role="tablist">
    <button v-for="[key, label] in items" :key="key" type="button" role="tab" :aria-selected="at === key" @click="at = key">{{ label }}</button>
  </div>
</template>
