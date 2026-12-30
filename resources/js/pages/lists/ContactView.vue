<script setup>
import { computed, ref } from 'vue'
import Editor from '@/components/lists/Editor.vue'
import { Button, Page, Panel, Status, Table } from '@/components/ui'
import { money, nav, rupees, useApp } from '@/lib'

const { contact: x } = defineProps(['contact', 'papers', 'payments', 'balance'])
const { allowed } = useApp()
const books = computed(() => allowed('books.read'))
const edit = ref(false)
const buyer = computed(() => x.kind !== 'supplier')
const seller = computed(() => ['supplier', 'both'].includes(x.kind))
const columns = [
  { key: 'number', label: 'Number' },
  { key: 'date', label: 'Date', type: 'date' },
  { key: 'total', label: 'Total', type: 'money' },
  { key: 'due', label: 'Left to pay', type: 'money' },
  { key: 'status', label: 'Status' }
]
const columns2 = [
  { key: 'number', label: 'Number' },
  { key: 'date', label: 'Date', type: 'date' },
  { key: 'amount', label: 'Amount', type: 'money' },
  { key: 'status', label: 'Status' }
]
</script>

<template>
  <Page
    :title="contact.name"
    :sub="[{ customer: 'Customer', supplier: 'Supplier', both: 'Customer and supplier', lead: 'Lead' }[contact.kind], contact.pan && `PAN ${contact.pan}`, contact.phone].filter(Boolean).join(', ')"
  >
    <template #actions>
      <Button v-if="allowed('crm.write')" icon="edit" @click="edit = true">Edit</Button>
      <template v-if="books && allowed('reports')">
        <Button v-if="buyer" :to="`/reports/customer-statement?contact_id=${contact.id}`">Statement</Button>
        <Button v-if="seller" :to="`/reports/supplier-statement?contact_id=${contact.id}`">{{ buyer ? 'Supplier statement' : 'Statement' }}</Button>
      </template>
      <Button v-if="buyer && allowed('sales.write')" kind="primary" :to="`/paper/new/invoice?contact=${contact.id}`">New invoice</Button>
      <Button v-if="!buyer && allowed('purchase.write')" kind="primary" :to="`/paper/new/bill?contact=${contact.id}`">New bill</Button>
    </template>
    <Panel>
      <dl class="facts">
        <div v-if="balance && buyer"><dt>Receivable</dt><dd>{{ rupees(balance.receivable) }}</dd></div>
        <div v-if="balance && seller"><dt>Payable</dt><dd>{{ rupees(balance.payable) }}</dd></div>
        <div><dt>Credit days</dt><dd>{{ contact.credit_days }}</dd></div>
        <div v-if="contact.credit_limit > 0"><dt>Credit limit</dt><dd>{{ rupees(contact.credit_limit) }}</dd></div>
        <div v-if="contact.email"><dt>Email</dt><dd>{{ contact.email }}</dd></div>
        <div v-if="contact.address"><dt>Address</dt><dd>{{ contact.address }}</dd></div>
        <div v-if="contact.notes"><dt>Notes</dt><dd>{{ contact.notes }}</dd></div>
      </dl>
    </Panel>
    <Panel title="Papers">
      <Table :rows="papers.rows" :link="r => `/paper/${r.id}`" :columns="columns">
        <template #number="{ row: r }">{{ r.number || 'Draft' }}</template>
        <template #due="{ row: r }">{{ ['invoice', 'bill', 'expense'].includes(r.type) && r.status === 'approved' && r.due ? money(r.due) : '–' }}</template>
        <template #status="{ row: r }">
          <Status :of="r.status" />
        </template>
        <template #empty>
          <p class="quiet">No papers yet.</p>
        </template>
      </Table>
    </Panel>
    <Panel v-if="books && payments?.rows.length > 0" title="Payments">
      <Table :rows="payments.rows" :link="r => `/payment/${r.id}`" :columns="columns2">
        <template #status="{ row: r }">
          <Status :of="r.status" />
        </template>
      </Table>
    </Panel>
    <Editor v-if="edit" name="contacts" :row="contact" @close="edit = false" @saved="id => { edit = false; if (!id) nav('/contacts/all') }" />
  </Page>
</template>
