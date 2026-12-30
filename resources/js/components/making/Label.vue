<script setup>
import Bars from '@/components/making/Bars.vue'
import { money } from '@/lib'
import { codeOf } from '@/lib/making.js'

defineProps(['p', 'o'])
</script>

<template>
  <div class="label">
    <span v-if="o.name">{{ p.name }}</span>
    <Bars :text="codeOf(p)" />
    <span>{{ codeOf(p) }}</span>
    <span v-if="o.price"><b>Rs {{ money(p.sale_rate) }}</b></span>
  </div>
</template>
