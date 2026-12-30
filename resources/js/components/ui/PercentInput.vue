<script setup>
import DecimalInput from './DecimalInput.vue'
</script>

<template>
  <DecimalInput :digits="2" :show="n => String(n / 100)" />
</template>
