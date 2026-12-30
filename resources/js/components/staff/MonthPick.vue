<script setup>
import { label, months } from '@/lib/staff.js'

const month = defineModel({ type: String })
</script>

<template>
  <select aria-label="Month" v-model="month">
    <option v-for="p in months()" :key="p" :value="p">{{ label(p) }}</option>
  </select>
</template>
