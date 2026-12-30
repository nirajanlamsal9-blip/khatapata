<script setup>
import { computed } from 'vue'
import Site from '@/components/public/Site.vue'
import { LEGAL } from '@/lib/legal.js'

const { page } = defineProps({ page: String })
const text = computed(() => LEGAL[page])
</script>

<template>
  <Site :title="text.title" class="legal panel">
    <h1>{{ text.title }}</h1>
    <section v-for="[heading, words] in text.parts" :key="heading">
      <h2>{{ heading }}</h2>
      <p>{{ words }}</p>
    </section>
  </Site>
</template>
