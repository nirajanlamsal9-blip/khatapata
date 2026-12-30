<script setup>
import { computed } from 'vue'
import { inWords, money, showDate } from '@/lib'
import { label } from '@/lib/staff.js'

const { s } = defineProps(['s', 'r', 'company'])
const plus = computed(() =>
  [
    ['Basic salary', s.basic],
    ['Allowance', s.allowance],
    ['Bonus', s.bonus]
  ].filter(x => x[1])
)
const less = computed(() =>
  [
    ['SSF, your 11%', s.ssf_employee],
    ['Tax', s.tax],
    ['Advance taken back', s.advance]
  ].filter(x => x[1])
)
</script>

<template>
  <div class="payslip">
    <header>
      <div><h1>{{ company.name }}</h1><p>{{ company.address }}</p></div>
      <div class="r"><h2>Payslip</h2><p>{{ label(r.period) }} BS</p></div>
    </header>
    <section>
      <div>
        <p><strong>{{ s.name }}</strong></p>
        <p>{{ s.post }}</p>
        <p v-if="s.pan">PAN {{ s.pan }}</p>
        <p v-if="s.ssf_no">SSF no. {{ s.ssf_no }}</p>
      </div>
      <dl>
        <dt>Number</dt>
        <dd>{{ r.number }}</dd>
        <dt>Date</dt>
        <dd>{{ showDate(r.date, 'BS') }} BS</dd>
        <dt>Days paid</dt>
        <dd>{{ s.employed - s.absent_halves / 2 }} of {{ s.days }}</dd>
        <template v-if="s.bank_account">
          <dt>Bank account</dt>
          <dd>{{ s.bank_name }} {{ s.bank_account }}</dd>
        </template>
      </dl>
    </section>
    <section class="two">
      <table>
        <thead>
          <tr><th>Earned</th><th class="r">Rs</th></tr>
        </thead>
        <tbody>
          <tr v-for="[l, v] in plus" :key="l"><td>{{ l }}</td><td class="r">{{ money(v) }}</td></tr>
          <tr>
            <td><strong>Total</strong></td>
            <td class="r"><strong>{{ money(s.gross) || '0.00' }}</strong></td>
          </tr>
        </tbody>
      </table>
      <table>
        <thead>
          <tr><th>Taken off</th><th class="r">Rs</th></tr>
        </thead>
        <tbody>
          <tr v-for="[l, v] in less" :key="l"><td>{{ l }}</td><td class="r">{{ money(v) }}</td></tr>
          <tr>
            <td><strong>Total</strong></td>
            <td class="r"><strong>{{ money(s.gross - s.net) || '0.00' }}</strong></td>
          </tr>
        </tbody>
      </table>
    </section>
    <section>
      <div>
        <p>{{ inWords(s.net) }}</p>
        <p v-if="s.ssf_employer > 0">The business also pays Rs {{ money(s.ssf_employer) }} to your SSF account.</p>
      </div>
      <dl>
        <dt><strong>You receive</strong></dt>
        <dd><strong>Rs {{ money(s.net) }}</strong></dd>
      </dl>
    </section>
    <footer><p>Employee</p><p>For {{ company.name }}</p></footer>
  </div>
</template>
