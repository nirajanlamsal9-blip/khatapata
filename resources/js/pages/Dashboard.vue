<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import Chart from '@/components/home/Chart.vue'
import QuickLinks from '@/components/home/QuickLinks.vue'
import Side from '@/components/home/Side.vue'
import { Button, Icon, Page, Panel } from '@/components/ui'
import { money, qtyText, rupees, useApp, useDate } from '@/lib'

const { data } = defineProps(['data'])
const { allowed, company } = useApp()
const d = useDate()
const vat = computed(() => data.vat)
const overdue = computed(() => data.overdue)
const cash = computed(() => data.cash.reduce((s, a) => s + a.balance, 0))
const cmp = computed(() => [
  ...(data.sales
    ? [
        ['Sales', data.sales, '/papers/invoice'],
        ['Purchases', data.purchase, '/papers/bill']
      ]
    : []),
  ['Received', data.receipt, '/money/receipt'],
  ['Paid out', data.payment, '/money/payment']
])
</script>

<template>
  <Page v-if="!data.cash" :title="company.name" :sub="`${data.month}, fiscal year ${data.fy}`">
    <QuickLinks />
    <p v-if="data.drafts > 0" class="note">{{ data.drafts }} papers are waiting for approval.</p>
    <Panel v-if="allowed('at:/list/tasks')" title="To do" class="todo">
      <template #action>
        <Link href="/list/tasks">All tasks</Link>
      </template>
      <ul v-if="data.tasks.length" class="rows">
        <li v-for="t in data.tasks" :key="t.id">
          <Link :href="`/list/tasks?edit=${t.id}`">{{ t.title }}</Link>
          <small>{{ t.due_date ? d(t.due_date) : 'No date' }}</small>
        </li>
      </ul>
      <p v-else class="quiet">No open tasks.</p>
    </Panel>
  </Page>
  <Page v-else :title="company.name" :sub="`${data.month}, fiscal year ${data.fy}`">
    <template v-if="data.drafts > 0 && allowed('approve')" #actions>
      <Button to="/approvals">{{ data.drafts }} waiting for approval</Button>
    </template>
    <section class="t-account panel" aria-label="Cash and bank this month">
      <header>
        <h2>Cash and bank, {{ data.month }}</h2>
        <p>In hand now <strong>{{ rupees(cash) }}</strong></p>
      </header>
      <div class="t-body">
        <Side title="Money in" :total="data.khata.in" :items="data.khata.ins" kind="in" empty="Nothing received yet this month" />
        <Side title="Money out" :total="data.khata.out" :items="data.khata.outs" kind="out" empty="Nothing paid yet this month" />
      </div>
    </section>
    <QuickLinks />
    <Panel title="Today" class="compare">
      <table>
        <thead>
          <tr>
            <th />
            <th class="r">Today</th>
            <th class="r">Yesterday</th>
            <th class="r">This month</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="[l, v, to] in cmp" :key="l">
            <td><Link :href="to">{{ l }}</Link></td>
            <td class="r"><strong>{{ v.today ? money(v.today) : '–' }}</strong></td>
            <td class="r">{{ v.yesterday ? money(v.yesterday) : '–' }}</td>
            <td class="r">{{ v.month ? money(v.month) : '–' }}</td>
          </tr>
        </tbody>
      </table>
    </Panel>
    <Panel title="Balances" class="balances">
      <ul class="rows">
        <li v-for="a in data.cash.filter(a => a.balance || a.id === data.cash[0].id)" :key="a.id">
          <Link :href="`/reports/gl-detail?account_id=${a.id}`"><Icon :name="a.kind === 'bank' ? 'bank' : 'sales'" :size="18" />{{ a.name }}</Link>
          <b :class="{ neg: a.balance < 0 }">{{ money(a.balance) || '0.00' }}</b>
        </li>
      </ul>
    </Panel>
    <Panel v-if="data.chart" :title="`Fiscal year ${data.fy}`" class="span2">
      <template v-if="allowed('report:income-statement')" #action>
        <Link href="/reports/income-statement">Income statement</Link>
      </template>
      <Chart :data="data.chart" />
    </Panel>
    <Panel title="Receivables and payables">
      <ul class="rows">
        <li><Link href="/reports/customer-ageing">Accounts receivable</Link><b>{{ money(data.receivable) }}</b></li>
        <li>
          <Link href="/papers/invoice?overdue=1">Of that, overdue</Link>
          <b :class="{ neg: overdue.amount }">{{ money(overdue.amount) || '0.00' }}</b>
        </li>
        <li><Link href="/reports/supplier-ageing">Accounts payable</Link><b>{{ money(data.payable) }}</b></li>
        <li v-if="data.cheques > 0"><Link href="/accounting/cheques">Cheques still to clear</Link><b>{{ data.cheques }}</b></li>
      </ul>
    </Panel>
    <Panel :title="`VAT, ${data.month}`">
      <template #action>
        <Link href="/reports/vat-summary">VAT summary</Link>
      </template>
      <ul class="rows">
        <li><span>Collected on sales</span><b>{{ money(vat.output) || '0.00' }}</b></li>
        <li><span>Paid on purchases</span><b>{{ money(vat.input) || '0.00' }}</b></li>
        <li class="sum">
          <span>{{ vat.net >= 0 ? 'To pay' : 'Credit to carry forward' }}</span>
          <b>{{ money(Math.abs(vat.net)) || '0.00' }}</b>
        </li>
      </ul>
    </Panel>
    <Panel title="Late invoices">
      <ul v-if="overdue.list.length" class="rows">
        <li v-for="o in overdue.list.slice(0, 3)" :key="o.id">
          <Link :href="`/paper/${o.id}`">{{ o.contact }}<small>{{ o.days }} {{ o.days === 1 ? 'day' : 'days' }} late</small></Link>
          <b>{{ money(o.due) }}</b>
        </li>
      </ul>
      <p v-else class="quiet">No customer is late.</p>
    </Panel>
    <Panel v-if="data.profit" title="Profit this year">
      <ul class="rows">
        <li><span>Sales and income</span><b>{{ money(data.profit.income) || '0.00' }}</b></li>
        <li><span>Gross profit</span><b>{{ money(data.profit.gross) || '0.00' }}</b></li>
        <li class="sum"><span>Net profit</span><b :class="{ neg: data.profit.net < 0 }">{{ money(data.profit.net) || '0.00' }}</b></li>
      </ul>
    </Panel>
    <Panel v-if="allowed('at:/list/tasks')" title="To do" class="todo">
      <template #action>
        <Link href="/list/tasks">All tasks</Link>
      </template>
      <ul v-if="data.tasks.length" class="rows">
        <li v-for="t in data.tasks" :key="t.id">
          <Link :href="`/list/tasks?edit=${t.id}`">{{ t.title }}</Link>
          <small>{{ t.due_date ? d(t.due_date) : 'No date' }}</small>
        </li>
      </ul>
      <p v-else class="quiet">No open tasks.</p>
    </Panel>
    <Panel title="Running low">
      <ul v-if="data.low.length" class="rows">
        <li v-for="p in data.low" :key="p.id">
          <Link :href="`/reports/inventory-ledger?product_id=${p.id}`">{{ p.name }}</Link>
          <b>{{ qtyText(p.qty) || 0 }} {{ p.unit }}</b>
        </li>
      </ul>
      <p v-else class="quiet">Every item is above its reorder level.</p>
    </Panel>
  </Page>
</template>
