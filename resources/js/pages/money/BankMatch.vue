<script setup>
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import BankForm from '@/components/money/BankForm.vue'
import { Button, DateInput, Empty, Field, MoneyInput, Page, Panel, Table } from '@/components/ui'
import { rupees, useAction, useApp, useCompanyApi } from '@/lib'

const { accounts, account, to, statement } = defineProps(['accounts', 'account', 'to', 'statement'])
const banks = computed(() => accounts.rows.filter(a => ['bank', 'cash'].includes(a.subtype)))
const adding = ref(false)
const stmt = ref(0)
const call = useCompanyApi()
const { allowed } = useApp()
const show = query => router.get('/accounting/bank', { account, to, ...query }, { preserveState: true, preserveScroll: true })
const [go] = useAction()
const diff = computed(() => (statement ? stmt.value - statement.cleared : 0))
const tick = (line, cleared) => go(() => call('/bank/mark', { method: 'POST', body: { line_id: line.id, cleared } }))
const columns = [
  { key: 'c', label: 'On statement' },
  { key: 'date', label: 'Date', type: 'date' },
  { key: 'number', label: 'Number' },
  { key: 'narration', label: 'Description' },
  { key: 'debit', label: 'Money in', type: 'money' },
  { key: 'credit', label: 'Money out', type: 'money' }
]
</script>

<template>
  <Page title="Bank matching" sub="Tick each line that appears on your bank statement. When the difference is zero, your books agree with the bank.">
    <template v-if="allowed('accounting.write')" #actions>
      <Button icon="plus" @click="adding = true">Add a bank</Button>
    </template>
    <BankForm v-if="adding" @close="adding = false" @saved="adding = false" />
    <Panel>
      <div class="grid">
        <Field label="Account">
          <select :value="account ?? ''" @change="show({ account: +$event.target.value })">
            <option v-for="b in banks" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
        </Field>
        <div class="field"><span>Statement date</span><DateInput :model-value="to" label="Statement date" @update:model-value="show({ to: $event })" /></div>
        <Field label="Balance on the statement"><MoneyInput v-model="stmt" signed /></Field>
      </div>
      <dl v-if="statement" class="facts">
        <div><dt>In your books</dt><dd>{{ rupees(statement.book) }}</dd></div>
        <div><dt>Ticked so far</dt><dd>{{ rupees(statement.cleared) }}</dd></div>
        <div><dt>Difference</dt><dd :class="diff ? 'neg' : 'pos'">{{ rupees(diff) }}</dd></div>
      </dl>
      <Table :rows="statement?.rows ?? []" :columns="columns">
        <template #c="{ row: r }">
          <input
            type="checkbox"
            :aria-label="`${r.number} is on the statement`"
            :checked="!!r.cleared_on"
            :disabled="!allowed('accounting.write')"
            @change="tick(r, $event.target.checked)"
          />
        </template>
        <template #empty>
          <Empty title="No entries in this account" />
        </template>
      </Table>
    </Panel>
  </Page>
</template>
