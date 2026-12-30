<script setup>
import { computed, ref } from 'vue'
import { Button, Field, Modal, MoneyInput } from '@/components/ui'
import { money, useAction } from '@/lib'
import { WAYS, newKey } from '@/lib/pos.js'
import { WAY } from '@/lib/print.js'

/** Takes the money for a bill. sell(payment) saves the sale and shows the receipt. */
const { total, who, accounts, sell } = defineProps({ total: Number, who: Object, accounts: Array, sell: Function })
const emit = defineEmits(['close', 'customer'])
const key = newKey() // the same sale sent twice counts once
const way = ref('cash')
const split = ref(null)
const given = ref(total)
const acc = ref({})
const [go, busy] = useAction()
const credit = computed(() => way.value === 'credit')
const into = w => {
  const g = w === 'cash' ? 'cash' : 'bank',
    list = accounts.filter(a => a.subtype === g)
  return { list, id: acc.value[w] ?? (['esewa', 'khalti'].includes(w) ? list.find(a => new RegExp(`${w}|wallet`, 'i').test(a.name)) : null)?.id ?? list[0]?.id }
}
const parts = computed(() => (split.value ? WAYS.filter(w => split.value[w] > 0).map(w => [w, split.value[w]]) : credit.value ? [] : [[way.value, total]]))
const paid = computed(() => parts.value.reduce((s, x) => s + x[1], 0))
const left = computed(() => total - paid.value)
const short = computed(() => !split.value && way.value === 'cash' && given.value < total)
const noOne = computed(() => left.value > 0 && !who)
const notes = computed(() => [...new Set([total, ...[5000, 10000, 50000, 100000].map(n => Math.ceil(total / n) * n)])].slice(0, 5))
const save = () => {
  go(async () => {
    const pays = parts.value.map(([method, amount]) => {
      const account_id = into(method).id
      if (!account_id) throw new Error(`Add a ${method === 'cash' ? 'cash' : 'bank'} account first`)
      return { method, amount, account_id }
    })
    await sell({ key, pays, tendered: !split.value && way.value === 'cash' ? given.value : null })
  })
}
</script>

<template>
  <Modal title="Payment" @close="emit('close')">
    <form @submit.prevent="save">
      <div class="big-sum">
        <span>To pay<small v-if="who" class="block">{{ who.name }}</small></span>
        <strong>{{ money(total) }}</strong>
      </div>
      <div v-if="split" class="split">
        <div v-for="(w, i) in WAYS" :key="w">
          <label :for="`pay-${w}`">{{ WAY[w] }}</label>
          <select v-if="into(w).list.length > 1" :aria-label="`${WAY[w]} goes into`" :value="into(w).id" @change="acc = { ...acc, [w]: +$event.target.value }">
            <option v-for="a in into(w).list" :key="a.id" :value="a.id">{{ a.name }}</option>
          </select>
          <small v-else>{{ into(w).list[0]?.name }}</small>
          <MoneyInput v-focus="i === 0" :model-value="split[w] || 0" :id="`pay-${w}`" @update:model-value="split = { ...split, [w]: $event }" />
          <button v-if="left > 0" type="button" class="link" @click="split = { ...split, [w]: (split[w] || 0) + left }">Rest</button>
          <span v-else />
        </div>
      </div>
      <template v-else>
        <div class="pay-ways" role="group" aria-label="How they pay">
          <button v-for="k in [...WAYS, 'credit']" :key="k" type="button" :aria-pressed="way === k" @click="way = k">{{ WAY[k] }}</button>
        </div>
        <template v-if="way === 'cash'">
          <Field label="Cash received"><MoneyInput v-model="given" v-focus /></Field>
          <div class="chips">
            <button v-for="n in notes" :key="n" type="button" :aria-pressed="given === n" @click="given = n">{{ n === total ? 'Exact' : money(n).replace('.00', '') }}</button>
          </div>
        </template>
        <div v-if="!credit" class="goes">
          <span>Goes into</span>
          <select v-if="into(way).list.length > 1" :aria-label="`${WAY[way]} goes into`" :value="into(way).id" @change="acc = { ...acc, [way]: +$event.target.value }">
            <option v-for="a in into(way).list" :key="a.id" :value="a.id">{{ a.name }}</option>
          </select>
          <small v-else>{{ into(way).list[0]?.name }}</small>
        </div>
      </template>
      <button type="button" class="link" @click="split = split ? null : { [credit ? 'cash' : way]: total }">{{ split ? 'Use one way of paying' : 'Split between ways of paying' }}</button>
      <div class="big-sum" :class="{ short: short || left < 0 || noOne }">
        <span>{{ left < 0 ? 'Too much' : left > 0 ? 'Stays on credit' : short ? 'Still short' : 'Change to give' }}</span>
        <strong>{{ money(left ? Math.abs(left) : Math.abs((!split && way === 'cash' ? given : total) - total)) || '0.00' }}</strong>
      </div>
      <p v-if="noOne" class="note bad">Credit needs a customer’s name. <button type="button" class="link" @click="emit('customer')">Pick a customer</button></p>
      <footer>
        <Button @click="emit('close')">Go back</Button>
        <Button type="submit" kind="primary" :busy="busy" :disabled="short || left < 0 || noOne">Finish sale</Button>
      </footer>
    </form>
  </Modal>
</template>
