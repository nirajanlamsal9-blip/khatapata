<script setup>
import { Link } from '@inertiajs/vue3'
import { money, useApp } from '@/lib'

/** Totals of the cheques received or issued. type: receipt or payment */
defineProps({ title: String, sum: Object, type: String })
const emit = defineEmits(['open'])
const { allowed } = useApp()
</script>

<template>
  <section class="panel cheque-side">
    <p class="t-total" :class="type === 'receipt' ? 'pos' : 'out-ink'">{{ money(sum.amount) || '0.00' }}</p>
    <p><strong>{{ sum.count }}</strong> {{ sum.count === 1 ? title.replace('cheques', 'cheque') : title }}{{ sum.pending > 0 ? `, ${sum.pending} still to clear` : '' }}</p>
    <footer>
      <button type="button" class="link" @click="emit('open')">View all</button>
      <Link v-if="allowed('accounting.write')" :href="`/money/${type}/new?method=cheque`">Add new</Link>
    </footer>
  </section>
</template>
