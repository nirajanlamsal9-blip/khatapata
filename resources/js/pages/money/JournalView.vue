<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Ask, Button, Page, Panel, Status, Table } from '@/components/ui'
import { toast, useApp, useCompanyApi, useDate } from '@/lib'

const { journal } = defineProps(['journal'])
const call = useCompanyApi()
const { allowed } = useApp()
const d = useDate()
const ask = ref(false)
const t = k => journal.lines.reduce((s, l) => s + l[k], 0)
const columns = [
  { key: 'account', label: 'Account' },
  { key: 'contact', label: 'Party' },
  { key: 'note', label: 'Note' },
  { key: 'debit', label: 'Debit', type: 'money' },
  { key: 'credit', label: 'Credit', type: 'money' }
]
const confirmed = async reason => {
  await call(`/journals/${journal.id}/void`, { method: 'POST', body: { reason } })
  ask.value = false
  toast('Entry cancelled')
}
</script>

<template>
  <Page :title="journal.number">
    <template #sub>{{ journal.kind_name }} <Status :of="journal.cancelled_by ? 'void' : 'approved'" /></template>
    <template v-if="journal.editable && !journal.cancelled_by && allowed('approve')" #actions>
      <Button @click="ask = true">Cancel entry</Button>
    </template>
    <Panel>
      <dl class="facts">
        <div><dt>Date</dt><dd>{{ d(journal.date, true) }}</dd></div>
        <div><dt>Description</dt><dd>{{ journal.narration }}</dd></div>
        <div><dt>Entered by</dt><dd>{{ journal.by }}</dd></div>
        <div v-if="journal.cancelled_by">
          <dt>Cancelled by</dt>
          <dd><Link :href="`/journal/${journal.cancelled_by.id}`">{{ journal.cancelled_by.number }}</Link></dd>
        </div>
      </dl>
      <Table :rows="journal.lines" :columns="columns" :totals="{ debit: t('debit'), credit: t('credit') }">
        <template #account="{ row: l }">
          <Link :href="`/reports/gl-detail?account_id=${l.account_id}`">{{ l.code }} {{ l.account }}</Link>
        </template>
      </Table>
    </Panel>
    <Ask
      v-if="ask"
      :title="`Cancel ${journal.number}?`"
      text="Ledger entries are never erased. An opposite entry is written on the same date."
      reason
      danger
      action="Cancel entry"
      :yes="confirmed"
      @close="ask = false"
    />
  </Page>
</template>
