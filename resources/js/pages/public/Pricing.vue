<script setup>
import { computed } from 'vue'
import PlanCards from '@/components/plans/PlanCards.vue'
import Site from '@/components/public/Site.vue'
import { Button, Icon } from '@/components/ui'
import { useApp } from '@/lib'
import { TRIAL_DAYS } from '@/shared/plans.js'
import { FAQ } from '@/lib/pricing.js'

const { me } = useApp()
const open = computed(() => me.value.signups !== false)
</script>

<template>
  <Site title="Pricing" class="price-page">
    <section class="pricing">
      <h1>Pay for what your business uses</h1>
      <p>Start with {{ TRIAL_DAYS }} days of Premium. After that, stay on Free or pick a plan. Every plan has unlimited invoices.</p>
      <PlanCards>
        <template #action="{ id: k }">
          <Button v-if="me.id" :kind="k === 'growth' ? 'primary' : ''" to="/settings/subscription">See my plan</Button>
          <Button v-else-if="open" :kind="k === 'growth' ? 'primary' : ''" to="/signup">{{ k === 'free' ? 'Start free' : 'Start free trial' }}</Button>
        </template>
      </PlanCards>
    </section>
    <section class="faq">
      <h2>Questions about price</h2>
      <div>
        <details v-for="[q, a] in FAQ" :key="q" class="panel">
          <summary>{{ q }}<Icon name="down" :size="18" /></summary>
          <p>{{ a }}</p>
        </details>
      </div>
    </section>
  </Site>
</template>
