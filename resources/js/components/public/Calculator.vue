<script setup>
import { computed, ref } from 'vue'
import { Check, Field } from '@/components/ui'
import { rs } from '@/lib/compare.js'
import { NEEDS, VENDORS, cheapest } from '@/shared/compare.js'

const f = ref({ people: 3, items: 400, parties: 150, years: 1, needs: ['stock', 'pos'] })
const num = k => e => (f.value = { ...f.value, [k]: Math.max(k === 'people' ? 1 : 0, Math.min(1e6, parseInt(e.target.value) || 0)) })
const rows = computed(() => VENDORS.map(v => ({ v, fit: cheapest(v, f.value) })).sort((a, b) => (a.fit?.cost ?? Infinity) - (b.fit?.cost ?? Infinity)))
const max = computed(() => Math.max(1, ...rows.value.map(r => r.fit?.cost ?? 0)))
</script>

<template>
  <section>
    <h2>What would your business pay?</h2>
    <p>Tell us what you need. Each line is the cheapest plan on that company’s price page that covers it.</p>
    <div class="need-form panel">
      <form @submit.prevent>
        <div class="grid">
          <Field label="People who log in"><input type="number" min="1" :value="f.people || ''" @input="num('people')($event)" /></Field>
          <Field label="Items you sell"><input type="number" min="0" :value="f.items" @input="num('items')($event)" /></Field>
        </div>
        <Field label="Customers and suppliers"><input type="number" min="0" :value="f.parties" @input="num('parties')($event)" /></Field>
        <div>
          <Check
            v-for="[k, l] in NEEDS"
            :key="k"
            :model-value="f.needs.includes(k)"
            :label="l"
            @update:model-value="f = { ...f, needs: $event ? [...f.needs, k] : f.needs.filter(x => x !== k) }"
          />
        </div>
        <div class="seg" role="group" aria-label="Pay for">
          <button v-for="[y, l] in [[1, 'One year'], [3, 'Three years']]" :key="y" type="button" :aria-pressed="f.years === y" @click="f = { ...f, years: y }">{{ l }}</button>
        </div>
      </form>
      <ul class="fit" aria-live="polite">
        <li v-for="{ v, fit } in rows" :key="v.id" :class="{ ours: v.ours }">
          <strong>{{ v.name }}</strong>
          <b>{{ fit ? rs(fit.cost) : '–' }}</b>
          <template v-if="fit">
            <i><u :style="{ width: `${fit.cost / max * 100}%` }" /></i>
            <small>{{ fit.plan.name }} plan</small>
            <small>{{ [f.years === 3 ? 'for three years' : 'a year', v.extra].filter(Boolean).join(', ') }}</small>
          </template>
          <small v-else class="none">No plan on their price page lists all of this. Ask them.</small>
        </li>
      </ul>
    </div>
  </section>
</template>
