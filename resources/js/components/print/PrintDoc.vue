<script setup>
import { computed } from 'vue'
import Sheet from '@/components/print/Sheet.vue'
import Slip from '@/components/print/Slip.vue'
import { COPIES, printOf } from '@/shared/print.js'

/** What goes to the printer. Hidden on screen; put it right after a Page. */
const { p, company, o: chosen } = defineProps({ p: Object, r: Object, company: Object, o: Object, small: Boolean })
const o = computed(() => chosen ?? printOf(company))
const n = computed(() => (p.type === 'invoice' ? o.value.copies : 1))
</script>

<template>
  <article v-if="small" :class="`print on-${o.receipt}`"><Slip :p="p" :r="r" :company="company" :o="o" /></article>
  <article v-else :class="`print on-${o.paper}`">
    <Sheet v-for="(_, i) in n" :key="i" :p="p" :company="company" :o="o" :copy="n > 1 ? COPIES[i] : null" />
  </article>
</template>
