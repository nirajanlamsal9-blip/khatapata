<script setup>
defineProps(['items'])
</script>

<template>
  <dl class="figures">
    <div v-for="[l, v, c] in items" :key="l"><dt>{{ l }}</dt><dd :class="c">{{ v }}</dd></div>
  </dl>
</template>
