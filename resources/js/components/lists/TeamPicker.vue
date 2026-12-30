<script setup>
import { useLoad } from '@/lib'

/** Someone on the team. */
const person = defineModel()
const { data } = useLoad('/team-names')
</script>

<template>
  <select v-model="person">
    <option :value="null">Nobody</option>
    <option v-for="u in data" :key="u.id" :value="u.id">{{ u.name }}</option>
  </select>
</template>
