<script setup>
import { computed, ref } from 'vue'
import ExportButton from '@/components/reports/ExportButton.vue'
import { Button, Empty, Panel, Table } from '@/components/ui'
import { adToBs, bsMonthRange, fiscalYear, money, parts, rupees, send, showDate, store, todayAd, useAction, useApp } from '@/lib'
import { STATE, WAYS, endOf, left, stateOf } from '@/lib/subscriptions.js'
import { PLANS } from '@/shared/plans.js'

const { rows } = defineProps({ rows: Array })
const emit = defineEmits(['open', 'renew'])
const { dateMode } = useApp()
const today = todayAd()
const show = ref(store.get('subs-show', 'all'))
const [go, busy] = useAction()
const pick = k => {
  show.value = k
  store.set('subs-show', k)
}
const paid = computed(() =>
  rows.flatMap(c => c.payments.filter(p => !p.cancelled).map(p => ({ ...p, day: new Date(p.created_at + 345 * 6e4).toISOString().slice(0, 10) })))
)
const [y, m] = parts(adToBs(today))
const month = bsMonthRange(y, m)
const fy = fiscalYear(today)
const sum = (a, b) => paid.value.filter(p => p.day >= a && p.day <= b).reduce((s, p) => s + p.amount, 0)
const others = computed(() => rows.filter(c => !c.mine))
const n = k => others.value.filter(c => stateOf(c) === k).length
const asked = computed(() => others.value.filter(c => c.wanted_plan))
const list = computed(() => (show.value === 'all' ? rows : rows.filter(c => stateOf(c) === show.value)))
const lastPaid = c => c.payments.find(p => !p.cancelled)
const cols = [
  { key: 'name', label: 'Business', text: c => `${c.name} ${c.owner}` },
  { key: 'plan', label: 'Plan', text: c => (c.mine ? 'Yours' : c.plan === 'free' ? (stateOf(c) === 'trial' ? 'Premium trial' : 'Free') : PLANS[c.plan].label) },
  { key: 'state', label: 'State', text: c => (c.mine ? 'Always on' : STATE[stateOf(c)][0]) },
  { key: 'ends', label: 'Last day', text: c => (lastDay(c) ? `${showDate(lastDay(c), dateMode.value)} ${left(c)}` : c.plan !== 'free' && !c.mine ? 'No end' : '–') },
  { key: 'last', label: 'Last payment', type: 'money', value: c => lastPaid(c)?.amount ?? null }
]
const lastDay = c => (c.mine ? null : endOf(c))
</script>

<template>
  <dl class="facts panel sub-sums">
    <div><dt>Paying now</dt><dd>{{ n('paid') + n('soon') }}</dd></div>
    <div><dt>On trial</dt><dd>{{ n('trial') }}</dd></div>
    <div><dt>Received this month</dt><dd>{{ rupees(sum(month.start, month.end)) }}</dd></div>
    <div><dt>Received in {{ fy.label }}</dt><dd>{{ rupees(sum(fy.start, fy.end)) }}</dd></div>
  </dl>
  <Panel v-if="asked.length > 0" title="Asked for a plan">
    <ul class="rows">
      <li v-for="c in asked" :key="c.id">
        <span>{{ c.name }} wants {{ PLANS[c.wanted_plan].label }}<small>{{ c.owner }}{{ c.phone ? `, ${c.phone}` : '' }}</small></span>
        <span class="inline">
          <Button kind="small primary" @click="emit('renew', c)">Record payment</Button>
          <Button kind="small" :busy="busy" @click="go(() => send(`/platform/companies/${c.id}/no-request`))">Remove request</Button>
        </span>
      </li>
    </ul>
  </Panel>
  <Panel>
    <div class="sub-bar">
      <div class="chips" role="group" aria-label="Show">
        <button
          v-for="[k, l, c] in [['all', 'All', rows.length], ...['paid', 'soon', 'ended', 'trial', 'free', 'paused'].map(k => [k, STATE[k][0], n(k)])]"
          :key="k"
          type="button"
          :aria-pressed="show === k"
          @click="pick(k)"
        >{{ l }} ({{ c }})</button>
      </div>
      <ExportButton name="Subscriptions" org="Khatapataapp" :columns="cols" :rows="list" />
    </div>
    <Table :rows="list" :columns="[...cols, { key: 'x', label: '' }]">
      <template #name="{ row: c }"><button type="button" class="link" @click="emit('open', c)">{{ c.name }}</button><small class="block">{{ c.owner }}</small></template>
      <template #state="{ row: c }"><template v-if="c.mine">Always on</template><span v-else class="status" :class="STATE[stateOf(c)][1]">{{ STATE[stateOf(c)][0] }}</span></template>
      <template #ends="{ row: c }"><template v-if="lastDay(c)">{{ showDate(lastDay(c), dateMode) }}<small class="block">{{ left(c) }}</small></template><template v-else>{{ c.plan !== 'free' && !c.mine ? 'No end' : '–' }}</template></template>
      <template #last="{ row: c }"><template v-if="lastPaid(c)">{{ money(lastPaid(c).amount) || '0.00' }}<small class="block">{{ WAYS[lastPaid(c).method] }}</small></template><template v-else>–</template></template>
      <template #x="{ row: c }">
        <Button v-if="!c.mine" :kind="['soon', 'ended'].includes(stateOf(c)) ? 'small primary' : 'small'" @click="emit('renew', c)">{{ c.plan === 'free' ? 'Start plan' : 'Renew' }}</Button>
      </template>
      <template #empty>
        <Empty title="Nobody here" />
      </template>
    </Table>
  </Panel>
</template>
