<script setup>
/** items: [words, value, strong?]; empty ones are left out */
defineProps({ items: Array })
</script>

<template>
  <dl>
    <template v-for="[k, v, strong] in items.filter(Boolean)" :key="k">
      <dt :class="{ sum: strong }">{{ k }}</dt>
      <dd :class="{ sum: strong }">{{ v }}</dd>
    </template>
  </dl>
</template>
