<script setup>
defineProps(['head', 'rows', 'foot'])
</script>

<template>
  <table>
    <thead>
      <tr><th v-for="(h, i) in head" :key="h" :class="{ r: i }">{{ h }}</th></tr>
    </thead>
    <tbody>
      <tr v-for="r in rows" :key="r[0]"><td v-for="(c, i) in r" :key="i" :class="{ r: i }">{{ c }}</td></tr>
    </tbody>
    <tfoot v-if="foot">
      <tr><td v-for="(c, i) in foot" :key="i" :class="{ r: i }">{{ c }}</td></tr>
    </tfoot>
  </table>
</template>
