<script setup>
import { computed, ref } from 'vue'
import { Button, DateInput, Field, Modal, MoneyInput } from '@/components/ui'
import { addDays, send, todayAd, useAction, useDate } from '@/lib'
import { WAYS } from '@/lib/subscriptions.js'
import { LENGTHS, periodEnd, usualPrice } from '@/shared/billing.js'
import { PLANS } from '@/shared/plans.js'

const { c } = defineProps(['c'])
const emit = defineEmits(['close', 'saved'])
const today = todayAd()
const d = useDate()
const [go, busy] = useAction()
const first = computed(() => c.wanted_plan ?? (c.plan === 'free' ? 'growth' : c.plan))
const startOf = plan => (c.plan === plan && c.paid_until && c.paid_until >= today ? addDays(c.paid_until, 1) : today)
const f = ref({
  plan: first.value,
  months: 12,
  from: startOf(first.value),
  to: periodEnd(startOf(first.value), 12),
  amount: usualPrice(PLANS[first.value], 12),
  method: 'esewa',
  note: ''
})
const pick = (plan, months, from = startOf(plan)) =>
  (f.value = { ...f.value, plan, months, from, to: periodEnd(from, months), amount: f.value.method === 'free' ? 0 : usualPrice(PLANS[plan], months) })
function payBy(method) {
  f.value = { ...f.value, method, amount: method === 'free' ? 0 : f.value.amount || usualPrice(PLANS[f.value.plan], f.value.months || 1) }
}
async function save() {
  const { plan, from, to, amount, method, note } = f.value
  await send(`/platform/companies/${c.id}/payments`, 'post', { plan, from_date: from, to_date: to, amount, method, note })
  emit('saved')
}
</script>

<template>
  <Modal :title="`${c.plan === 'free' ? 'Start a plan for' : 'Renew'} ${c.name}`" @close="emit('close')">
    <form @submit.prevent="go(save, `${PLANS[f.plan].label} is on until ${d(f.to, true)}`)">
      <p v-if="c.wanted_plan" class="note">{{ c.owner }} asked for {{ PLANS[c.wanted_plan].label }}.</p>
      <div class="field">
        <span>Plan</span>
        <div class="seg wide" role="group" aria-label="Plan">
          <button
            v-for="[k, p] in Object.entries(PLANS).filter(([k]) => k !== 'free')"
            :key="k"
            type="button"
            :aria-pressed="f.plan === k"
            @click="pick(k, f.months || 12)"
          >{{ p.label }}</button>
        </div>
      </div>
      <div class="field">
        <span>For how long</span>
        <div class="chips" role="group" aria-label="For how long">
          <button v-for="[n, l] in LENGTHS" :key="n" type="button" :aria-pressed="f.months === n" @click="pick(f.plan, n, f.from)">{{ l }}</button>
        </div>
      </div>
      <div class="grid">
        <div class="field">
          <span>Starts</span>
          <DateInput :model-value="f.from" label="Starts" @update:model-value="f = { ...f, from: $event, to: f.months ? periodEnd($event, f.months) : f.to }" />
        </div>
        <div class="field">
          <span>Last day</span>
          <DateInput :model-value="f.to" label="Last day" @update:model-value="f = { ...f, to: $event, months: 0 }" />
        </div>
        <Field label="Paid by">
          <select :value="f.method" @change="payBy($event.target.value)"><option v-for="[k, l] in Object.entries(WAYS)" :key="k" :value="k">{{ l }}</option></select>
        </Field>
        <Field label="Amount received"><MoneyInput v-model="f.amount" :disabled="f.method === 'free'" /></Field>
      </div>
      <Field label="Note" hint="A transaction number or anything to remember. Only you see it.">
        <input v-model="f.note" maxlength="200" />
      </Field>
      <footer><Button @click="emit('close')">Discard</Button><Button type="submit" kind="primary" :busy="busy">Save payment</Button></footer>
    </form>
  </Modal>
</template>
