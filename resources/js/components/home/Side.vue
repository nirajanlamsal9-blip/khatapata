<script setup>
import { Link } from '@inertiajs/vue3'
import { money, useDate } from '@/lib'

defineProps(['title', 'total', 'items', 'kind', 'empty'])
const d = useDate()
</script>

<template>
  <div class="t-side" :class="kind">
    <h3>{{ title }}</h3>
    <p class="t-total">{{ money(total) || '0.00' }}</p>
    <ul>
      <li v-for="(r, i) in items" :key="i">
        <Link :href="r.link"><span>{{ r.text }}</span><small>{{ d(r.date) }}</small></Link>
        <b>{{ money(r.amount) }}</b>
      </li>
      <li v-if="!items.length" class="none">{{ empty }}</li>
    </ul>
  </div>
</template>
