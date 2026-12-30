<script setup>
import { Link } from '@inertiajs/vue3'
import { Button, Empty, Page, Panel, Table } from '@/components/ui'
import { useAction, useCompanyApi } from '@/lib'
import { DOCS } from '@/lib/papers.js'

defineProps(['list'])
const call = useCompanyApi()
const [go, busy] = useAction()
const columns = [
  { key: 'type', label: 'Type' },
  { key: 'date', label: 'Date', type: 'date' },
  { key: 'contact', label: 'Party' },
  { key: 'total', label: 'Total', type: 'money' },
  { key: 'x', label: '' }
]
</script>

<template>
  <Page title="Transaction approval" sub="Papers made by your team. Approving one gives it a number and writes it to the ledger.">
    <Panel>
      <Table :rows="list.rows" :columns="columns">
        <template #type="{ row: r }">
          <Link :href="`/paper/${r.id}`">{{ DOCS[r.type].one }}</Link>
        </template>
        <template #x="{ row: r }">
          <Button kind="primary small" :busy="busy" @click="go(() => call(`/documents/${r.id}/approve`, { method: 'POST' }), 'Approved')">Approve</Button>
        </template>
        <template #empty>
          <Empty title="Nothing is waiting">Drafts appear here for you to check.</Empty>
        </template>
      </Table>
    </Panel>
  </Page>
</template>
