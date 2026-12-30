<script setup>
import { blocks } from './chat.js'
import Pieces from './Pieces.vue'

/** One answer of the helper. */
defineProps({ text: String })
</script>

<template>
  <template v-for="([kind, x], i) in blocks(text)" :key="i">
    <p v-if="kind === 'p'"><Pieces :text="x" /></p>
    <component :is="kind" v-else>
      <li v-for="(line, j) in x" :key="j"><Pieces :text="line" /></li>
    </component>
  </template>
</template>
