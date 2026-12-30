<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import ExportButton from '@/components/reports/ExportButton.vue'
import Payslip from '@/components/staff/Payslip.vue'
import { Ask, Button, DateInput, Field, Icon, Modal, MoneyInput, Page, Panel, Status, Table } from '@/components/ui'
import { money, rupees, toast, todayAd, useAction, useApp, useCompanyApi, useDate } from '@/lib'
import { label, stateOf } from '@/lib/staff.js'
import { FIRST_TAX_YEAR } from '@/shared/payroll.js'

const { payroll: r, accounts } = defineProps(['payroll', 'accounts'])
const { allowed, company } = useApp()
const call = useCompanyApi()
const d = useDate()
const [go, busy] = useAction()
const typed = ref({}) // what was typed and not saved yet, by employee
const ask = ref(null)
const pay = ref(null)
const one = ref(null)
const draft = computed(() => r.status === 'draft')
const dirty = computed(() => Object.keys(typed.value).length > 0)
const sum = k => r.slips.reduce((s, x) => s + x[k], 0)
/** What a box shows: the typed figure, or else the saved one. A tax of null means "work it out". */
const val = (s, k) => (typed.value[s.employee_id]?.[k] !== undefined ? typed.value[s.employee_id][k] : k === 'tax' ? (s.tax_manual ? s.tax : null) : s[k])
const put = (s, x) => (typed.value = { ...typed.value, [s.employee_id]: { ...typed.value[s.employee_id], ...x } })
const save = async date => {
  await call(`/payroll/${r.id}`, {
    method: 'PUT',
    body: {
      date: date ?? r.date,
      slips: r.slips.map(s => ({ employee_id: s.employee_id, bonus: val(s, 'bonus'), advance: val(s, 'advance'), tax: val(s, 'tax') }))
    }
  })
  typed.value = {}
}
const cash = computed(() => accounts.rows.filter(a => ['cash', 'bank'].includes(a.subtype)))
const bank = computed(() => cash.value.find(a => a.subtype === 'bank') ?? cash.value[0])
const print = s => {
  one.value = s
  setTimeout(() => window.print(), 300)
}
const early = computed(() => (+r.period.slice(5) < 4 ? +r.period.slice(0, 4) - 1 < FIRST_TAX_YEAR : +r.period.slice(0, 4) < FIRST_TAX_YEAR))
const cols = [
  { key: 'name', label: 'Employee' },
  { key: 'basic', label: 'Basic', type: 'money' },
  { key: 'allowance', label: 'Allowance', type: 'money' },
  { key: 'bonus', label: 'Bonus', type: 'money' },
  { key: 'gross', label: 'Salary', type: 'money' },
  { key: 'ssf_employee', label: 'SSF 11%', type: 'money' },
  { key: 'tax', label: 'Tax', type: 'money' },
  { key: 'advance', label: 'Advance taken back', type: 'money' },
  { key: 'net', label: 'To pay', type: 'money' },
  { key: 'ssf_employer', label: 'SSF from you, 20%', type: 'money' }
]
const remove = async () => {
  await call(`/payroll/${r.id}`, { method: 'DELETE' })
}
const cancel = async reason => {
  await call(`/payroll/${r.id}/void`, { method: 'POST', body: { reason } })
  ask.value = null
  toast('Cancelled')
}
async function record() {
  await call(`/payroll/${r.id}/pay`, { method: 'POST', body: { date: pay.value.date, account_id: pay.value.account_id ?? bank.value?.id } })
  pay.value = null
}
</script>

<template>
  <Page :title="`Salaries for ${label(r.period)}`">
    <template #sub>{{ r.number ?? 'Draft' }} <Status :of="stateOf(r)" /></template>
    <template #actions>
      <ExportButton :name="`Salaries ${r.period}`" :columns="cols" :rows="r.slips" />
      <template v-if="draft">
        <Button icon="bin" @click="ask = 'delete'">Delete draft</Button>
        <Button :busy="busy" @click="go(() => save(), 'Worked out again')">{{ dirty ? 'Save and work out again' : 'Read attendance again' }}</Button>
        <Button
          v-if="allowed('approve')"
          kind="primary"
          icon="check"
          :busy="busy"
          :disabled="dirty"
          @click="go(() => call(`/payroll/${r.id}/approve`, { method: 'POST' }), 'Payroll approved')"
        >Approve</Button>
      </template>
      <template v-if="r.status === 'approved'">
        <Button v-if="allowed('approve')" @click="ask = 'void'">{{ r.pay_journal_id ? 'Cancel payment' : 'Cancel payroll' }}</Button>
        <Button icon="print" @click="print(null)">Print payslips</Button>
        <Button v-if="!r.pay_journal_id" kind="primary" @click="pay = { account_id: null, date: r.date > todayAd() ? r.date : todayAd() }">Pay salaries</Button>
      </template>
    </template>
    <p v-if="r.void_reason" class="note bad">Cancelled: {{ r.void_reason }}</p>
    <Panel>
      <dl class="facts">
        <div><dt>Salaries</dt><dd>{{ rupees(sum('gross')) }}</dd></div>
        <div><dt>SSF from the business</dt><dd>{{ rupees(sum('ssf_employer')) }}</dd></div>
        <div><dt>Full cost to you</dt><dd>{{ rupees(sum('gross') + sum('ssf_employer')) }}</dd></div>
        <div><dt>To pay staff</dt><dd>{{ rupees(sum('net')) }}</dd></div>
        <div>
          <dt>{{ r.paid_on ? 'Paid on' : 'Entry date' }}</dt>
          <dd>
            <DateInput v-if="draft" :model-value="r.date" label="Entry date" @update:model-value="go(() => save($event))" />
            <template v-else>{{ d(r.paid_on ?? r.date, true) }}</template>
          </dd>
        </div>
      </dl>
    </Panel>
    <Panel class="salary">
      <Table
        :rows="r.slips.map(s => ({ ...s, id: s.employee_id }))"
        :columns="[...cols, ...(r.status === 'approved' ? [{ key: 'x', label: '' }] : [])]"
        :totals="Object.fromEntries(['basic', 'allowance', 'bonus', 'gross', 'ssf_employee', 'tax', 'advance', 'net', 'ssf_employer'].map(k => [k, sum(k)]))"
      >
        <template #name="{ row: s }">{{ s.name }}<small class="block">{{ s.employed < s.days || s.absent_halves ? `Paid ${s.employed - s.absent_halves / 2} of ${s.days} days` : s.post }}</small></template>
        <template v-if="draft" #bonus="{ row: s }"><MoneyInput :model-value="val(s, 'bonus')" :aria-label="`Bonus for ${s.name}`" @update:model-value="put(s, { bonus: $event })" /></template>
        <template v-if="draft" #tax="{ row: s }">
          <MoneyInput :model-value="val(s, 'tax') ?? s.tax_auto" :aria-label="`Tax for ${s.name}`" @update:model-value="put(s, { tax: $event })" />
          <button v-if="val(s, 'tax') != null && val(s, 'tax') !== s.tax_auto" type="button" class="link" @click="put(s, { tax: null })">Use {{ money(s.tax_auto) || '0.00' }}</button>
        </template>
        <template v-if="draft" #advance="{ row: s }"><MoneyInput :model-value="val(s, 'advance')" :aria-label="`Advance taken back from ${s.name}`" @update:model-value="put(s, { advance: $event })" /></template>
        <template #net="{ row: s }"><strong>{{ money(s.net) }}</strong></template>
        <template #x="{ row: s }">
          <Button kind="small" icon="print" @click="print(s.employee_id)">Payslip</Button>
        </template>
      </Table>
      <p v-if="draft" class="note">{{ early ? 'This app has no tax rates for that fiscal year, so type the tax yourself. ' : 'Tax spreads the year’s estimated tax over its months. Months not run here are taken to be at normal pay, already taxed. ' }}Insurance, provident fund, remote-area and other reliefs are not counted, so check the tax with your accountant and type over it if needed.</p>
    </Panel>
    <p v-if="r.journal_id" class="note"><Icon name="books" :size="16" /> <Link :href="`/journal/${r.journal_id}`">See the ledger entry</Link><template v-if="r.pay_journal_id">, <Link :href="`/journal/${r.pay_journal_id}`">the payment</Link></template></p>
    <Ask
      v-if="ask === 'delete'"
      title="Delete this draft?"
      text="It is not in the ledger, so nothing else changes."
      danger
      action="Delete draft"
      :yes="remove"
      @close="ask = null"
    />
    <Ask
      v-if="ask === 'void'"
      :title="r.pay_journal_id ? 'Cancel the salary payment?' : `Cancel ${r.number}?`"
      text="An opposite entry is written, so the ledger returns to where it was."
      reason
      danger
      :action="r.pay_journal_id ? 'Cancel payment' : 'Cancel payroll'"
      :yes="cancel"
      @close="ask = null"
    />
    <Modal v-if="pay" title="Pay salaries" @close="pay = null">
      <form @submit.prevent="go(record, 'Salaries paid')">
        <p class="lead">This records that you paid {{ rupees(sum('net')) }}. It does not move money in your bank.</p>
        <div class="grid">
          <Field label="Paid from">
            <select :value="pay.account_id ?? bank?.id ?? ''" @change="pay = { ...pay, account_id: +$event.target.value }">
              <option v-for="a in cash" :key="a.id" :value="a.id">{{ a.name }}</option>
            </select>
          </Field>
          <div class="field"><span>Date</span><DateInput v-model="pay.date" label="Date" /></div>
        </div>
        <footer><Button @click="pay = null">Discard</Button><Button type="submit" kind="primary" :busy="busy">Record payment</Button></footer>
      </form>
    </Modal>
  </Page>
  <article class="print slips">
    <Payslip v-for="s in r.slips.filter(s => !one || s.employee_id === one)" :key="s.employee_id" :s="s" :r="r" :company="company" />
  </article>
</template>
