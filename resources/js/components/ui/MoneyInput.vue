<script setup>
import DecimalInput from './DecimalInput.vue'
import { money } from '@/lib'
</script>

<template>
  <DecimalInput :digits="2" :show="money" />
</template>
