<script setup>
import { computed, ref } from 'vue'
import { MoneyInput } from '@/components/ui'
import { money } from '@/lib'
import { EVENTS } from '@/lib/landing.js'

const k = ref('sell')
const amount = ref(1000000)
const e = computed(() => EVENTS.find(x => x[0] === k.value))
const rows = computed(() => e.value[3](amount.value))
const sum = i => rows.value.reduce((s, r) => s + r[i], 0)
</script>

<template>
  <section class="live panel" aria-label="Try double entry">
    <div class="seg wide" role="group" aria-label="What happened">
      <button v-for="[id, l] in EVENTS" :key="id" type="button" :aria-pressed="k === id" @click="k = id">{{ l }}</button>
    </div>
    <div class="live-ask">
      <p>{{ e[2] }}</p>
      <label>
        <span>Rs</span>
        <MoneyInput :model-value="amount" aria-label="Amount in rupees" @update:model-value="amount = Math.min($event, 1e12)" />
      </label>
    </div>
    <table>
      <thead>
        <tr><th>Account</th><th class="r">Debit</th><th class="r">Credit</th></tr>
      </thead>
      <tbody :key="k">
        <tr v-for="r in rows" :key="r[0]">
          <td>{{ r[0] }}</td>
          <td class="r">{{ r[1] ? money(r[1]) : '' }}</td>
          <td class="r">{{ r[2] ? money(r[2]) : '' }}</td>
        </tr>
      </tbody>
      <tfoot>
        <tr><td>Both sides agree</td><td class="r">{{ money(sum(1)) }}</td><td class="r">{{ money(sum(2)) }}</td></tr>
      </tfoot>
    </table>
  </section>
</template>
