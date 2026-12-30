<script setup>
import DecimalInput from './DecimalInput.vue'
import { qtyText } from '@/lib'
</script>

<template>
  <DecimalInput :digits="3" :show="qtyText" />
</template>
