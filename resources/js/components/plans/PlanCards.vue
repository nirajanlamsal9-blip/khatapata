<script setup>
import { computed, ref } from 'vue'
import { Icon } from '@/components/ui'
import { rs } from '@/lib/plans.js'
import { INCLUDES, PLANS } from '@/shared/plans.js'

/** The plan cards, shared by the pricing page and Subscription. The slot "action" gets the id and draws the button of a card. */
defineProps({ current: String })
const year = ref(true)
const cards = computed(() => Object.entries(PLANS).map(([id, p], i, all) => ({ id, ...p, price: year.value ? p.year : p.month, before: all[i - 1]?.[1].label })))
const saved = p => (p.month && p.year ? Math.round(12 - p.year / p.month) : 0)
</script>

<template>
  <div class="plan-wrap">
    <div class="seg" role="group" aria-label="Billing">
      <button type="button" :aria-pressed="!year" @click="year = false">Monthly</button>
      <button type="button" :aria-pressed="year" @click="year = true">Yearly</button>
    </div>
    <div class="plan-cards">
      <section v-for="p in cards" :key="p.id" class="panel plan" :class="{ pick: p.id === 'growth', current: current === p.id }">
        <h3>{{ p.label }}</h3>
        <p class="plan-about">{{ p.about }}</p>
        <p class="plan-price"><strong>{{ p.price == null ? 'On request' : rs(p.price) }}</strong>{{ p.price > 0 ? ` a ${year ? 'year' : 'month'}` : '' }}<small v-if="year && saved(p) > 0">{{ saved(p) }} months free</small></p>
        <p class="plan-sub">{{ p.price > 0 && year ? `Works out at ${rs(Math.round(p.price / 12))} a month` : p.price > 0 ? 'Paid month by month' : 'For as long as you like' }}</p>
        <slot name="action" :id="p.id" />
        <p class="plan-lead">{{ p.before ? `Everything in ${p.before}, and` : 'What every plan has' }}</p>
        <ul>
          <li v-for="t in INCLUDES[p.id]" :key="t"><Icon name="check" :size="17" />{{ t }}</li>
        </ul>
      </section>
    </div>
  </div>
</template>
